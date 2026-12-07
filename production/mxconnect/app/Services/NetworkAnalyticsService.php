<?php

namespace App\Services;

use App\Models\Central\Mutual;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Services\Tenant\PilotageService;
use App\Services\Tenant\RetentionService;
use App\Support\TestEnvironment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Statistiques du réseau (écosystème, phase 5, lot A2 — 2026-12-28), pour le super-admin.
 *
 * Chaque mutuelle réelle et agréée (hors démonstrations, pages de membres et, par défaut, mutuelle de test)
 * est lue DANS sa propre base avec les MÊMES services que son pilotage (PilotageService, RetentionService).
 * Il en sort quatre taux comparables entre mutuelles, quelle que soit leur devise :
 *  - renouvellement (A1), recouvrement et sinistralité (pilotage), évolution des cotisants à date égale.
 * Seuil : une mutuelle de moins de THRESHOLD adhérents couverts n'entre pas dans la comparaison (taux
 * trop instables sur de petits effectifs) ; elle est seulement comptée.
 * Comparaison guidée : médiane et quartiles du réseau (quartiles à partir de MIN_QUARTILES mutuelles),
 * position de chaque mutuelle, « point d'attention » pour le quart le moins favorable.
 * Projection (année en cours seulement) = ESTIMATION expliquée, jamais présentée comme un chiffre réel :
 *  - encaissements de l'année = encaissé à date × (encaissé de l'an dernier ÷ encaissé de l'an dernier à
 *    la même date) ; impossible sans encaissement l'an dernier à la même date ;
 *  - renouvellement de fin d'année = taux à date + progression constatée l'an dernier entre la même date
 *    et le 31/12, borné à 0–100 %.
 * Montants PAR DEVISE, jamais additionnés entre devises ni convertis.
 */
class NetworkAnalyticsService
{
    public const THRESHOLD = 10;
    public const MIN_QUARTILES = 4;
    public const CACHE_SECONDS = 300;

    /** Indicateurs comparés : clé → [libellé, plus haut = mieux ?, unité]. */
    public const INDICATORS = [
        'renewal'  => ['Taux de renouvellement', true],
        'recovery' => ['Taux de recouvrement', true],
        'growth'   => ['Évolution des cotisants', true],
        'loss'     => ['Sinistralité', false],
    ];

    public function __construct(private PilotageService $pilotage, private RetentionService $retention) {}

    public static function years(): array
    {
        $y = (int) now()->year;

        return [$y, $y - 1, $y - 2];
    }

    public function build(int $year, bool $withTest = false): array
    {
        $year = in_array($year, self::years(), true) ? $year : (int) now()->year;

        return Cache::remember(self::key($year, $withTest, app()->getLocale()), self::CACHE_SECONDS,
            fn () => $this->compute($year, $withTest, now()->startOfDay()));
    }

    /** « Actualiser » : oublie les instantanés de l'année (toutes langues, avec ou sans mutuelle de test). */
    public function forget(int $year): void
    {
        foreach (array_keys(\App\Support\Locales::SUPPORTED) as $loc) {
            foreach ([false, true] as $t) {
                Cache::forget(self::key($year, $t, $loc));
            }
        }
    }

    private static function key(int $year, bool $withTest, string $locale): string
    {
        return 'net.analytics.' . $year . '.' . (int) $withTest . '.' . now()->toDateString() . '.' . $locale;
    }

    public function compute(int $year, bool $withTest, Carbon $today): array
    {
        $cut = Carbon::create($year, 12, 31)->min($today);
        $prevCut = $cut->copy()->subYearNoOverflow();
        $inProgress = $year === (int) $today->year && ! $cut->isSameDay(Carbon::create($year, 12, 31));
        $mutuals = Mutual::operational()->where('status', 'approved')->orderBy('name')->get()
            ->filter(fn (Mutual $m) => $withTest || ! TestEnvironment::of($m));

        $rows = [];
        foreach ($mutuals as $m) {
            $row = ['id' => $m->id, 'name' => $m->name, 'currency_id' => (int) $m->currency_id, 'test' => TestEnvironment::of($m), 'state' => 'ok'];
            try {
                $row += $m->run(fn () => $this->measure($year, $cut, $prevCut, $today, $inProgress));
                if ($row['covered'] < self::THRESHOLD) {
                    $row = ['id' => $m->id, 'name' => $m->name, 'currency_id' => (int) $m->currency_id, 'test' => $row['test'], 'state' => 'below', 'covered' => null];
                }
            } catch (\Throwable $e) {
                report($e);
                $row['state'] = 'error';
            }
            $rows[] = $row;
        }
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        $shown = array_values(array_filter($rows, fn ($r) => $r['state'] === 'ok'));
        $stats = [];
        foreach (self::INDICATORS as $k => [, $higherBetter]) {
            $values = array_values(array_filter(array_map(fn ($r) => $r[$k], $shown), fn ($v) => $v !== null));
            $stats[$k] = self::distribution($values);
        }
        foreach ($rows as &$r) {
            if ($r['state'] !== 'ok') {
                continue;
            }
            foreach (self::INDICATORS as $k => [, $higherBetter]) {
                $r['position'][$k] = self::position($r[$k], $stats[$k], $higherBetter);
            }
        }
        unset($r);

        return ['year' => $year, 'cut' => $cut, 'prevCut' => $prevCut, 'inProgress' => $inProgress, 'withTest' => $withTest,
            'computed_at' => now(), 'rows' => $rows, 'stats' => $stats, 'totals' => $this->totals($rows)];
    }

