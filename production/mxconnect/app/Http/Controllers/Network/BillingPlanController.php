<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingPlan;
use App\Models\Central\Currency;
use App\Support\ProductCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Billing plan catalogue (Phase 4 SaaS billing). Super-admin only. */
class BillingPlanController extends Controller
{
    public function index()
    {
        $this->authorize('network-route');
        return view('network.billing.plans', [
            'plans'      => BillingPlan::with('currency')->withCount('subscriptions')->orderBy('price_minor')->get(),
            'currencies' => Currency::on('central')->where('active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('network-route');
        $data = $request->validate([
            'code'        => ['required', 'string', 'max:40', 'unique:central.billing_plans,code'],
            'name'        => ['required', 'string', 'max:120'],
            'price'       => ['required', 'numeric', 'min:0'],
            'currency_id' => ['required', 'integer'],
            'interval'    => ['required', 'in:monthly,annual'],
            'max_members' => ['nullable', 'integer', 'min:0'],
        ] + $this->moduleRules());

        $currency = Currency::on('central')->findOrFail($data['currency_id']);

        BillingPlan::create([
            'code'        => $data['code'],
            'name'        => $data['name'],
            'price_minor' => $currency->toMinor((float) $data['price']),
            'currency_id' => $data['currency_id'],
            'interval'    => $data['interval'],
            'max_members' => $data['max_members'] ?? null,
            'active'      => true,
            // Produit, gamme et modules (lot S3, 2026-12-08)
            'product'     => 'mutuelle',
            'tier'        => $data['tier'] ?? null,
            'modules'     => $this->modulesFrom($data),
        ]);

        return back()->with('success', __('mxconnect.billing.plan_created'));
    }

    /**
     * Modifier un plan (lot S3, 2026-12-08) : nom, gamme, modules, plafond d'adhérents. Le prix et la
     * périodicité ne changent pas ici (les factures déjà émises gardent leur montant ; pour un autre
     * prix, créer un autre plan). « Tous les modules » = aucune restriction (comportement d'avant).
     */
    public function update(Request $request, BillingPlan $plan)
    {
        $this->authorize('network-route');
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'max_members' => ['nullable', 'integer', 'min:0'],
        ] + $this->moduleRules());

        $plan->update([
            'name'        => $data['name'],
            'max_members' => $data['max_members'] ?? null,
            'tier'        => $data['tier'] ?? null,
            'modules'     => $this->modulesFrom($data),
        ]);

        return back()->with('success', __('Plan « :name » enregistré.', ['name' => $plan->name]));
    }

    private function moduleRules(): array
    {
        return [
            'tier'        => ['nullable', Rule::in(array_keys(ProductCatalog::TIERS))],
            'scope'       => ['nullable', 'in:all,selected'],
            'modules'     => ['nullable', 'array'],
            'modules.*'   => ['string', Rule::in(ProductCatalog::optionalModules())],
        ];
    }

    /** null = tous les modules ; sinon la liste cochée (le socle est toujours inclus). */
    private function modulesFrom(array $data): ?array
    {
        if (($data['scope'] ?? 'all') !== 'selected') {
            return null;
        }

        return array_values(array_intersect(ProductCatalog::optionalModules(), (array) ($data['modules'] ?? [])));
    }

    public function toggle(BillingPlan $plan)
    {
        $this->authorize('network-route');
        $plan->update(['active' => ! $plan->active]);
        return back()->with('success', __('mxconnect.billing.plan_toggled'));
    }
}
