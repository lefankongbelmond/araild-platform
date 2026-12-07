<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\RetentionService;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;

/**
 * Renouvellement et fidélisation (écosystème, phase 5, lot A1 — 2026-12-27) : indicateurs du pilotage
 * fondés sur les paiements datés de cotisation, comparés à l'année précédente à date égale, définitions
 * écrites à l'écran, liste des cotisants non renouvelés. Même droit que le pilotage (règle « reports.* »).
 */
class RetentionController extends Controller
{
    /** Statut actuel de l'adhérent (affiché dans la liste des non-renouvelés). */
    public const STATUS_LABELS = ['active' => 'Actif', 'suspended' => 'Suspendu', 'left' => 'Sorti', 'revoked' => 'Radié'];
    private const LIST_LIMIT = 300;

    public function __construct(private RetentionService $retention) {}

    public function index(Request $request)
    {
        $year = $this->year($request);
        $r = $this->retention->build($year);

        return view('tenant.reports.retention', [
            'r' => $r, 'years' => RetentionService::years(), 'statuses' => array_map('__', self::STATUS_LABELS),
            'lapsed' => $this->retention->lapsedMembers($r['lapsed'], $r['lastPaid'], self::LIST_LIMIT), 'limit' => self::LIST_LIMIT,
            'print' => $request->boolean('imprimer'),
        ]);
    }

    public function export(Request $request)
    {
        $year = $this->year($request);
        $r = $this->retention->build($year);
        $st = array_map('__', self::STATUS_LABELS);
        $c = $r['cur']; $p = $r['prev'];
        $pct = fn ($v) => $v === null ? '' : $v;
        $sheets = [
            __('Synthèse') => [
                [__('Indicateur'), (string) $year, (string) ($year - 1)],
                [__('Date de calcul'), $r['cut']->format('d/m/Y'), $r['prevCut']->format('d/m/Y')],
                [__('Cotisants de l’année précédente (base)'), $c['base'], $p['base']],
                [__('Renouvelés'), $c['renewed'], $p['renewed']],
                [__('Taux de renouvellement (%)'), $pct($c['rate']), $pct($p['rate'])],
                [__('Non renouvelés'), $c['lapsed'], $p['lapsed']],
                [__('Cotisants de l’année'), $c['payers'], $p['payers']],
                [__('Nouveaux cotisants'), $c['new'], $p['new']],
                [__('Retours'), $c['returning'], $p['returning']],
                [__('Adhésions enregistrées'), $r['joined']['cur'], $r['joined']['prev']],
            ],
            __('Fidélité') => array_merge([[__('Années de cotisation'), __('Cotisants')]],
                array_map(fn ($k, $v) => [$k, $v], array_keys($r['loyalty']), $r['loyalty'])),
            __('Par formule') => array_merge([[__('Formule'), __('Base'), __('Renouvelés'), __('Taux (%)')]],
                array_map(fn ($f) => [$f['label'], $f['base'], $f['renewed'], $pct($f['rate'])], $r['by_formula'])),
            __('Par mois') => array_merge([[__('Mois'), (string) $year . ' (%)', (string) ($year - 1) . ' (%)']],
                array_map(fn ($m) => [$m['label'], $pct($m['cur']), $pct($m['prev'])], array_values($r['monthly']))),
            __('Non renouvelés') => array_merge([[__('Code adhérent'), __('Nom'), __('Téléphone'), __('Dernier paiement'), __('Statut actuel')]],
                $this->retention->lapsedMembers($r['lapsed'], $r['lastPaid'])->map(fn ($x) => [$x['member']->member_code,
                    trim($x['member']->last_name . ' ' . $x['member']->first_name), (string) $x['member']->phone,
                    $x['last_paid'] ? \Illuminate\Support\Carbon::parse($x['last_paid'])->format('d/m/Y') : '',
                    $st[$x['member']->status?->value ?? ''] ?? ''])->all()),
        ];
        $name = 'renouvellement-fidelisation-' . $year;
        if (! SimpleXlsx::available()) {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($sheets as $sheet => $rows) {
                fputcsv($out, [$sheet], ';');
                foreach ($rows as $row) { fputcsv($out, $row, ';'); }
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

    private function year(Request $request): int
    {
        $y = (int) $request->get('annee', now()->year);

        return in_array($y, RetentionService::years(), true) ? $y : (int) now()->year;
    }
}
