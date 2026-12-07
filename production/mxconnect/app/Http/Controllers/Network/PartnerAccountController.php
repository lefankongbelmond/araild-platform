<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerMutualLink;
use App\Models\Partner\PartnerProfile;
use App\Models\Partner\PartnerProspect;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerProgramService;
use App\Services\Partner\PartnerRelationsService;
use Illuminate\Http\Request;

/**
 * Fiche d'un partenaire côté équipe (lot PA2) : contrat accepté, mutuelles clientes (rattachement exclusif et
 * daté), prospects (sans les coordonnées des personnes, qui restent dans l'espace du partenaire).
 */
class PartnerAccountController extends Controller
{
    public function show(Request $request, int $organization, PartnerProgramService $program, PartnerRelationsService $svc)
    {
        $this->authorize('network-route');
        $org = Organization::where('type', 'partner')->findOrFail($organization);
        $ready = PartnerRelationsService::ready();
        $profile = PartnerProfile::where('organization_id', $org->id)->first();
        $taken = $ready ? PartnerMutualLink::whereNotNull('active_mutual_id')->pluck('active_mutual_id') : collect();

        return view('network.partners.show', [
            'org' => $org, 'profile' => $profile, 'ready' => $ready,
            'stats' => $profile ? $program->stats($org->id) : null,
            'acceptance' => $ready ? $svc->currentAcceptance($org->id) : null,
            'current' => $ready ? \App\Models\Partner\PartnerContractVersion::current() : null,
            'links' => $ready ? PartnerMutualLink::with('mutual:id,name,slug,status')->where('organization_id', $org->id)->orderByRaw("status = 'active' desc")->latest('started_on')->get() : collect(),
            'prospects' => $ready ? PartnerProspect::where('organization_id', $org->id)->latest('updated_at')->limit(100)->get() : collect(),
            'mutuals' => Mutual::query()->whereNotIn('id', $taken)->orderBy('name')->get(['id', 'name']),
            'canAttach' => \App\Support\NetworkAccess::can($request->user('network'), 'network.partners.clients.store'),
        ]);
    }

    public function attach(Request $request, int $organization, PartnerRelationsService $svc)
    {
        $this->authorize('network-route');
        $org = Organization::where('type', 'partner')->findOrFail($organization);
        $d = $request->validate([
            'mutual_id' => ['required', 'string', 'max:64'], 'started_on' => ['required', 'date'],
            'source' => ['required', 'in:manual,lead,prospect'], 'partner_prospect_id' => ['nullable', 'integer'],
        ]);
        try {
            $svc->attach($org, $d['mutual_id'], $d['started_on'], $d['source'], $d['partner_prospect_id'] ?? null, $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Mutuelle cliente rattachée au partenaire.'));
    }

    public function end(Request $request, int $link, PartnerRelationsService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['ended_on' => ['required', 'date'], 'note' => ['required', 'string', 'max:255']]);
        try {
            $svc->end(PartnerMutualLink::findOrFail($link), $d['ended_on'], $d['note'], $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Rattachement terminé.'));
    }
}
