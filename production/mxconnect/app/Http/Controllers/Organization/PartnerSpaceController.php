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
        ]);
    }
}
