<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingInvoice;
use App\Models\Central\BillingPlan;
use App\Models\Central\BillingSubscription;
use App\Models\Central\Mutual;
use App\Services\BillingService;
use Illuminate\Http\Request;

/** SaaS billing overview & actions (Phase 4). Super-admin only. */
class BillingController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index()
    {
        $this->authorize('network-route');

        return view('network.billing.index', [
            'subscriptions' => BillingSubscription::with(['mutual', 'plan.currency'])->get()->sortBy(fn ($s) => $s->mutual?->name)->values(),
            'invoices'      => BillingInvoice::with(['mutual', 'currency'])->orderByDesc('issued_on')->orderByDesc('id')->limit(50)->get(),
            'unsubscribed'  => Mutual::where('status', 'approved')
                ->whereNotIn('id', BillingSubscription::select('mutual_id'))->orderBy('name')->get(),
            'plans'         => BillingPlan::where('active', true)->orderBy('price_minor')->get(),
        ]);
    }

    public function subscribe(Request $request)
    {
        $this->authorize('network-route');
        $data = $request->validate([
            // Les identifiants des mutuelles sont des chaînes (« mut_01 ») : « integer » refusait tout (corrigé 2026-12-08).
            'mutual_id'       => ['required', 'string', 'max:64', 'exists:central.mutuals,id'],
            'billing_plan_id' => ['required', 'integer', 'exists:central.billing_plans,id'],
        ]);

        $sub = $this->billing->subscribe(
            Mutual::findOrFail($data['mutual_id']),
            BillingPlan::findOrFail($data['billing_plan_id']),
        );
        $sub->log('subscribed', $request->user('network')?->name, $sub->plan?->name);
        $sub->save();

        return back()->with('success', __('mxconnect.billing.subscribed'));
    }

    /**
     * Statut d'un abonnement (lot S3, 2026-12-08) : suspendre ou résilier (motif obligatoire) met le
     * back-office de la mutuelle en CONSULTATION SEULE (jamais de blocage des données) ; réactiver
     * rouvre l'écriture. Changer d'offre : nouveau plan, à partir d'aujourd'hui.
     */
    public function status(Request $request, BillingSubscription $subscription)
    {
        $this->authorize('network-route');
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,cancelled'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);
        $note = trim((string) ($data['note'] ?? ''));
        if ($data['status'] !== 'active' && mb_strlen($note) < 5) {
            return back()->with('error', __('Indiquez le motif (5 caractères au moins).'));
        }
        $status = $data['status'];
        // Réactivation : si une facture reste en retard, l'abonnement repasse « facture en retard ».
        if ($status === 'active' && BillingInvoice::where('billing_subscription_id', $subscription->id)->where('status', 'overdue')->exists()) {
            $status = 'past_due';
        }
        $subscription->status = $status;
        $subscription->status_reason = $data['status'] === 'active' ? null : $note;
        $subscription->log($data['status'], $request->user('network')?->name, $note ?: null);
        $subscription->save();

        return back()->with('success', match ($data['status']) {
            'suspended' => __('Abonnement suspendu : la mutuelle passe en consultation seule.'),
            'cancelled' => __('Abonnement résilié : la mutuelle passe en consultation seule.'),
            default     => __('Abonnement réactivé.'),
        });
    }

    public function changePlan(Request $request, BillingSubscription $subscription)
    {
        $this->authorize('network-route');
        $data = $request->validate(['billing_plan_id' => ['required', 'integer', 'exists:central.billing_plans,id']]);
        $plan = BillingPlan::findOrFail($data['billing_plan_id']);
        if ((int) $subscription->billing_plan_id === (int) $plan->id) {
            return back();
        }
        $old = $subscription->plan?->name;
        $subscription->billing_plan_id = $plan->id;
        $subscription->log('plan', $request->user('network')?->name, trim(($old ?? '—') . ' → ' . $plan->name));
        $subscription->save();

        return back()->with('success', __('Offre changée : :plan. La période en cours et les factures émises ne changent pas.', ['plan' => $plan->name]));
    }

    public function invoice(BillingSubscription $subscription)
    {
        $this->authorize('network-route');
        $invoice = $this->billing->generateInvoice($subscription);

        return back()->with('success', $invoice
            ? __('mxconnect.billing.invoice_generated', ['n' => $invoice->number])
            : __('mxconnect.billing.invoice_exists'));
    }

    public function markPaid(BillingInvoice $invoice)
    {
        $this->authorize('network-route');
        $this->billing->markPaid($invoice);

        return back()->with('success', __('mxconnect.billing.marked_paid'));
    }
}
