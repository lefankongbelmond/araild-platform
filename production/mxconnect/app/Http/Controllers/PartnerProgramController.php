<?php

namespace App\Http\Controllers;

use App\Models\Partner\PartnerApplication;
use App\Services\Partner\PartnerProgramService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Page publique du programme partenaire et candidature (lot PA1, 2026-12-30). Aucune promesse de
 * rémunération : les conditions sont fixées dans un contrat signé avec ARAILD après acceptation.
 */
class PartnerProgramController extends Controller
{
    public function show()
    {
        return view('home.partners', ['kinds' => array_map('__', PartnerApplication::KINDS)]);
    }

    public function apply(Request $request, PartnerProgramService $svc)
    {
        abort_unless(PartnerProgramService::ready(), 404);
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:160'],
            'organisation' => ['required', 'string', 'max:180'],
            'kind'         => ['required', Rule::in(array_keys(PartnerApplication::KINDS))],
            'email'        => ['required', 'email:rfc', 'max:180'],
            'phone'        => ['nullable', 'string', 'max:40'],
            'country'      => ['nullable', 'string', 'max:120'],
            'city'         => ['nullable', 'string', 'max:120'],
            'message'      => ['nullable', 'string', 'max:2000'],
            'consent'      => ['accepted'],
            'website'      => ['nullable', 'max:0'],          // piège à robots
        ], ['consent.accepted' => __('Merci d’accepter que l’équipe MX-CONNECT traite votre candidature.')]);
        $svc->apply($data);

        return redirect()->to(route('partners.program') . '#candidature')
            ->with('partner_ok', __('Merci ! Votre candidature est enregistrée. L’équipe MX-CONNECT l’examine et vous répond par e-mail.'));
    }
}
