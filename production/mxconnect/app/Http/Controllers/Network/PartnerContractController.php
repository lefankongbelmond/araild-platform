<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Partner\PartnerContractAcceptance;
use App\Models\Partner\PartnerContractVersion;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerRelationsService;
use Illuminate\Http\Request;

/** Contrat type de partenariat, versionné (lot PA2). Une version publiée est figée ; le texte doit être validé juridiquement. */
class PartnerContractController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('network-route');
        abort_unless(PartnerRelationsService::ready(), 404);
        $versions = PartnerContractVersion::orderByDesc('id')->get();
        $edit = $request->query('modifier') ? $versions->firstWhere('id', (int) $request->query('modifier')) : null;

        return view('network.partners.contract', [
            'versions' => $versions, 'edit' => $edit && $edit->status === 'draft' ? $edit : null,
            'accepted' => PartnerContractAcceptance::selectRaw('partner_contract_version_id, count(*) n')->groupBy('partner_contract_version_id')->pluck('n', 'partner_contract_version_id'),
            'canEdit' => \App\Support\NetworkAccess::can($request->user('network'), 'network.partners.contract.save'),
        ]);
    }

    public function save(Request $request, PartnerRelationsService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate([
            'id' => ['nullable', 'integer'],
            'version' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z.\-]+$/'],
            'title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'min:50', 'max:60000'],
        ]);
        try {
            $v = $svc->saveDraft(! empty($d['id']) ? PartnerContractVersion::findOrFail($d['id']) : null, $d, $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('network.partners.contract', ['modifier' => $v->id])->with('success', __('Brouillon enregistré.'));
    }

    public function publish(Request $request, int $version, PartnerRelationsService $svc)
    {
        $this->authorize('network-route');
        try {
            $svc->publish(PartnerContractVersion::findOrFail($version), $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('network.partners.contract')->with('success', __('Version publiée : chaque partenaire devra l’accepter.'));
    }
}
