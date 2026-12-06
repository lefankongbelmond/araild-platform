<?php

namespace App\Http\Middleware;

use App\Support\NetworkAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la matrice des droits du réseau (App\Support\NetworkAccess) à chaque route de
 * l'espace super-admin (écosystème, phase 2, lot S1 — 2026-12-06). Placé APRÈS « mfa ».
 * Un compte créé avec un mot de passe provisoire doit d'abord le remplacer.
 */
class NetworkRouteAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('network');
        $route = (string) $request->route()?->getName();

        if ($user && ($user->getAttributes()['must_change_password'] ?? false) && ! str_starts_with($route, 'network.account.')) {
            return redirect()->route('network.account.password')
                ->with('warning', __('Choisissez votre mot de passe personnel avant de continuer.'));
        }
        if (! NetworkAccess::can($user, $route)) {
            abort(403, __('Cette rubrique n’est pas ouverte à votre rôle dans l’équipe du réseau.'));
        }

        return $next($request);
    }
}
