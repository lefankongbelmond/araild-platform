<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Currency;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerCampaign;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerCommissionService;
use Illuminate\Http\Request;

/** Campagnes partenaires (lot PA4) : bonus sur les ventes PAYÉES, jamais sur le recrutement de partenaires. */
class PartnerCampaignController extends Controller
{
    public function index(Request $request, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        abort_unless(PartnerCommissionService::ready(), 404);
        $campaigns = PartnerCampaign::with('organization:id,name', 'currency')->latest('starts_on')->get();
        $progress = [];
        foreach ($campaigns->where('status', 'active') as $c) {
            foreach ($svc->campaignOrgs($c) as $o) {
                $progress[$c->id][] = ['org' => $o, 'n' => $svc->campaignProgress($c, $o->id)];
            }
        }

        return view('network.partners.campaigns', [
            'campaigns' => $campaigns, 'progress' => $progress,
            'partners' => Organization::where('type', 'partner')->orderBy('name')->get(['id', 'name']),
            'currencies' => Currency::where('active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'canEdit' => \App\Support\NetworkAccess::can($request->user('network'), 'network.partners.campaigns.store'),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('network-route');
        $d = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'],
            'organization_id' => ['nullable', 'integer'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'target_clients' => ['required', 'integer', 'min:1', 'max:1000'], 'bonus' => ['required', 'numeric', 'min:1'],
            'currency_id' => ['required', 'integer', 'exists:central.currencies,id'],
        ]);
        if (! empty($d['organization_id'])) {
            Organization::where('type', 'partner')->findOrFail($d['organization_id']);
        }
        $cur = Currency::findOrFail($d['currency_id']);
        PartnerCampaign::create(['name' => $d['name'], 'description' => $d['description'] ?? null, 'organization_id' => ($d['organization_id'] ?? null) ?: null,
            'starts_on' => $d['starts_on'], 'ends_on' => $d['ends_on'], 'target_clients' => $d['target_clients'],
            'bonus_minor' => $cur->toMinor((float) $d['bonus']), 'currency_id' => $cur->id, 'status' => 'active', 'created_by_name' => $request->user('network')?->name]);

        return back()->with('success', __('Campagne créée.'));
    }

    public function close(Request $request, int $campaign, PartnerCommissionService $svc)
    {
        $this->authorize('network-route');
        try {
            $n = $svc->closeCampaign(PartnerCampaign::findOrFail($campaign));
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Campagne clôturée : :n bonus à valider.', ['n' => $n]));
    }

    public function cancel(Request $request, int $campaign)
    {
        $this->authorize('network-route');
        $c = PartnerCampaign::findOrFail($campaign);
        if ($c->status !== 'active') {
            return back()->with('error', __('Cette campagne n’est plus en cours.'));
        }
        $c->update(['status' => 'cancelled']);

        return back()->with('success', __('Campagne annulée.'));
    }
}
