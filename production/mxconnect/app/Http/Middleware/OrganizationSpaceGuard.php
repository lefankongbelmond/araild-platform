<?php

namespace App\Http\Middleware;

use App\Support\OrganizationAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace organisation (phase 4, lot F1 — 2026-12-16), même enchaînement que l'espace prestataire :
 * compte actif → mot de passe personnel → double authentification (clé de session propre à cet espace)
 * → organisation en cours → droit de la route (App\Support\OrganizationAccess).
 */
class OrganizationSpaceGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('org')->user();
        if (! $account) {
            return redirect()->route('org.login');
        }
        if (! $account->active) {
            Auth::guard('org')->logout();
            $request->session()->forget(['org_mfa_passed', 'org_membership']);

            return redirect()->route('org.login')->withErrors(['email' => __('Ce compte a été désactivé. Contactez l’administrateur de votre organisation.')]);
        }
        if ($account->must_change_password) {
            return redirect()->route('org.password')->with('error', __('Choisissez votre mot de passe personnel avant de continuer.'));
        }
        if (! $account->mfa_enabled) {
            return redirect()->route('org.mfa.enroll');
        }
        if (! $request->session()->get('org_mfa_passed', false)) {
            return redirect()->route('org.mfa.challenge');
        }

        $memberships = $account->activeMemberships()->with('organization')->get();
        if ($memberships->isEmpty()) {
            return response()->view('organization.none', ['account' => $account], 403);
        }
        $current = $memberships->firstWhere('id', (int) $request->session()->get('org_membership')) ?? $memberships->first();
        $request->session()->put('org_membership', $current->id);
        app()->instance('org.membership', $current);
        view()->share(['orgMembership' => $current, 'orgMemberships' => $memberships, 'orgAccount' => $account]);

        $route = (string) $request->route()?->getName();
        abort_unless(OrganizationAccess::canRoute($route, $current), 403, __('Cette rubrique n’est pas ouverte à votre rôle dans l’organisation. Demandez à son administrateur.'));

        return $next($request);
    }
}
