<?php

namespace App\Http\Middleware;

use App\Services\Organization\OrganizationApiService;
use App\Support\OrganizationApi;
use Closure;
use Illuminate\Http\Request;

/**
 * API des organisations (lot I1) : domaine principal seulement, jeton « Bearer » valide (non révoqué, non expiré,
 * organisation active), portée exigée par la route (OrganizationApi::ROUTES ; route non classée = refusée).
 */
class OrganizationApiAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->getHost(), (array) config('tenancy.central_domains', []), true) || ! OrganizationApiService::ready()) {
            return self::error('not_found', __('Adresse inconnue.'), 404);
        }
        $t = app(OrganizationApiService::class)->authenticate($request->bearerToken());
        if (! $t) {
            return self::error('unauthenticated', __('Jeton absent, invalide, expiré ou révoqué.'), 401)->header('WWW-Authenticate', 'Bearer');
        }
        $route = (string) $request->route()?->getName();
        if (! array_key_exists($route, OrganizationApi::ROUTES)) {
            return self::error('forbidden', __('Accès refusé.'), 403);
        }
        $scope = OrganizationApi::ROUTES[$route];
        if ($scope && ! in_array($scope, (array) $t->scopes, true)) {
            return self::error('insufficient_scope', __('Ce jeton ne donne pas accès à ces données (portée :scope).', ['scope' => $scope]), 403);
        }
        // Dernier usage : au plus une écriture par minute.
        if (! $t->last_used_at || $t->last_used_at->lt(now()->subMinute())) {
            $t->increment('use_count', 1, ['last_used_at' => now()]);
        }
        $request->attributes->set('org_api_token', $t);

        return $next($request)->header('Cache-Control', 'no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public static function error(string $code, string $message, int $status)
    {
        return response()->json(['error' => $code, 'message' => $message], $status, [], JSON_UNESCAPED_UNICODE)->header('Cache-Control', 'no-store');
    }
}
