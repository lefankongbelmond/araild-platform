<?php

namespace App\Http\Middleware;

use App\Services\Social\DeviceActivityService;
use Closure;
use Illuminate\Http\Request;

/** Lot N2 : dernière activité de l'appareil d'un membre connecté (pages du domaine principal, au plus toutes les 30 min). */
class TrackMemberDevice
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->isMethod('GET') && $request->hasSession() && $request->getHost() === parse_url((string) config('app.url'), PHP_URL_HOST)) {
            $account = auth('member')->user();
            if ($account) {
                app(DeviceActivityService::class)->touchFromSession($account, $request);
            }
        }

        return $response;
    }
}
