<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Services\Organization\EmployerIndicatorsService;
use App\Support\OrganizationAccess;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;

/**
 * Tableau de bord RH de l'entreprise (lot E3 — 2026-12-22) : tous les rôles de l'entreprise.
 * Chiffres réels lus dans chaque mutuelle partenaire, aucune donnée de santé.
 */
class HrIndicatorsController extends Controller
{
    public function __construct(private EmployerIndicatorsService $svc) {}

    public function index(Request $request)
    {
        $org = OrganizationAccess::current()->organization;
        $d = $this->svc->build($org, (int) $request->query('annee', now()->year));

        return view('organization.hr', ['org' => $org, 'd' => $d, 'currencies' => EmployerIndicatorsService::currencies($d), 'years' => EmployerIndicatorsService::years()]);
    }

    /** Export Excel (.xlsx ; CSV si l'extension zip manque ou sur demande). */
    public function export(Request $request)
    {
        $org = OrganizationAccess::current()->organization;
        $d = $this->svc->build($org, (int) $request->query('annee', now()->year));
        $cur = EmployerIndicatorsService::currencies($d);
        $major = fn ($minor, $c) => $c ? round($minor / (10 ** $c->minor_unit), (int) $c->minor_unit) : $minor;
        $rate = fn ($n, $den) => EmployerIndicatorsService::rate((int) $n, (int) $den);
        $t = $d['totals'];

        $summary = [[__('Tableau de bord RH'), $org->name], [__('Année'), $d['year']], [__('Calculé le'), $d['computed_at']],
            [__('Mutuelles partenaires'), $t['mutuals']], [__('Données indisponibles'), $t['errors']],
            [__('Contrats en vigueur'), $t['contracts']['active']], [__('Contrats suspendus'), $t['contracts']['suspended']],
            [__('Salariés rattachés'), $t['workers']['active']], [__('Couverts'), $t['workers']['covered']],
            [__('Couverture suspendue'), $t['workers']['suspended']], [__('Non couverts'), $t['workers']['not_covered']],
            [__('Entrées dans l’année'), $t['workers']['joined']], [__('Sorties dans l’année'), $t['workers']['left']],
            [__('Demandes en attente'), $t['requests']['pending']], [__('Demandes appliquées dans l’année'), $t['requests']['applied']],
            [__('Demandes refusées dans l’année'), $t['requests']['rejected']], [],
            [__('Devise'), __('Cotisations par échéance'), __('Part patronale'), __('Part salariale'), __('Appels de l’année'), __('Montant appelé'),
                __('Réglé'), __('Taux de règlement (%)'), __('Reste à régler'), __('Appels en retard'), __('Reste en retard')]];
        foreach ($t['by_currency'] as $cid => $b) {
            $c = $cur[$cid] ?? null;
            $summary[] = [$c?->code ?? '—', $major($b['shares']['contribution'], $c), $major($b['shares']['employer'], $c), $major($b['shares']['worker'], $c),
                $b['calls']['count'], $major($b['calls']['called'], $c), $major($b['calls']['paid'], $c), $rate($b['calls']['paid'], $b['calls']['called']),
                $major($b['calls']['rest'], $c), $b['calls']['overdue'], $major($b['calls']['overdue_rest'], $c)];
        }
        $rows = [[__('Mutuelle'), __('Devise'), __('Contrats en vigueur'), __('Salariés rattachés'), __('Couverts'), __('Couverture suspendue'), __('Non couverts'),
            __('Part patronale'), __('Montant appelé'), __('Réglé'), __('Reste à régler'), __('Demandes en attente')]];
        $months = [[__('Mois'), __('Devise'), __('Montant appelé'), __('Réglé')]];
        foreach ($d['rows'] as $r) {
            $c = $cur[$r['currency_id']] ?? null;
            if ($r['state'] !== 'ok') {
                $rows[] = [$r['name'], $c?->code ?? '—', __('Données momentanément indisponibles')];
                continue;
            }
            $rows[] = [$r['name'], $c?->code ?? '—', $r['contracts']['active'], $r['workers']['active'], $r['workers']['covered'], $r['workers']['suspended'],
                $r['workers']['not_covered'], $major($r['shares']['employer'], $c), $major($r['calls']['called'], $c), $major($r['calls']['paid'], $c),
                $major($r['calls']['rest'], $c), $r['requests']['pending']];
        }
        foreach ($t['by_currency'] as $cid => $b) {
            $c = $cur[$cid] ?? null;
            foreach ($b['monthly'] as $ym => $v) {
                $months[] = [$ym, $c?->code ?? '—', $major($v['called'], $c), $major($v['paid'], $c)];
            }
        }
        $sheets = [__('Synthèse') => $summary, __('Par mutuelle') => $rows, __('Par mois') => $months];
        $name = 'tableau-rh-' . \Illuminate\Support\Str::slug($org->short_name ?: $org->name) . '-' . $d['year'];

        if ($request->query('format') === 'csv' || ! SimpleXlsx::available()) {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($sheets as $sheet => $lines) {
                fputcsv($out, [$sheet], ';');
                foreach ($lines as $line) {
                    fputcsv($out, $line, ';');
                }
                fputcsv($out, [], ';');
            }
            rewind($out);

            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$name}.csv\""])->setPrivate();
        }

        return response(SimpleXlsx::build($sheets), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$name}.xlsx\""])->setPrivate();
    }
}
