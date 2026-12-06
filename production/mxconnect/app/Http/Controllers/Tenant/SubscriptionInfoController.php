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
            'invoices' => BillingInvoice::with('currency')->where('mutual_id', tenant('id'))
                ->orderByDesc('issued_on')->orderByDesc('id')->limit(24)->get(),
        ]);
    }
}
