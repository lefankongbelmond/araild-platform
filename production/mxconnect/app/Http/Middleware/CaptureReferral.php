<?php

namespace App\Http\Middleware;

use App\Services\Partner\PartnerProgramService;
use Closure;
use Illuminate\Http\Request;

/**
 * Lien de parrainage d'un partenaire (lot PA1, 2026-12-30) : sur le domaine principal, une page ouverte avec
 * ?ref=CODE valide pose le cookie du partenaire (le premier lien valide est gardé 90 jours) et compte une
 * visite par jour et par navigateur. Aucune adresse IP ni aucun identifiant n'est enregistré.
 */
class CaptureReferral
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (! $request->isMethod('GET') || ! $request->query('ref') || ! in_array($request->getHost(), (array) config('tenancy.central_domains', []), true)) {
            return $response;
        }
        try {
            foreach (app(PartnerProgramService::class)->capture($request) as $cookie) {
                $response->headers->setCookie($cookie);
            }
        } catch (\Throwable $e) {
            report($e);   // jamais bloquant pour le visiteur
        }

        return $response;
    }
}
