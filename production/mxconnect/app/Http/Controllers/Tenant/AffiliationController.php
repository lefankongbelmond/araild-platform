<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\OrganizationMutualLink;
use App\Services\OrganizationRefusal;
use App\Services\OrganizationService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Affiliations de la mutuelle à une fédération ou un réseau mutualiste (écosystème, lot S2 — 2026-12-07).
 * Les demandes sont faites par l'équipe du réseau MX-CONNECT ; seule la mutuelle les accepte ou les
 * refuse (administrateur, motif obligatoire pour un refus). Lecture : administrateur, contrôleur, auditeur.
 * Les liens sont en base centrale, toujours filtrés sur la mutuelle en cours (jamais ceux d'une autre).
 */
class AffiliationController extends Controller
{
    public function __construct(private OrganizationService $service)
    {
    }

    public function index()
    {
        $links = OrganizationMutualLink::with('organization.country')->where('mutual_id', tenant('id'))
            ->orderByRaw("case status when 'requested' then 0 when 'active' then 1 else 2 end")->orderByDesc('id')->get();

        return view('tenant.affiliations.index', ['links' => $links, 'canDecide' => TenantAccess::can('affiliations.decide')]);
    }

    public function decide(Request $request, int $link)
    {
        $l = $this->mine($link);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:500']]);

        try {
            $this->service->decide($l, $data['decision'] === 'approve', $this->who($request), $data['note'] ?? null);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $data['decision'] === 'approve'
            ? __('Affiliation acceptée : la mutuelle est rattachée à :org.', ['org' => $l->organization->name])
            : __('Demande d’affiliation refusée.'));
    }

    public function end(Request $request, int $link)
    {
        $l = $this->mine($link);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']], ['note.*' => __('Indiquez le motif (5 caractères au moins).')]);
        if ($l->status !== 'active') {
            return back()->with('error', __('Cette affiliation n’est plus en cours.'));
        }

        try {
            $this->service->end($l, $this->who($request), $data['note']);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Affiliation terminée.'));
    }

    /** Lien de CETTE mutuelle seulement (404 sinon). */
    private function mine(int $id): OrganizationMutualLink
    {
        return OrganizationMutualLink::with('organization')->where('mutual_id', tenant('id'))->findOrFail($id);
    }

    private function who(Request $request): string
    {
        return trim($request->user()->name . ' (' . tenant('name') . ')');
    }
}
