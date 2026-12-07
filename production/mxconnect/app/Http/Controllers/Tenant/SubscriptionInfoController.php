<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingInvoice;
use App\Support\Entitlements;
use App\Support\ProductCatalog;

/**
 * Page « Abonnement MX-CONNECT » de la mutuelle (phase 2, lot S3 — 2026-12-08) : consultation seule
 * de son offre, des modules inclus, du plafond d'adhérents et des factures de la plateforme.
 * Les données viennent de la base centrale, toujours filtrées sur la mutuelle en cours.
 */
class SubscriptionInfoController extends Controller
{
    /** Paiement affiché après une demande (?paiement=…), seulement s'il porte sur une facture de cette mutuelle. */
    private function pendingTx($invoices): ?\App\Models\Central\CamPayTransaction
    {
        $id = (int) request()->query('paiement');
        if (! $id || ! \App\Payments\CamPay\CamPayService::tableReady()) {
            return null;
        }
        $tx = \App\Models\Central\CamPayTransaction::where('purpose', 'billing_invoice')->find($id);

        return $tx && BillingInvoice::where('mutual_id', tenant('id'))->whereKey((int) $tx->subject_id)->exists() ? $tx : null;
    }

    public function show()
    {
        $sub = Entitlements::subscription();
        $sub?->loadMissing('plan.currency');

        return view('tenant.settings.subscription', [
            'sub' => $sub,
            'modules' => Entitlements::modules($sub),
            'catalog' => ProductCatalog::MUTUAL_MODULES,
            'ceiling' => Entitlements::memberCeiling($sub),
            'counted' => Entitlements::countedMembers(),
            'invoices' => $invoices = BillingInvoice::with('currency')->where('mutual_id', tenant('id'))
                ->orderByDesc('issued_on')->orderByDesc('id')->limit(24)->get(),
            // Règlement Mobile Money (CamPay, VERSION 2026.12.31).
            'campay' => \App\Payments\CamPay\CamPayService::enabledFor('billing_invoice') && \App\Support\TenantAccess::can('settings.subscription.pay'),
            'campayDemo' => \App\Payments\CamPay\CamPayService::settings()->mode !== 'live',
            'pendingTx' => $this->pendingTx($invoices),
        ]);
    }
}
