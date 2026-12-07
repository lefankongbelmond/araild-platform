<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Partner\PartnerContractVersion;
use App\Models\Partner\PartnerProspect;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerRelationsService;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Espace partenaire (lot PA2) : contrat à accepter, prospects (suivi commercial simple). */
class PartnerRelationsController extends Controller
{
    public function contract(PartnerRelationsService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(PartnerRelationsService::ready(), 404);

        return view('organization.partner-contract', ['org' => $org, 'current' => PartnerContractVersion::current(),
            'acceptance' => $svc->currentAcceptance($org->id), 'canAccept' => OrganizationAccess::can('org.partner.contract.accept')]);
    }

    public function accept(Request $request, PartnerRelationsService $svc)
    {
        $m = OrganizationAccess::current();
        $request->validate(['read' => ['accepted']], ['read.accepted' => __('Cochez la case pour confirmer avoir lu le contrat.')]);
        try {
            $svc->accept($m->organization, (int) $request->user('org')->id, (string) $request->user('org')->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Contrat accepté.'));
    }

    public function prospects(Request $request)
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(PartnerRelationsService::ready(), 404);
        $stage = array_key_exists((string) $request->query('etape'), PartnerProspect::STAGES) ? $request->query('etape') : null;
        $all = PartnerProspect::where('organization_id', $org->id);
        $edit = $request->query('modifier') ? PartnerProspect::where('organization_id', $org->id)->find((int) $request->query('modifier')) : null;

        return view('organization.partner-prospects', [
            'org' => $org, 'stage' => $stage, 'edit' => $edit, 'creating' => $request->boolean('nouveau'),
            'counts' => (clone $all)->selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage'),
            'prospects' => (clone $all)->when($stage, fn ($q) => $q->where('stage', $stage))->orderByRaw('next_action_on is null')->orderBy('next_action_on')->latest('updated_at')->paginate(30)->withQueryString(),
            'kinds' => array_map('__', PartnerProspect::KINDS), 'stages' => array_map('__', PartnerProspect::STAGES),
        ]);
    }

    public function saveProspect(Request $request, PartnerRelationsService $svc, ?int $prospect = null)
    {
        $org = OrganizationAccess::current()->organization;
        $d = $request->validate([
            'name' => ['required', 'string', 'max:180'], 'kind' => ['required', Rule::in(array_keys(PartnerProspect::KINDS))],
            'city' => ['nullable', 'string', 'max:120'], 'country' => ['nullable', 'string', 'max:120'],
            'consent' => ['nullable', 'boolean'], 'consent_note' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:160'], 'contact_phone' => ['nullable', 'string', 'max:40'], 'contact_email' => ['nullable', 'email:rfc', 'max:180'],
            'stage' => ['required', Rule::in(array_keys(PartnerProspect::STAGES))], 'next_action_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'], 'lost_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $p = $prospect ? PartnerProspect::where('organization_id', $org->id)->findOrFail($prospect) : null;
        try {
            $p = $svc->saveProspect($org, $p, $d, (int) $request->user('org')->id, $request->user('org')->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('org.partner.prospects')->with('success', __('Prospect enregistré.'));
    }
}