    /** Mesures d'UNE mutuelle, dans sa base (appelé dans $mutual->run()). */
    private function measure(int $year, Carbon $cut, Carbon $prevCut, Carbon $today, bool $inProgress): array
    {
        $p = $this->pilotage->build(Carbon::create($year, 1, 1)->startOfDay(), $cut->copy()->endOfDay(), []);
        $r = $this->retention->build($year, $today);
        $covered = (int) $p['members']['active'] + (int) $p['members']['suspended'];

        $collected = $this->collected(Carbon::create($year, 1, 1), $cut);
        $prevToDate = $this->collected(Carbon::create($year - 1, 1, 1), $prevCut);
        $prevFull = $this->collected(Carbon::create($year - 1, 1, 1), Carbon::create($year - 1, 12, 31));

        $projection = ['collected' => null, 'renewal' => null];
        if ($inProgress) {
            if ($prevToDate > 0 && $prevFull > 0) {
                $projection['collected'] = (int) round($collected * $prevFull / $prevToDate);
            }
            $prevFinal = $this->retention->build($year - 1, $today)['cur']['rate'];   // année précédente au 31/12
            if ($r['cur']['rate'] !== null && $r['prev']['rate'] !== null && $prevFinal !== null) {
                $projection['renewal'] = round(max(0, min(100, $r['cur']['rate'] + ($prevFinal - $r['prev']['rate']))), 1);
            }
        }
        $payers = (int) $r['cur']['payers'];
        $prevPayers = (int) $r['prev']['payers'];

        return [
            'covered' => $covered,
            'renewal' => $r['cur']['rate'], 'renewal_prev' => $r['prev']['rate'],
            'recovery' => $p['contributions']['rate'],
            'loss' => $p['prestations']['loss_ratio'],
            'growth' => $prevPayers > 0 ? round(($payers - $prevPayers) * 100 / $prevPayers, 1) : null,
            'payers' => $payers, 'payers_prev' => $prevPayers,
            'collected' => $collected, 'collected_prev' => $prevToDate, 'collected_prev_full' => $prevFull,
            'projection' => $projection,
        ];
    }

    /** Cotisations encaissées entre deux dates (paiements non annulés, hors droit d'adhésion) — définition du pilotage. */
    private function collected(Carbon $from, Carbon $to): int
    {
        $sched = Schema::connection('tenant')->hasColumn('contribution_schedules', 'kind')
            ? ContributionSchedule::where('kind', 'contribution')->select('id') : ContributionSchedule::select('id');

        return (int) ContributionPayment::whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->whereIn('schedule_id', $sched)->sum('amount_minor');
    }

    /** Médiane et quartiles (méthode des rangs, interpolation linéaire). */
    public static function distribution(array $values): array
    {
        sort($values);
        $n = count($values);
        $q = function (float $p) use ($values, $n) {
            if ($n === 0) {
                return null;
            }
            $pos = ($n - 1) * $p;
            $lo = (int) floor($pos);
            $hi = (int) ceil($pos);

            return round($values[$lo] + ($values[$hi] - $values[$lo]) * ($pos - $lo), 1);
        };

        return ['n' => $n, 'median' => $q(0.5), 'q1' => $n >= self::MIN_QUARTILES ? $q(0.25) : null,
            'q3' => $n >= self::MIN_QUARTILES ? $q(0.75) : null, 'min' => $values[0] ?? null, 'max' => $n ? $values[$n - 1] : null];
    }

    /** Position d'une valeur : best | above | below | watch (quart le moins favorable) | none. */
    public static function position(?float $v, array $s, bool $higherBetter): string
    {
        if ($v === null || $s['median'] === null) {
            return 'none';
        }
        if ($s['q1'] !== null) {
            if ($higherBetter ? $v <= $s['q1'] : $v >= $s['q3']) {
                return 'watch';
            }
            if ($higherBetter ? $v >= $s['q3'] : $v <= $s['q1']) {
                return 'best';
            }
        }
        $better = $higherBetter ? $v >= $s['median'] : $v <= $s['median'];

        return $better ? 'above' : 'below';
    }

    private function totals(array $rows): array
    {
        $t = ['mutuals' => count($rows), 'shown' => 0, 'below' => 0, 'errors' => 0, 'covered' => 0, 'payers' => 0, 'payers_prev' => 0, 'by_currency' => []];
        foreach ($rows as $r) {
            if ($r['state'] === 'below') { $t['below']++; continue; }
            if ($r['state'] === 'error') { $t['errors']++; continue; }
            $t['shown']++;
            $t['covered'] += $r['covered'];
            $t['payers'] += $r['payers'];
            $t['payers_prev'] += $r['payers_prev'];
            $c = $r['currency_id'];
            $b = $t['by_currency'][$c] ?? ['mutuals' => 0, 'collected' => 0, 'collected_prev' => 0, 'projected' => 0, 'projected_n' => 0];
            $b['mutuals']++;
            $b['collected'] += $r['collected'];
            $b['collected_prev'] += $r['collected_prev'];
            if ($r['projection']['collected'] !== null) {
                $b['projected'] += $r['projection']['collected'];
                $b['projected_n']++;
            }
            $t['by_currency'][$c] = $b;
        }

        return $t;
    }
}
