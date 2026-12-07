<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Currency;
use App\Services\NetworkAnalyticsService;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;

/**
 * Statistiques du réseau (écosystème, phase 5, lot A2 — 2026-12-28) : comparaison guidée entre mutuelles,
 * tendances à date égale et projection expliquée. Droits : matrice NetworkAccess (network.analytics.*).
 */
class AnalyticsController extends Controller
{
    public const POSITIONS = [
        'best'  => 'Parmi les meilleures',
        'above' => 'Au-dessus de la médiane',
        'below' => 'En dessous de la médiane',
        'watch' => 'Point d’attention',
        'none'  => 'Non calculable',
    ];

    public function __construct(private NetworkAnalyticsService $analytics) {}

    public function index(Request $request)
    {
        $this->authorize('network-route');
        [$year, $withTest] = $this->params($request);
        if ($request->boolean('refresh')) {
            $this->analytics->forget($year);
        }

        return view('network.analytics.index', [
            'r' => $this->analytics->build($year, $withTest), 'years' => NetworkAnalyticsService::years(),
            'currencies' => Currency::on('central')->get()->keyBy('id'), 'positions' => array_map('__', self::POSITIONS),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('network-route');
        [$year, $withTest] = $this->params($request);
        $r = $this->analytics->build($year, $withTest);
        $cur = Currency::on('central')->get()->keyBy('id');
        $pos = array_map('__', self::POSITIONS);
        $money = fn ($minor, $cid) => ($c = $cur[$cid] ?? null) ? round($minor / (10 ** $c->minor_unit), $c->minor_unit) : $minor;
        $v = fn ($x) => $x === null ? '' : $x;
        $rows = [[__('Mutuelle'), __('État'), __('Adhérents couverts'), __('Taux de renouvellement (%)'), __('Position'), __('Taux de recouvrement (%)'), __('Position'),
            __('Évolution des cotisants (%)'), __('Position'), __('Sinistralité (%)'), __('Position'), __('Devise'), __('Encaissé à date'), __('Encaissé l’an dernier à la même date'),
            __('Estimation des encaissements de l’année'), __('Estimation du renouvellement de fin d’année (%)')]];
        foreach ($r['rows'] as $x) {
            if ($x['state'] !== 'ok') {
                $rows[] = [$x['name'], $x['state'] === 'below' ? __('Moins de :n adhérents couverts', ['n' => NetworkAnalyticsService::THRESHOLD]) : __('Erreur de lecture')];
                continue;
            }
            $rows[] = [$x['name'], $x['test'] ? __('Mutuelle de test') : __('Comparée'), $x['covered'],
                $v($x['renewal']), $pos[$x['position']['renewal']], $v($x['recovery']), $pos[$x['position']['recovery']],
                $v($x['growth']), $pos[$x['position']['growth']], $v($x['loss']), $pos[$x['position']['loss']],
                $cur[$x['currency_id']]->code ?? '', $money($x['collected'], $x['currency_id']), $money($x['collected_prev'], $x['currency_id']),
                $x['projection']['collected'] === null ? '' : $money($x['projection']['collected'], $x['currency_id']), $v($x['projection']['renewal'])];
        }
        $stats = [[__('Indicateur'), __('Mutuelles'), __('Minimum'), __('1er quartile'), __('Médiane'), __('3e quartile'), __('Maximum')]];
        foreach (NetworkAnalyticsService::INDICATORS as $k => [$label]) {
            $s = $r['stats'][$k];
            $stats[] = [__($label) . ' (%)', $s['n'], $v($s['min']), $v($s['q1']), $v($s['median']), $v($s['q3']), $v($s['max'])];
        }
        $sheets = [__('Mutuelles') => $rows, __('Réseau') => $stats];
        $name = 'statistiques-reseau-' . $r['year'];
        if (! SimpleXlsx::available()) {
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

    private function params(Request $request): array
    {
        $y = (int) $request->get('annee', now()->year);

        return [in_array($y, NetworkAnalyticsService::years(), true) ? $y : (int) now()->year, $request->boolean('test')];
    }
}
