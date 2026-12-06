<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationMembership;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;

/**
 * Espace organisation (phase 4, lot F1 — 2026-12-16) : tableau de bord et, pour une fédération, la liste
 * de ses mutuelles affiliées (affiliations ACCEPTÉES par chaque mutuelle). Aucune donnée d'adhérent ni
 * chiffre d'une mutuelle ici : les indicateurs agrégés arrivent au lot F2.
 */
class SpaceController extends Controller
{
    public function dashboard()
    {
        $m = OrganizationAccess::current();
        $org = $m->organization;
        $links = $org->links()->where('kind', 'federation_member')->get(['id', 'status']);

        return view('organization.dashboard', [
            'org'      => $org,
            'affiliated' => $links->where('status', 'active')->count(),
            'requested'  => $links->where('status', 'requested')->count(),
            'team'     => OrganizationMembership::where('organization_id', $org->id)->where('active', true)->count(),
        ]);
    }

    public function switch(Request $request)
    {
        $id = (int) $request->input('membership');
        abort_unless($request->user('org')->activeMemberships()->whereKey($id)->exists(), 403);
        $request->session()->put('org_membership', $id);

        return redirect()->route('org.dashboard');
    }

    /** Fédération : mutuelles affiliées (en vigueur) et demandes en attente de leur accord. */
    public function mutuals()
    {
        $org = OrganizationAccess::current()->organization;
        $links = OrganizationMutualLink::query()->where('organization_id', $org->id)->where('kind', 'federation_member')
            ->whereIn('status', ['active', 'requested'])
            ->with(['mutual' => fn ($q) => $q->select(['id', 'name', 'city', 'region', 'country_id', 'status'])->with('country:id,name')])
            ->orderByRaw("case when status = 'active' then 0 else 1 end")->orderBy('id')->get();

        return view('organization.mutuals', ['org' => $org, 'links' => $links]);
    }
}
