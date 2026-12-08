<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Installateur web (mutualisé) : HORS groupe "web" pour fonctionner
        // avant clé/sessions/tables. Protégé par INSTALL_TOKEN.
        then: function () {
            Illuminate\Support\Facades\Route::get('_installation', [App\Http\Controllers\InstallController::class, 'show']);
            Illuminate\Support\Facades\Route::post('_installation', [App\Http\Controllers\InstallController::class, 'run'])
                ->middleware('throttle:20,1');
            // Images publiques du réseau social (sans lien symbolique, sans session).
            Illuminate\Support\Facades\Route::get('media/{path}', App\Http\Controllers\MediaController::class)
                ->where('path', 'social/[A-Za-z0-9/_.-]+')->name('media');
            // API des organisations v1 (phase 7, lot I1) : sans session ni cookie, jeton « Bearer », lecture seule.
            Illuminate\Support\Facades\Route::prefix('api/org/v1')->name('orgapi.')->middleware('throttle:org-api')->group(function () {
                $c = App\Http\Controllers\Api\OrganizationApiController::class;
                Illuminate\Support\Facades\Route::get('openapi.json', [$c, 'openapi'])->name('openapi');
                Illuminate\Support\Facades\Route::middleware(App\Http\Middleware\OrganizationApiAuth::class)->group(function () use ($c) {
                    Illuminate\Support\Facades\Route::get('organisation', [$c, 'me'])->name('me');
                    Illuminate\Support\Facades\Route::get('federation/indicators', [$c, 'federationIndicators'])->name('federation.indicators');
                    Illuminate\Support\Facades\Route::get('employer/indicators', [$c, 'employerIndicators'])->name('employer.indicators');
                    Illuminate\Support\Facades\Route::get('employer/contracts', [$c, 'employerContracts'])->name('employer.contracts');
                    Illuminate\Support\Facades\Route::get('partner/summary', [$c, 'partnerSummary'])->name('partner.summary');
                    Illuminate\Support\Facades\Route::get('partner/commissions', [$c, 'partnerCommissions'])->name('partner.commissions');
                });
            });
            // API de publication des pages v1 (lot N3) : planning éditorial pour un assistant (ChatGPT : actions OpenAPI ;
            // Claude : serveur MCP). Sans session ni cookie, jeton « Bearer mxp_… » limité à une page.
            Illuminate\Support\Facades\Route::prefix('api/page/v1')->name('pageapi.')->middleware('throttle:page-api')->group(function () {
                $c = App\Http\Controllers\Api\PageApiController::class;
                Illuminate\Support\Facades\Route::get('openapi.json', [$c, 'openapi'])->name('openapi');
                Illuminate\Support\Facades\Route::middleware(App\Http\Middleware\PageApiAuth::class)->group(function () use ($c) {
                    Illuminate\Support\Facades\Route::get('page', [$c, 'me'])->name('me');
                    Illuminate\Support\Facades\Route::get('scheduled-posts', [$c, 'index'])->name('posts.index');
                    Illuminate\Support\Facades\Route::post('scheduled-posts', [$c, 'store'])->name('posts.store');
                    Illuminate\Support\Facades\Route::delete('scheduled-posts/{id}', [$c, 'destroy'])->whereNumber('id')->name('posts.destroy');
                    Illuminate\Support\Facades\Route::match(['get', 'post'], 'mcp', [$c, 'mcp'])->name('mcp');
                    Illuminate\Support\Facades\Route::match(['get', 'post'], 'mcp/{key}', [$c, 'mcp'])->where('key', 'mxp_[A-Za-z0-9]{40}')->name('mcp.key');
                });
            });
            // Cron par URL (hébergement web sans tâche cron en ligne de commande).
            Illuminate\Support\Facades\Route::get('_cron', App\Http\Controllers\CronController::class)
                ->middleware('throttle:6,1');
        },
        // Tenant routes are mapped by App\Providers\TenancyServiceProvider.
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
    )
    ->withProviders([
        App\Providers\AppServiceProvider::class,
        App\Providers\TenancyServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        // L'installateur reste joignable pendant une mise à jour.
        $middleware->preventRequestsDuringMaintenance(except: ['_installation', '_cron']);

        // Invités non connectés : page de connexion du bon contexte.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->routeIs('social.*', 'spaces.*')                  => route('social.login'),
            $request->routeIs('pro.*')                                 => route('pro.login'),
            $request->routeIs('org.*')                                 => route('org.login'),
            function_exists('tenancy') && tenancy()->initialized        => route('tenant.login'),
            default                                                     => route('network.login'),
        });
        // Utilisateur déjà connecté sur une page « invité » (connexion…).
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->routeIs('social.*') => route('social.home'),
            $request->routeIs('pro.*')    => route('pro.dashboard'),
            $request->routeIs('org.*')    => route('org.dashboard'),
            default                       => '/',
        });

        // Sensitive-role MFA gate, usable as ->middleware('mfa').
        $middleware->alias([
            'mfa' => App\Http\Middleware\EnsureMfaEnabled::class,
            'central.only' => App\Http\Middleware\CentralDomainOnly::class,
        ]);

        // Langue de l'interface (M1 multilingue, 2026-11-27) : domaine central ici ; sur le
        // sous-domaine d'une mutuelle, SetTenantLocale (groupe tenant) prend le relais.
        $middleware->web(append: [App\Http\Middleware\SetLocale::class, App\Http\Middleware\CaptureReferral::class, App\Http\Middleware\TrackMemberDevice::class]);
        // Préférence de langue : simple code (fr, en…), seulement accepté s'il est activé ; non chiffré.
        $middleware->encryptCookies(except: [App\Support\Locales::COOKIE]);

        // Baseline security headers on every response.
        $middleware->append(App\Http\Middleware\SecurityHeaders::class);

        // Request correlation id + log context, as early as possible.
        $middleware->prepend(App\Http\Middleware\RequestContext::class);

        // Bearer-token APIs and aggregator webhooks are stateless — exempt from CSRF.
        $middleware->validateCsrfTokens(except: [
            'paiements/campay/notification',
            'api/member/*',       // member PWA (Sanctum)
            'webhooks/paiement/*', // payment aggregator callbacks
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Sous-domaine inconnu (aucune mutuelle) -> 404 propre au lieu d'une 500.
        $exceptions->render(function (\Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException $e) {
            abort(404);
        });
        $exceptions->dontReport([
            \Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException::class,
        ]);

        // Adresse inconnue (aucune route) : le middleware de langue n'a pas tourné. La page 404 suit
        // quand même le choix de la personne (cookie mx_lang, non chiffré) ou son navigateur (M4, 2026-12-03).
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            if ($request->route() === null) {
                try {
                    $c = $request->cookies->get(\App\Support\Locales::COOKIE);
                    \App\Support\Locales::apply(is_string($c) && \App\Support\Locales::isActive($c) ? $c
                        : (\App\Support\Locales::fromBrowser($request) ?? \App\Support\Locales::SOURCE));
                } catch (\Throwable) {
                    // base injoignable : page en français
                }
            }

            return null;
        });

        // Base de données saturée (trop de connexions simultanées sur l'hébergement) :
        // page « réseau très sollicité » avec nouvel essai automatique, au lieu d'une erreur 500.
        $exceptions->render(function (\Illuminate\Database\QueryException $e, Request $request) {
            $msg = $e->getMessage();
            if (str_contains($msg, '[1040]') || str_contains($msg, '[1203]') || str_contains($msg, '[2002]') || str_contains($msg, 'max_user_connections')) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Le réseau est très sollicité. Réessayez dans un instant.'], 503, ['Retry-After' => '20']);
                }

                return response()->view('errors.503', [], 503, ['Retry-After' => '20']);
            }

            return null;
        });

        // Member PWA / Sanctum API (api/member/*) and webhooks expect JSON errors, not HTML pages.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'webhooks/*') || $request->expectsJson(),
        );
    })->create();
