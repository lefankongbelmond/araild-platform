<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerPayout;
use App\Models\Partner\PartnerProfile;
use App\Payments\CamPay\CamPayException;
use App\Payments\CamPay\CamPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Versements aux partenaires par CamPay (VERSION 2026.12.31). Quatre yeux : une personne demande (montant,
 * objet), une AUTRE valide et déclenche l'envoi. Le numéro est celui fixé par le responsable du partenariat
 * dans son espace (jamais saisi par l'équipe). Montant saisi d'après le contrat : aucun taux n'est calculé ici.
 */
class PartnerPayoutController extends Controller
{
    public function store(Request $request, int $organization)
    {
        $this->authorize('network-route');
        abort_unless(CamPayService::tableReady(), 404);
        $org = Organization::where('type', 'partner')->findOrFail($organization);
        $profile = PartnerProfile::where('organization_id', $org->id)->firstOrFail();
        $d = $request->validate([
            'amount' => ['required', 'integer', 'min:100', 'max:10000000'],
            'note' => ['required', 'string', 'min:5', 'max:255'],
        ], ['note.required' => __('Indiquez l’objet du versement (contrat, période…).'), 'note.min' => __('Indiquez l’objet du versement (contrat, période…).')]);
        if (! $profile->payout_phone) {
            return back()->with('error', __('Le partenaire n’a pas encore indiqué son numéro de versement dans son espace.'));
        }
        if ($org->status !== 'active') {
            return back()->with('error', __('Cette organisation est suspendue.'));
        }
        $u = $request->user('network');
        PartnerPayout::create(['organization_id' => $org->id, 'amount_minor' => $d['amount'], 'currency' => 'XAF', 'phone' => $profile->payout_phone,
            'note' => $d['note'], 'status' => 'requested', 'requested_by_id' => $u->id, 'requested_by_name' => $u->name]);

        return back()->with('success', __('Versement demandé : il doit être validé par une autre personne de l’équipe.'));
    }

    public function decide(Request $request, int $payout, CamPayService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['action' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:255']]);
        $u = $request->user('network');

        // Décision unique, sous verrou ; jamais par la personne qui a demandé.
        $p = DB::connection('central')->transaction(function () use ($payout, $u, $d) {
            $p = PartnerPayout::whereKey($payout)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'requested') {
                return __('Ce versement a déjà été traité.');
            }
            if ((int) $p->requested_by_id === (int) $u->id) {
                return __('Une autre personne que le demandeur doit valider ce versement.');
            }
            if ($d['action'] === 'reject' && mb_strlen(trim((string) ($d['note'] ?? ''))) < 5) {
                return __('Indiquez le motif du refus (5 caractères au moins).');
            }
            $p->update(['status' => $d['action'] === 'approve' ? 'processing' : 'rejected', 'decided_by_id' => $u->id,
                'decided_by_name' => $u->name, 'decided_at' => now(), 'decision_note' => $d['note'] ?? null]);

            return $p;
        });
        if (is_string($p)) {
            return back()->with('error', $p);
        }
        if ($p->status === 'rejected') {
            return back()->with('success', __('Versement refusé.'));
        }
        try {
            $tx = $svc->withdraw('partner_payout', (string) $p->id, (int) $p->amount_minor, $p->phone,
                'MX-CONNECT versement partenaire n° ' . $p->id, ['kind' => 'network', 'id' => $u->id, 'name' => $u->name]);
        } catch (CamPayException $e) {
            $p->update(['status' => 'failed', 'decision_note' => mb_substr(trim(($d['note'] ?? '') . ' — ' . $e->getMessage(), ' —'), 0, 255)]);

            return back()->with('error', $e->getMessage());
        }
        $p->update(['campay_transaction_id' => $tx->id]);
        $svc->refresh($tx);

        return back()->with('success', __('Versement envoyé à CamPay : il passe « Versé » dès que CamPay confirme.'));
    }
}
