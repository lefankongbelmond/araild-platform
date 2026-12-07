<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\MonthlyReportService;
use Illuminate\Http\Request;

/**
 * Rapport mensuel du pilotage par e-mail (lot A3, 2026-12-29) : chaque membre du personnel ayant accès au
 * pilotage s'abonne LUI-MÊME (règle « reports.* »). L'essai envoie réellement le rapport du mois écoulé.
 */
class MonthlyReportController extends Controller
{
    public function toggle(Request $request)
    {
        $on = $request->boolean('active');
        MonthlyReportService::setActive('mutual', (string) tenant('id'), (int) $request->user()->id, $on);

        return back()->with('success', $on ? __('Vous recevrez chaque mois le rapport du mois écoulé à :email.', ['email' => $request->user()->email])
            : __('Vous ne recevrez plus le rapport mensuel.'));
    }

    public function test(Request $request, MonthlyReportService $svc)
    {
        $s = MonthlyReportService::find('mutual', (string) tenant('id'), (int) $request->user()->id)
            ?? MonthlyReportService::setActive('mutual', (string) tenant('id'), (int) $request->user()->id, false);

        return back()->with(...self::outcome($svc->sendNow($s), $request->user()->email));
    }

    /** Message affiché après un essai (envoyé, échec, e-mail non configuré). */
    public static function outcome(string $r, ?string $email): array
    {
        return match ($r) {
            'sent'           => ['success', __('Rapport envoyé à :email.', ['email' => $email])],
            'not_configured' => ['error', __('L’envoi d’e-mails n’est pas configuré sur la plateforme : aucun rapport ne peut partir.')],
            'revoked'        => ['error', __('Votre compte n’a plus accès à ces chiffres : aucun rapport envoyé.')],
            default          => ['error', __('L’envoi a échoué. Réessayez plus tard ; l’erreur est enregistrée dans le journal technique.')],
        };
    }
}
