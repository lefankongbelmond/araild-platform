<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Payments\CamPay\CamPayService;
use Illuminate\Http\Request;

/**
 * Adresse de notification à déclarer dans l'application CamPay. Le contenu reçu n'est PAS cru : seule la
 * référence sert à relire l'état auprès de CamPay. Réponse identique dans tous les cas (rien n'est révélé).
 */
class CamPayNotificationController extends Controller
{
    public function __invoke(Request $request, CamPayService $svc)
    {
        if (CamPayService::tableReady()) {
            try {
                $svc->notification(array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $request->only(['reference', 'external_reference'])));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response('OK', 200)->header('Content-Type', 'text/plain')->header('Cache-Control', 'no-store');
    }
}
