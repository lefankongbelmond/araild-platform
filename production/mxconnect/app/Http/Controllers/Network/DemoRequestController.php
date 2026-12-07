<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\DemoRequest;
use Illuminate\Http\Request;

/** Demandes de démonstration reçues depuis la page d'accueil (super-admin uniquement). */
class DemoRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(\App\Support\NetworkAccess::can($request->user('network'), $request->route()?->getName()), 403);   // matrice NetworkAccess

        $items = DemoRequest::orderByRaw("status = 'new' desc")->latest()->paginate(30);
        // Programme partenaire (lot PA1) : partenaire auquel la demande est attribuée, s'il y en a un.
        $by = \App\Services\Partner\PartnerProgramService::ready()
            ? \Illuminate\Support\Facades\DB::connection('central')->table('partner_leads')
                ->join('organizations', 'organizations.id', '=', 'partner_leads.organization_id')
                ->whereIn('partner_leads.demo_request_id', $items->pluck('id'))->pluck('organizations.name', 'partner_leads.demo_request_id')
            : collect();

        return view('network.demos.index', ['items' => $items, 'partnerOf' => $by]);
    }

    public function status(Request $request, DemoRequest $demo)
    {
        abort_unless(\App\Support\NetworkAccess::can($request->user('network'), $request->route()?->getName()), 403);   // matrice NetworkAccess
        $demo->update($request->validate(['status' => ['required', 'in:new,contacted,closed']]));

        return back()->with('success', __('Demande mise à jour.'));
    }
}
