<?php

namespace App\Http\Middleware;

use App\Support\Entitlements;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnement MX-CONNECT de la mutuelle (phase 2, lot S3 — 2026-12-08), après la matrice des droits.
 * La CONSULTATION n'est jamais bloquée (GET/HEAD : pages, impressions, exports). Les écritures sont
 * refusées si l'abonnement est suspendu ou résilié, ou si le module de la route n'est pas inclus dans
 * l'offre ; la création d'adhérents est refusée au-delà du plafond du plan. Voir App\Support\Entitlements.
 */
class TenantSubscriptionGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }
        $route = (string) $request->route()?->getName();

        $ro = Entitlements::readOnly($route);
        if ($ro) {
            return $this->refuse($request, $ro['message']);
        }

        if (in_array($route, Entitlements::MEMBER_CREATING, true)) {
            $max = Entitlements::memberCeiling();
            if ($max !== null && Entitlements::countedMembers() >= $max) {
                return $this->refuse($request, __('La mutuelle a atteint le plafond de :max adhérents de son offre MX-CONNECT : aucun nouvel adhérent ne peut être enregistré. Contactez l’équipe MX-CONNECT pour changer d’offre.', ['max' => $max]));
            }
        }

        return $next($request);
    }

    private function refuse(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return back()->with('error', $message)->withInput($request->except(['password', 'password_confirmation', '_token']));
    }
}
