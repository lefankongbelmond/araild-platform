<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerApplication;
use App\Models\Partner\PartnerProfile;
use App\Services\OrganizationRefusal;
use App\Services\Partner\PartnerProgramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Programme partenaire côté équipe MX-CONNECT (lot PA1, 2026-12-30) : candidatures, acceptation (organisation
 * partenaire + premier accès + code), refus motivé, activation du code d'une organisation partenaire existante,
 * suspension du code. Droits : matrice NetworkAccess (network.partners.*).
 */
class PartnerController extends Controller
{
    public function index(Request $request, PartnerProgramService $svc)
    {
        $this->authorize('network-route');
        $status = array_key_exists((string) $request->get('statut'), PartnerApplication::STATUSES) ? $request->get('statut') : 'new';
        $profiles = PartnerProfile::with('organization')->get()->keyBy('organization_id');
        $partners = Organization::where('type', 'partner')->orderBy('name')->get()
            ->map(fn ($o) => ['org' => $o, 'profile' => $profiles[$o->id] ?? null, 'stats' => isset($profiles[$o->id]) ? $svc->stats($o->id) : null]);

        return view('network.partners.index', [
            'status' => $status,
            'applications' => PartnerApplication::where('status', $status)->latest()->paginate(30)->withQueryString(),
            'counts' => PartnerApplication::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'partners' => $partners, 'kinds' => array_map('__', PartnerApplication::KINDS),
            // Versements CamPay (VERSION 2026.12.31).
            'payoutsOn' => \App\Payments\CamPay\CamPayService::enabledFor('partner_payout'),
            'payouts' => \App\Payments\CamPay\CamPayService::tableReady()
                ? \App\Models\Partner\PartnerPayout::with('organization:id,name,type,status', 'transaction')->latest('id')->limit(30)->get() : collect(),
        ]);
    }

    public function approve(Request $request, PartnerApplication $application, PartnerProgramService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate([
            'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:180'], 'phone' => ['nullable', 'string', 'max:40'],
        ]);
        try {
            [$org, $temp, $profile] = $svc->approve($application, $d, $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('network.partners.index', ['statut' => 'approved'])
            ->with('success', __('Candidature acceptée : partenaire « :name », code :code.', ['name' => $org->name, 'code' => $profile->code]))
            ->with('temp_password', $temp ? ['email' => $d['email'], 'password' => $temp] : null);
    }

    public function reject(Request $request, PartnerApplication $application, PartnerProgramService $svc)
    {
        $this->authorize('network-route');
        $d = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']],
            ['note.required' => __('Indiquez le motif du refus (5 caractères au moins).'), 'note.min' => __('Indiquez le motif du refus (5 caractères au moins).')]);
        try {
            $svc->reject($application, $d['note'], $request->user('network')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Candidature refusée.'));
    }

    public function enable(Request $request, int $organization, PartnerProgramService $svc)
    {
        $this->authorize('network-route');
        $org = Organization::where('type', 'partner')->findOrFail($organization);
        $p = $svc->enable($org, $request->user('network')?->name);

        return back()->with('success', __('Programme activé pour « :name » : code :code.', ['name' => $org->name, 'code' => $p->code]));
    }

    public function status(Request $request, int $organization, PartnerProgramService $svc)
    {
        $this->authorize('network-route');
        $p = PartnerProfile::where('organization_id', $organization)->firstOrFail();
        $d = $request->validate(['status' => ['required', 'in:active,paused']]);
        $svc->setStatus($p, $d['status'], $request->user('network')?->name);

        return back()->with('success', $d['status'] === 'paused' ? __('Code suspendu : le lien ne compte plus de visites ni de demandes.') : __('Code réactivé.'));
    }
}
