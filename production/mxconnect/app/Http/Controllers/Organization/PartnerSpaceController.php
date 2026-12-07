<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Central\DemoRequest;
use App\Models\Partner\PartnerProfile;
use App\Services\Partner\PartnerProgramService;
use App\Support\OrganizationAccess;

/** Espace partenaire : code, lien, QR et suivi (lot PA1, 2026-12-30). Aucune identité de demandeur affichée. */
class PartnerSpaceController extends Controller
{
    public function program(PartnerProgramService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        $profile = PartnerProgramService::ready() ? PartnerProfile::where('organization_id', $org->id)->first() : null;
        $qr = null;
        if ($profile) {
            try {
                $qr = (string) \F9WebLtd\QrCode\Facades\QrCode::size(200)->margin(1)->generate($profile->link());
            } catch (\Throwable) {
                $qr = null;
            }
        }

        return view('organization.partner', [
            'org' => $org, 'profile' => $profile, 'qr' => $qr,
            'stats' => $profile ? $svc->stats($org->id) : null,
            'leads' => $profile ? $svc->leads($org->id) : collect(),
            'leadStatuses' => array_map('__', DemoRequest::STATUSES), 'ranges' => DemoRequest::RANGES,
            // Versements CamPay (VERSION 2026.12.31).
            'payouts' => $profile && \App\Payments\CamPay\CamPayService::tableReady()
                ? \App\Models\Partner\PartnerPayout::where('organization_id', $org->id)->whereIn('status', ['processing', 'paid', 'failed'])->latest('id')->limit(30)->get() : collect(),
            // Lot PA2 : contrat en vigueur, mutuelles clientes (nom et dates seulement).
            'contract' => \App\Services\Partner\PartnerRelationsService::ready() ? \App\Models\Partner\PartnerContractVersion::current() : null,
            'acceptance' => \App\Services\Partner\PartnerRelationsService::ready() ? app(\App\Services\Partner\PartnerRelationsService::class)->currentAcceptance($org->id) : null,
            'clients' => \App\Services\Partner\PartnerRelationsService::ready()
                ? \App\Models\Partner\PartnerMutualLink::with('mutual:id,name')->where('organization_id', $org->id)->orderByRaw("status = 'active' desc")->latest('started_on')->get() : collect(),
            'canPhone' => $profile && OrganizationAccess::can('org.partner.phone') && \Illuminate\Support\Facades\Schema::connection('central')->hasColumn('partner_profiles', 'payout_phone'),
        ]);
    }

    /** Numéro Mobile Money de versement, fixé par le responsable du partenariat (jamais par l'équipe MX-CONNECT). */
    public function phone(\Illuminate\Http\Request $request)
    {
        $org = OrganizationAccess::current()->organization;
        $profile = PartnerProfile::where('organization_id', $org->id)->firstOrFail();
        $d = $request->validate(['payout_phone' => ['required', 'string', 'max:30']]);
        $phone = \App\Payments\CamPay\CamPayService::normalizePhone($d['payout_phone']);
        if (! $phone) {
            return back()->withErrors(['payout_phone' => __('Numéro Mobile Money invalide : indiquez un numéro camerounais (ex. 6 70 00 00 00).')]);
        }
        if ($profile->payout_phone !== $phone) {
            $profile->payout_phone = $phone;
            $profile->payout_phone_set_at = now();
            $profile->log('payout_phone_set', $request->user('org')?->name, ['phone' => substr($phone, 0, 5) . '•••' . substr($phone, -2)]);
            $profile->save();
        }

        return back()->with('success', __('Numéro de versement enregistré.'));
    }
}
