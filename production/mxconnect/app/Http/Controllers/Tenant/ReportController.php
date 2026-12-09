<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Services\Tenant\ActivityReportService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Rapports d'activité (2026-11-03) : une période (mois, trimestre, année, ou dates libres),
 * des chiffres réels, une version imprimable (rapport au conseil d'administration, à l'AG
 * ou aux autorités) et un export CSV pour le tableur.
 */
class ReportController extends Controller
{
    use MutualContext;

    public function __construct(private ActivityReportService $reports) {}

    public function index(Request $request)
    {
        return view('tenant.reports.index', $this->data($request) + ['print' => $request->boolean('imprimer')]);
    }

    public function export(Request $request)
    {
        $d = $this->data($request);
        $r = $d['report']; $c = $d['currency'];
        $m = fn (int $minor) => number_format($minor / (10 ** $c->minor_unit), $c->minor_unit, ',', '');
        $rows = [
            [__('Rapport d’activité'), tenant('name')], [__('Période'), __(':from au :to', ['from' => $r['from']->format('d/m/Y'), 'to' => $r['to']->format('d/m/Y')])], [__('Devise'), $c->code], [],
            [__('Adhérents actifs'), $r['members']['active']], [__('Nouveaux adhérents'), $r['members']['new']], [__('Personnes à charge actives'), $r['members']['dependents']],
            [__('Adhérents suspendus'), $r['members']['suspended']], [__('Souscriptions validées'), $r['subscriptions']['validated']], [__('Souscriptions en attente'), $r['subscriptions']['pending']], [],
            [__('Cotisations appelées'), $m($r['contributions']['called'])], [__('dont encaissées'), $m($r['contributions']['collected_on_called'])],
            [__('Taux de recouvrement (%)'), $r['contributions']['rate'] ?? '—'], [__('Encaissements de la période'), $m($r['contributions']['collected'])],
            [__('Arriérés (échéances en retard)'), $m($r['contributions']['overdue'])], [__('Droits d’adhésion encaissés'), $m($r['contributions']['fees'] ?? 0)], [],
            [__('Prestations validées'), $r['prestations']['validated']], [__('Montant total des soins'), $m($r['prestations']['total'])],
            [__('Part de la mutuelle'), $m($r['prestations']['mutual'])], [__('Part des adhérents'), $m($r['prestations']['beneficiary'])],
            [__('Prestations en attente'), $r['prestations']['pending']], [__('Prestations rejetées'), $r['prestations']['rejected']],
            [__('Ratio prestations / cotisations encaissées (%)'), $r['prestations']['claims_ratio'] ?? '—'], [],
            [__('Factures prestataires payées'), $m($r['invoices']['paid'])], [__('Factures prestataires à payer'), $m($r['invoices']['payable'])],
            [__('Trésorerie : entrées'), $m($r['treasury']['in'])], [__('Trésorerie : sorties'), $m($r['treasury']['out'])], [],
            [__('Par prestataire'), __('Prestations'), __('Part mutuelle')],
        ];
        foreach ($r['by_provider'] as $p) { $rows[] = [$p['label'], $p['count'], $m($p['mutual'])]; }
        $rows[] = []; $rows[] = [__('Mois'), __('Nouveaux adhérents'), __('Cotisations encaissées'), __('Prestations validées'), __('Part mutuelle'), __('Entrées de trésorerie'), __('Sorties de trésorerie')];
        foreach ($r['monthly'] as $mo) { $rows[] = [$mo['label'], $mo['new'], $m($mo['collected']), $mo['prestations'], $m($mo['mutual']), $m($mo['in']), $m($mo['out'])]; }
        if ($d['health']) {
            $rows[] = []; $rows[] = [__('Par acte'), __('Prestations'), __('Part mutuelle')];
            foreach ($r['by_act'] as $a) { $rows[] = [$a['label'], $a['count'], $m($a['mutual'])]; }
        }
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $row) { fputcsv($out, $row, ';'); }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rapport-activite-' . $r['from']->format('Ymd') . '-' . $r['to']->format('Ymd') . '.csv"',
        ])->setPrivate();
    }

    private function data(Request $request): array
    {
        $periods = ActivityReportService::periods();
        $key = $request->get('periode', 'mois');
        if ($key === 'libre') {
            $this->validateOr(route('reports.index'), $request, ['du' => ['required', 'date'], 'au' => ['required', 'date', 'after_or_equal:du']],
                ['au.after_or_equal' => __('La fin doit suivre le début.')]);
            [$from, $to] = [Carbon::parse($request->get('du'))->startOfDay(), Carbon::parse($request->get('au'))->endOfDay()];
        } else {
            $key = array_key_exists($key, $periods) ? $key : 'mois';
            [, $from, $to] = $periods[$key];
        }

        return [
            'report'   => $this->reports->build($from, $to),
            'periods'  => $periods,
            'periode'  => $key,
            'currency' => $this->currency(),
            'health'   => TenantAccess::can('capacite.donnees-sante'),
        ];
    }
}
