<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * Application-level bindings and, importantly for Phase 3, the named rate limiters
 * used by the throttle middleware. Limits are keyed so one abusive caller can't
 * starve others: the member API by token/IP, webhooks by mutual, login by IP.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Noms d'index ≤ 64 caractères (tables préfixées des mutuelles, 2026-11-02).
        $this->app->bind(\Illuminate\Database\Schema\Blueprint::class, \App\Database\ShortNameBlueprint::class);

        // Les routes Fortify (/login, /register…) ne sont pas utilisées : la
        // connexion passe par /reseau/connexion (réseau) et /connexion (mutuelle).
        // Laissées actives, elles renvoyaient une erreur 500 (aucune vue liée).
        if (class_exists(\Laravel\Fortify\Fortify::class)) {
            \Laravel\Fortify\Fortify::ignoreRoutes();
        }

        // Hébergement mutualisé : la racine web est htdocs/, pas <appli>/public.
        if ($public = config('mxconnect.public_path')) {
            $this->app->usePublicPath(rtrim($public, '/'));
        }
    }

    public function boot(): void
    {
        // Back-office des mutuelles : @acces('nom.de.route') … @endacces (matrice App\Support\TenantAccess).
        \Illuminate\Support\Facades\Blade::if('acces', fn (string $route) => \App\Support\TenantAccess::can($route));
        // Espace prestataire : @droit('permission') … @enddroit (App\Support\ProviderAccess).
        \Illuminate\Support\Facades\Blade::if('droit', fn (string $perm) => \App\Support\ProviderAccess::allowed($perm));
        // Journal d'audit : les actions de l'espace prestataire sont attribuées à la personne connectée.
        config(['audit.user.guards' => array_values(array_unique(array_merge((array) config('audit.user.guards', ['web', 'api']), ['provider'])))]);

        // Strict model behaviour outside production. Lazy-loading prevention (the
        // aggressive N+1 catcher) is opt-in via config so it doesn't break views
        // during normal runs; the low-risk checks stay on in dev/CI.
        $dev = ! $this->app->isProduction();
        Model::preventSilentlyDiscardingAttributes($dev);
        Model::preventAccessingMissingAttributes($dev);
        Model::preventLazyLoading($dev && (bool) config('mxconnect.strict_lazy_loading', false));

        // Réseau social : limites par COMPTE membre (garde « member »), sinon par IP.
        // Limiteurs nommés = compteurs séparés (une action n'épuise pas les autres).
        $who = fn (Request $r) => auth('member')->id() ? 'm' . auth('member')->id() : 'ip' . $r->ip();
        RateLimiter::for('social-actions', fn (Request $r) => Limit::perMinute(120)->by($who($r)));
        RateLimiter::for('social-publish', fn (Request $r) => Limit::perMinute(10)->by($who($r)));
        RateLimiter::for('social-comment', fn (Request $r) => Limit::perMinute(30)->by($who($r)));
        RateLimiter::for('social-search', fn (Request $r) => Limit::perMinute(90)->by($who($r)));
        RateLimiter::for('social-upload', fn (Request $r) => Limit::perMinute(240)->by($who($r)));   // morceaux de vidéo
        // Portail prestataire (2026-11-17) : compteurs PROPRES à la recherche de bénéficiaires (une limite
        // « throttle:n,1 » anonyme partage son compteur avec toutes les autres routes limitées).
        RateLimiter::for('portal-search', fn (Request $r) => Limit::perMinute(10)->by('ps|' . (function_exists('tenant') ? tenant('id') : '') . '|' . ($r->user()?->id ?? $r->ip())));
        // Portail adhérent (2026-11-20) : activation par code + date de naissance, essais limités par compte.
        RateLimiter::for('member-activation', fn (Request $r) => Limit::perMinutes(10, 5)->by('ma|' . ($r->user('member')?->id ?? $r->ip())));
        // Essai du rapport mensuel par e-mail (lot A3) : 6 par heure et par personne, quel que soit l'espace.
        RateLimiter::for('monthly-report-test', fn (Request $r) => Limit::perHour(6)->by('mrt|' . (($r->user('org') ?? $r->user('web') ?? $r->user())?->getAuthIdentifier() ?? $r->ip()) . '|' . $r->getHost()));
        // Candidature au programme partenaire (lot PA1) : 5 par heure et par adresse.
        // CamPay (VERSION 2026.12.31) : notifications entrantes, actions d'administration, paiements.
        RateLimiter::for('campay-notify', fn (Request $r) => Limit::perMinute(120)->by('cpn|' . $r->ip()));
        RateLimiter::for('campay-admin', fn (Request $r) => Limit::perMinute(10)->by('cpa|' . ($r->user('network')?->id ?? $r->ip())));
        RateLimiter::for('campay-pay', fn (Request $r) => Limit::perMinute(6)->by('cpp|' . $r->getHost() . '|' . ($r->user()?->getAuthIdentifier() ?? $r->ip())));
        RateLimiter::for('campay-status', fn (Request $r) => Limit::perMinute(40)->by('cps|' . $r->getHost() . '|' . ($r->user()?->getAuthIdentifier() ?? $r->ip())));
        // API des organisations (lot I1) : 60 requêtes par minute et par jeton (par adresse sans jeton).
        // Lot N3 : API de publication des pages (par jeton, ou par adresse pour les connecteurs MCP).
        RateLimiter::for('page-api', fn (Request $r) => Limit::perMinute(30)->by('papi|' . hash('sha256', (string) ($r->route('key') ?: $r->bearerToken() ?: $r->ip()))));
        RateLimiter::for('org-api', fn (Request $r) => Limit::perMinute(60)->by('oapi|' . ($r->bearerToken() ? hash('sha256', $r->bearerToken()) : $r->ip()))
            ->response(fn () => response()->json(['error' => 'too_many_requests', 'message' => __('Trop de requêtes : réessayez dans une minute.')], 429)));
        RateLimiter::for('partner-apply', fn (Request $r) => Limit::perHour(5)->by('pa|' . $r->ip()));
        RateLimiter::for('provider-lookup', fn (Request $r) => Limit::perMinute(20)->by('pl|' . ($r->user('provider')?->id ?? $r->ip())));
        RateLimiter::for('social-report', fn (Request $r) => Limit::perHour(30)->by($who($r)));
        // Lot I2 : connexions du personnel, du réseau, des établissements et des organisations. Avant : « throttle:5,1 »
        // anonyme = UN compteur par IP pour TOUS ces espaces (plusieurs personnes d'un même bureau se bloquaient entre elles).
        // Désormais : 5 essais/min par espace + adresse e-mail + IP, et 30/min par espace + IP.
        RateLimiter::for('space-login', fn (Request $r) => [
            Limit::perMinute(5)->by('login|' . $r->getHost() . '|' . $r->path() . '|' . mb_strtolower(trim((string) $r->input('email'))) . '|' . $r->ip()),
            Limit::perMinute(30)->by('login-ip|' . $r->getHost() . '|' . $r->path() . '|' . $r->ip()),
        ]);
        RateLimiter::for('accounts-export', fn (Request $r) => Limit::perHour(30)->by('net:' . ($r->user('network')?->id ?? $r->ip())));   // lot N2
        RateLimiter::for('push-test', fn (Request $r) => Limit::perHour(6)->by($who($r)));   // lot N1 : notification d'essai
        RateLimiter::for('social-contact', fn (Request $r) => Limit::perMinutes(10, 5)->by($who($r)));
        RateLimiter::for('social-auth', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
        RateLimiter::for('social-register', fn (Request $r) => Limit::perMinutes(10, 6)->by($r->ip()));

        // Force HTTPS URLs in production (behind the TLS-terminating proxy).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Observability: warn on slow queries so N+1 or missing-index regressions
        // surface in the structured log with the request context attached.
        $slowMs = (int) config('mxconnect.slow_query_ms', 500);
        DB::whenQueryingForLongerThan($slowMs, function ($connection, $event) use ($slowMs) {
            Log::warning('slow_query', [
                'connection' => $connection->getName(),
                'threshold_ms' => $slowMs,
            ]);
        });

        $this->registerRateLimiters();
    }

    private function registerRateLimiters(): void
    {
        // Member PWA API: per authenticated account when available, else per IP.
        RateLimiter::for('member-api', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();
            return [Limit::perMinute(60)->by('member-api:'.$key)];
        });

        // Payment webhooks: generous but bounded, keyed by the mutual (subdomain).
        RateLimiter::for('webhooks', function (Request $request) {
            $scope = function_exists('tenant') && tenant() ? tenant('id') : $request->ip();
            return [Limit::perMinute(120)->by('webhooks:'.$scope)];
        });

        // Interactive logins: throttle brute force by IP.
        RateLimiter::for('login', function (Request $request) {
            return [Limit::perMinute(10)->by('login:'.$request->ip())];
        });
    }
}
