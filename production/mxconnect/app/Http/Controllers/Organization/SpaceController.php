<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Central\OrganizationMutualLink;
use App\Services\Organization\FederationIndicatorsService;
use App\Support\SimpleXlsx;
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
            // Entreprise (lot E3) : chiffres clés de l'année en cours, lus dans les mutuelles partenaires.
            'hr'       => $org->type === 'employer' ? app(\App\Services\Organization\EmployerIndicatorsService::class)->build($org, (int) now()->year)['totals'] : null,
            // Partenaire (lot PA1) : visites et demandes de démonstration attribuées au code.
            'partner'  => $org->type === 'partner' && \App\Services\Partner\PartnerProgramService::ready()
                ? app(\App\Services\Partner\PartnerProgramService::class)->stats($org->id) + ['profile' => \App\Models\Partner\PartnerProfile::where('organization_id', $org->id)->first()]
                : null,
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

    // --- Indicateurs du réseau (fédération, lot F2 — 2026-12-17) ---

    public function indicators(Request $request, FederationIndicatorsService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        $data = $svc->build($org, (int) $request->query('annee', now()->year));

        return view('organization.indicators', ['org' => $org, 'd' => $data, 'currencies' => FederationIndicatorsService::currencies($data),
            'years' => FederationIndicatorsService::years(), 'threshold' => FederationIndicatorsService::THRESHOLD]);
    }

    /** Export Excel (.xlsx ; CSV si l'extension zip manque) : synthèse par devise et ligne par mutuelle. */
    public function exportIndicators(Request $request, FederationIndicatorsService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        $d = $svc->build($org, (int) $request->query('annee', now()->year));
        $cur = FederationIndicatorsService::currencies($d);
        $major = fn ($minor, $c) => $c ? round($minor / (10 ** $c->minor_unit), (int) $c->minor_unit) : $minor;
        $rate = fn ($n, $den) => FederationIndicatorsService::rate((int) $n, (int) $den);

        $summary = [[__('Indicateurs du réseau'), $org->name], [__('Période'), __('du :from au :to', ['from' => $d['from'], 'to' => $d['to']])],
            [__('Mutuelles affiliées'), $d['totals']['mutuals']], [__('Mutuelles comptées'), $d['totals']['shown']],
            [__('Mutuelles sous le seuil de :n adhérents (non comptées)', ['n' => FederationIndicatorsService::THRESHOLD]), $d['totals']['masked']],
            [__('Données indisponibles'), $d['totals']['errors']],
            [__('Adhérents couverts'), $d['totals']['members']['covered']], [__('Bénéficiaires couverts'), $d['totals']['members']['beneficiaries']],
            [__('Prestations validées'), $d['totals']['prestations_count']['validated']], [], 
            [__('Devise'), __('Mutuelles'), __('Cotisations attendues'), __('Taux de recouvrement (%)'), __('Cotisations encaissées'), __('Arriérés'),
                __('Montant facturé'), __('Pris en charge par les mutuelles'), __('Tickets modérateurs'), __('Sinistralité (%)')]];
        foreach ($d['totals']['by_currency'] as $cid => $b) {
            $c = $cur[$cid] ?? null;
            $summary[] = [$c?->code ?? '—', $b['mutuals'], $major($b['expected'], $c), $rate($b['paid_on_expected'], $b['expected']), $major($b['collected'], $c),
                $major($b['overdue'], $c), $major($b['billed'], $c), $major($b['covered'], $c), $major($b['copay'], $c), $rate($b['covered'], $b['collected'])];
        }
        $rows = [[__('Mutuelle'), __('Devise'), __('Adhérents couverts'), __('dont suspendus'), __('Bénéficiaires couverts'), __('Cotisations attendues'),
            __('Taux de recouvrement (%)'), __('Cotisations encaissées'), __('Arriérés'), __('Prestations validées'), __('Pris en charge par la mutuelle'), __('Sinistralité (%)')]];
        foreach ($d['rows'] as $r) {
            $c = $cur[$r['currency_id']] ?? null;
            if ($r['state'] !== 'ok') {
                $rows[] = [$r['name'], $c?->code ?? '—', $r['state'] === 'masked' ? __('Moins de :n adhérents : chiffres masqués', ['n' => FederationIndicatorsService::THRESHOLD]) : __('Données momentanément indisponibles')];
                continue;
            }
            $rows[] = [$r['name'], $c?->code ?? '—', $r['members']['covered'], $r['members']['suspended'], $r['members']['beneficiaries'],
                $major($r['contributions']['expected'], $c), $rate($r['contributions']['paid_on_expected'], $r['contributions']['expected']),
                $major($r['contributions']['collected'], $c), $major($r['contributions']['overdue'], $c), $r['prestations']['validated'],
                $major($r['prestations']['covered'], $c), $rate($r['prestations']['covered'], $r['contributions']['collected'])];
        }
        $sheets = [__('Synthèse') => $summary, __('Par mutuelle') => $rows];
        $name = 'indicateurs-reseau-' . \Illuminate\Support\Str::slug($org->short_name ?: $org->name) . '-' . $d['year'];

        if ($request->query('format') === 'csv' || ! SimpleXlsx::available()) {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($sheets as $sheet => $lines) {
                fputcsv($out, [$sheet], ';');
                foreach ($lines as $line) { fputcsv($out, $line, ';'); }
                fputcsv($out, [], ';');
            }
            rewind($out);

            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$name}.csv\""])->setPrivate();
        }

        return response(SimpleXlsx::build($sheets), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$name}.xlsx\"",
        ])->setPrivate();
    }
}
