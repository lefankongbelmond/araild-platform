<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingInvoice;
use App\Models\Central\CamPayTransaction;
use App\Payments\CamPay\CamPayException;
use App\Payments\CamPay\CamPayService;
use Illuminate\Http\Request;

/**
 * Règlement d'une facture d'abonnement MX-CONNECT par Mobile Money (CamPay, VERSION 2026.12.31). L'argent va au
 * compte CamPay d'ARAILD (vente de la plateforme) ; jamais de cotisation d'adhérent. Factures de la mutuelle
 * en cours seulement (404 sinon), XAF seulement.
 */
class SubscriptionPaymentController extends Controller
{
    private function invoice(int $id): BillingInvoice
    {
        return BillingInvoice::with('currency')->where('mutual_id', tenant('id'))->findOrFail($id);
    }

    public function pay(Request $request, int $invoice, CamPayService $svc)
    {
        $inv = $this->invoice($invoice);
        $d = $request->validate(['phone' => ['required', 'string', 'max:30']], ['phone.required' => __('Indiquez le numéro Mobile Money qui paie.')]);
        if (! in_array($inv->status, ['issued', 'overdue'], true)) {
            return back()->with('error', __('Cette facture n’est plus à régler.'));
        }
        if (! CamPayService::isXaf($inv->currency)) {
            return back()->with('error', __('CamPay n’accepte que le franc CFA (XAF) : réglez cette facture hors de la plateforme.'));
        }
        $u = $request->user();
        try {
            $tx = $svc->collect('billing_invoice', (string) $inv->id, (int) $inv->amount_minor, $d['phone'],
                'MX-CONNECT ' . $inv->number, ['kind' => 'mutual_staff', 'id' => tenant('id') . ':' . $u->id, 'name' => $u->name . ' (' . tenant('id') . ')']);
        } catch (CamPayException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('settings.subscription', ['paiement' => $tx->id])->with('success', __('Demande envoyée : confirmez le paiement sur votre téléphone (saisissez votre code secret Mobile Money).'));
    }

    /** État relu auprès de CamPay (utilisé par la page pendant l'attente). */
    public function status(int $transaction, CamPayService $svc)
    {
        $tx = CamPayTransaction::where('purpose', 'billing_invoice')->findOrFail($transaction);
        abort_unless(BillingInvoice::where('mutual_id', tenant('id'))->whereKey((int) $tx->subject_id)->exists(), 404);
        if (in_array($tx->status, ['pending', 'expired'], true) && (! $tx->checked_at || $tx->checked_at->lt(now()->subSeconds(4)))) {
            $tx = $svc->refresh($tx);
        }

        return response()->json(['status' => $tx->status])->header('Cache-Control', 'no-store');
    }
}
