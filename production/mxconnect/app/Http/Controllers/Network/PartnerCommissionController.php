<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingPlan;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerCommission;
use App\Models\Partner\PartnerCommissionPayment;
use App\Models\Partner\PartnerCommissionRule;
use App\Models\Partner\PartnerPayout;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerCommissionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Commissions des partenaires (lot PA3) : grille, calcul, validation, paiement enregistré. */
class PartnerCommissionController extends Controller
{
    public function index(Request $request, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        abort_unless(PartnerCommissionService::ready(), 404);
        $status = array_key_exists((string) $request->query('statut'), PartnerCommission::STATUSES) ? $request->query('statut') : 'pending';
        $orgId = $request->integer('partenaire') ?: null;
        $u = $request->user('network');
        $payable = $orgId && $status === 'validated';

        return view('network.partners.commissions', [
            'status' => $status, 'orgId' => $orgId,
            'partners' => Organization::where('type', 'partner')->orderBy('name')->get(['id', 'name', 'status']),
            'rules' => PartnerCommissionRule::with('plan:id,name')->orderByRaw('valid_to is not null')->latest('valid_from')->get(),
            'plans' => BillingPlan::orderBy('name')->get(['id', 'name']),
            'items' => PartnerCommission::with('organization:id,name', 'currency', 'campaign:id,name')->where('status', $status)
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))->latest('earned_on')->latest('id')->paginate(50)->withQueryString(),
            'totals' => PartnerCommission::with('currency')->selectRaw('status, currency_id, sum(amount_minor) total, count(*) n')
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))->groupBy('status', 'currency_id')->get(),
            'payments' => PartnerCommissionPayment::with('currency')->when($orgId, fn ($q) => $q->where('organization_id', $orgId))->latest('paid_on')->limit(20)->get(),
            'payouts' => $payable ? PartnerPayout::where('organization_id', $orgId)->where('status', 'paid')
                ->whereNotIn('id', PartnerCommissionPayment::whereNotNull('partner_payout_id')->select('partner_payout_id'))->latest('id')->get() : collect(),
            'payable' => $payable,
            'can' => fn ($r) => \App\Support\NetworkAccess::can($u, $r),
            'me' => (int) $u->id,
        ]);
    }

    public function saveRule(Request $request, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate([
            'billing_plan_id' => ['nullable', 'integer', 'exists:central.billing_plans,id'],
            'rate' => ['required', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'], 'recurrence_months' => ['required', 'integer', 'min:1', 'max:120'],
            'valid_from' => ['required', 'date'], 'note' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $svc->saveRule($d, $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Ligne de grille ajoutée. Elle s’applique aux factures payées à partir de sa date de début.'));
    }

    public function endRule(Request $request, int $rule, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['valid_to' => ['required', 'date']]);
        try {
            $svc->endRule(PartnerCommissionRule::findOrFail($rule), $d['valid_to']);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Ligne de grille terminée.'));
    }

    public function compute(PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $r = $svc->computeDue();

        return back()->with('success', __('Calcul effectué : :n commission(s) nouvelle(s), :v annulation(s) de facture répercutée(s).', ['n' => $r['created'], 'v' => $r['voided']]));
    }

    public function validateMany(Request $request, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer']], ['ids.required' => __('Cochez au moins une commission.')]);
        $n = $svc->validate($d['ids'], (int) $request->user('network')->id, (string) $request->user('network')->name);

        return back()->with('success', __('Commissions validées : :n.', ['n' => $n]));
    }

    public function cancel(Request $request, int $commission, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        try {
            $svc->cancel(PartnerCommission::findOrFail($commission), $d['reason']);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Commission annulée.'));
    }

    /** Relevé mensuel d'un partenaire (Excel, repli CSV), le même que celui de son espace. */
    public function statement(Request $request, int $organization, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $months = \App\Http\Controllers\Organization\PartnerEarningsController::months();
        $m = array_key_exists((string) $request->query('mois'), $months) ? $request->query('mois') : now()->format('Y-m');

        return \App\Http\Controllers\Organization\PartnerEarningsController::download(
            Organization::where('type', 'partner')->findOrFail($organization), $m, $svc, $request->query('format') === 'csv');
    }

    public function pay(Request $request, int $organization, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        $org = Organization::where('type', 'partner')->findOrFail($organization);
        $d = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer'],
            'method' => ['required', Rule::in(array_keys(PartnerCommissionPayment::METHODS))],
            'reference' => ['required', 'string', 'max:120'], 'paid_on' => ['required', 'date'],
            'partner_payout_id' => ['nullable', 'integer'],
        ], ['ids.required' => __('Cochez au moins une commission.')]);
        try {
            $p = $svc->pay($org, $d['ids'], $d, (int) $request->user('network')->id, (string) $request->user('network')->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Paiement enregistré : :amount.', ['amount' => $p->currency?->format($p->amount_minor) ?? $p->amount_minor]));
    }
}
