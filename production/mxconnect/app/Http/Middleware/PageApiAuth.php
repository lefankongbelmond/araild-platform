<?php

namespace App\Http\Middleware;

use App\Models\Central\Mutual;
use App\Services\Social\EditorialService;
use Closure;
use Illuminate\Http\Request;

/**
 * API de publication des pages (lot N3) : domaine principal seulement ; jeton « Bearer mxp_… » (ou, pour les
 * connecteurs qui ne savent pas envoyer d'en-tête, dans l'adresse du serveur MCP). Jeton actif, page non suspendue.
 */
class PageApiAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->getHost(), (array) config('tenancy.central_domains', []), true) || ! EditorialService::ready()) {
            return self::error('not_found', __('Adresse inconnue.'), 404);
        }
        $plain = $request->route('key') ?: $request->bearerToken();
        $token = app(EditorialService::class)->authenticate($plain);
        if (! $token) {
            return self::error('unauthenticated', __('Jeton absent, invalide, expiré ou révoqué.'), 401)->header('WWW-Authenticate', 'Bearer');
        }
        $request->attributes->set('page_api_token', $token);
        $request->attributes->set('page_api_page', Mutual::with('profile')->findOrFail($token->mutual_id));

        return $next($request)->header('Cache-Control', 'no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public static function error(string $code, string $message, int $status)
    {
        return response()->json(['error' => $code, 'message' => $message], $status, [], JSON_UNESCAPED_UNICODE)->header('Cache-Control', 'no-store');
    }
}
