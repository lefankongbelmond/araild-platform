<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Guarantee;
use App\Models\Tenant\Member;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renouvellement et fidélisation (écosystème, phase 5, lot A1 — 2026-12-27), dans la base de la mutuelle.
 *
 * Une souscription est continue : aucune date de fin d'adhésion n'existe. Les indicateurs reposent donc
 * sur le seul fait daté et vérifiable : le PAIEMENT d'une cotisation (contribution_payments.paid_on, hors
 * paiements annulés, hors droit d'adhésion). Définitions (affichées à l'écran) :
 *  - cotisant d'une année = adhérent ayant réglé au moins une cotisation datée de cette année ;
 *  - renouvelé = cotisant de l'année précédente qui a de nouveau réglé une cotisation cette année,
 *    jusqu'à la date de calcul ; taux de renouvellement = renouvelés ÷ cotisants de l'année précédente ;
 *  - non renouvelé = cotisant de l'année précédente sans aucun paiement cette année (à date) ;
 *  - nouveau cotisant = premier paiement de toute son histoire dans l'année ;
 *  - retour = cotisant de l'année, absent l'année précédente, mais ayant payé auparavant ;
 *  - fidélité = nombre d'années civiles distinctes avec au moins un paiement, jusqu'à l'année étudiée.
 * Comparaison « à date égale » : l'année précédente est mesurée au même jour (ex. 27/12/2025 pour
 * le 27/12/2026), sinon une année en cours paraîtrait toujours moins bonne qu'une année terminée.
 * Aucune donnée de santé. Montants : aucun (effectifs seulement).
 */
class RetentionService
{
    private array $firstCache = [];

    /** Années proposées : l'année en cours et les 4 précédentes. */
    public static function years(): array
    {
        $y = (int) now()->year;

        return range($y, $y - 4);
    }

    public function build(int $year, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $cut = Carbon::create($year, 12, 31)->min($today);                  // date de calcul de l'année étudiée
        $prevCut = $cut->copy()->subYearNoOverflow();                        // même jour, année précédente

        $rows = $this->payments(Carbon::create($year - 2, 1, 1), $cut);      // (membre, date, formule) sur 3 ans
        $firstYear = $this->firstYears($cut);                                  // premier paiement de chaque adhérent
        $yearsCount = $this->distinctYears($cut);                              // nombre d'années payées

        $cur = $this->measure($rows, $year, $cut, $firstYear);
        $prev = $this->measure($rows, $year - 1, $prevCut, $firstYear);

        // Fidélité des cotisants de l'année (années distinctes payées jusqu'à l'année étudiée).
        $loyalty = ['1' => 0, '2' => 0, '3' => 0, '4+' => 0];
        foreach ($cur['payers'] as $m => $_) {
            $n = $yearsCount[$m] ?? 1;
            $loyalty[$n >= 4 ? '4+' : (string) $n]++;
        }

        // Par formule : formule sous laquelle le cotisant a payé en dernier l'année précédente.
        $lastFormula = [];
        foreach ($rows as $r) {
            if ((int) substr($r->paid_on, 0, 4) === $year - 1) {
                $lastFormula[$r->member_id] = $r->guarantee_id;   // lignes triées par date
            }
        }
        $names = Guarantee::pluck('name', 'id');
        $byFormula = [];
        foreach ($cur['base'] as $m => $_) {
            $g = $lastFormula[$m] ?? 0;
            $byFormula[$g] ??= ['label' => $g ? ($names[$g] ?? '#' . $g) : __('Sans formule'), 'base' => 0, 'renewed' => 0];
            $byFormula[$g]['base']++;
            if (isset($cur['payers'][$m])) {
                $byFormula[$g]['renewed']++;
            }
        }
        foreach ($byFormula as &$f) {
            $f['rate'] = self::rate($f['renewed'], $f['base']);
        }
        unset($f);
        uasort($byFormula, fn ($a, $b) => $b['base'] <=> $a['base']);

        // Renouvellement cumulé, mois par mois (année étudiée et précédente, sur leurs bases respectives).
        $firstCur = $this->firstInYear($rows, $year);
        $firstPrev = $this->firstInYear($rows, $year - 1);
        $renewedBy = function (array $first, array $base, string $until) {
            $n = 0;
            foreach ($base as $m => $_) {
                if (isset($first[$m]) && $first[$m] <= $until) {
                    $n++;
                }
            }

            return $n;
        };
        $monthly = [];
        for ($mo = 1; $mo <= 12; $mo++) {
            $start = Carbon::create($year, $mo, 1);
            $monthly[$mo] = [
                'label' => $start->translatedFormat('M'),
                'cur'   => $start->gt($cut) ? null : self::rate($renewedBy($firstCur, $cur['base'], $start->copy()->endOfMonth()->min($cut)->toDateString()), count($cur['base'])),
                'prev'  => self::rate($renewedBy($firstPrev, $prev['base'], Carbon::create($year - 1, $mo, 1)->endOfMonth()->toDateString()), count($prev['base'])),
            ];
        }

        // Adhésions enregistrées (date d'adhésion), à date égale.
        $joined = fn (Carbon $from, Carbon $to) => Member::whereBetween('joined_at', [$from->toDateString(), $to->toDateString()])->count();

        return [
            'year' => $year, 'cut' => $cut, 'prevCut' => $prevCut, 'complete' => $cut->isSameDay(Carbon::create($year, 12, 31)),
            'cur' => self::summary($cur), 'prev' => self::summary($prev),
            'joined' => ['cur' => $joined(Carbon::create($year, 1, 1), $cut), 'prev' => $joined(Carbon::create($year - 1, 1, 1), $prevCut)],
            'loyalty' => $loyalty, 'by_formula' => array_values($byFormula), 'monthly' => $monthly,
            'lapsed' => array_keys(array_diff_key($cur['base'], $cur['payers'])),
            'lastPaid' => $this->lastPaid(array_keys(array_diff_key($cur['base'], $cur['payers']))),
        ];
    }

    /** Adhérents non renouvelés (pour la liste et l'export), avec leur dernier paiement et leur formule. */
    public function lapsedMembers(array $ids, array $lastPaid, int $limit = 0)
    {
        $q = Member::whereIn('id', $ids)->orderBy('last_name')->orderBy('first_name');
        if ($limit) {
            $q->limit($limit);
        }

        return $q->get(['id', 'member_code', 'first_name', 'last_name', 'phone', 'status'])
            ->map(fn ($m) => ['member' => $m, 'last_paid' => $lastPaid[$m->id] ?? null]);
    }

    public static function rate(int $n, int $base): ?float
    {
        return $base > 0 ? round(100 * $n / $base, 1) : null;
    }

    // --- calculs ---

    private function measure($rows, int $year, Carbon $cut, array $firstYear): array
    {
        $base = $this->payersUntil($rows, $year - 1, Carbon::create($year - 1, 12, 31));
        $payers = $this->payersUntil($rows, $year, $cut);
        $new = $returning = 0;
        foreach ($payers as $m => $_) {
            if (($firstYear[$m] ?? $year) >= $year) {
                $new++;
            } elseif (! isset($base[$m])) {
                $returning++;
            }
        }

        return compact('base', 'payers', 'new', 'returning');
    }

    private static function summary(array $x): array
    {
        $renewed = count(array_intersect_key($x['base'], $x['payers']));

        return ['base' => count($x['base']), 'payers' => count($x['payers']), 'renewed' => $renewed,
            'lapsed' => count($x['base']) - $renewed, 'rate' => self::rate($renewed, count($x['base'])),
            'new' => $x['new'], 'returning' => $x['returning']];
    }

    /** Adhérents ayant payé au moins une fois dans l'année, jusqu'à la date donnée (clés = id). */
    private function payersUntil($rows, int $year, Carbon $until): array
    {
        $to = $until->toDateString();

        return array_map(fn () => true, array_filter($this->firstInYear($rows, $year), fn ($d) => $d <= $to));
    }

    /** Premier paiement de chaque adhérent dans l'année (lignes triées par date). */
    private function firstInYear($rows, int $year): array
    {
        $key = spl_object_id($rows) . ':' . $year;
        if (isset($this->firstCache[$key])) {
            return $this->firstCache[$key];
        }
        $from = $year . '-01-01';
        $to = $year . '-12-31';
        $out = [];
        foreach ($rows as $r) {
            if ($r->paid_on >= $from && $r->paid_on <= $to && ! isset($out[$r->member_id])) {
                $out[$r->member_id] = $r->paid_on;
            }
        }

        return $this->firstCache[$key] = $out;
    }

    /** Paiements de cotisation non annulés : requête de base (tables jointes par le constructeur, préfixes gérés). */
    private function base()
    {
        $q = DB::connection('tenant')->table('contribution_payments')
            ->join('contribution_schedules', 'contribution_schedules.id', '=', 'contribution_payments.schedule_id')
            ->join('subscriptions', 'subscriptions.id', '=', 'contribution_schedules.subscription_id')
            ->whereNotNull('subscriptions.member_id');
        if (self::hasColumn('contribution_payments', 'deleted_at')) {
            $q->whereNull('contribution_payments.deleted_at');
        }
        if (self::hasColumn('contribution_schedules', 'kind')) {
            $q->where(fn ($k) => $k->whereNull('contribution_schedules.kind')->orWhere('contribution_schedules.kind', 'contribution'));
        }

        return $q;
    }

    private function payments(Carbon $from, Carbon $to)
    {
        return $this->base()
            ->join('guarantee_versions', 'guarantee_versions.id', '=', 'subscriptions.guarantee_version_id')
            ->whereBetween('contribution_payments.paid_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('contribution_payments.paid_on')
            ->get(['subscriptions.member_id', 'contribution_payments.paid_on', 'guarantee_versions.guarantee_id'])
            ->each(fn ($r) => $r->paid_on = substr((string) $r->paid_on, 0, 10));
    }

    private function firstYears(Carbon $cut): array
    {
        return $this->base()->where('contribution_payments.paid_on', '<=', $cut->toDateString())
            ->groupBy('subscriptions.member_id')
            ->selectRaw($this->wrap('subscriptions.member_id') . ' as member_id, MIN(' . $this->wrap('contribution_payments.paid_on') . ') as first_paid')
            ->pluck('first_paid', 'member_id')->map(fn ($d) => (int) substr((string) $d, 0, 4))->all();
    }

    private function distinctYears(Carbon $cut): array
    {
        return $this->base()->where('contribution_payments.paid_on', '<=', $cut->toDateString())
            ->groupBy('subscriptions.member_id')
            ->selectRaw($this->wrap('subscriptions.member_id') . ' as member_id, COUNT(DISTINCT YEAR(' . $this->wrap('contribution_payments.paid_on') . ')) as n')
            ->pluck('n', 'member_id')->map(fn ($n) => (int) $n)->all();
    }

    private function lastPaid(array $ids): array
    {
        if (! $ids) {
            return [];
        }

        return $this->base()->whereIn('subscriptions.member_id', $ids)->groupBy('subscriptions.member_id')
            ->selectRaw($this->wrap('subscriptions.member_id') . ' as member_id, MAX(' . $this->wrap('contribution_payments.paid_on') . ') as last_paid')
            ->pluck('last_paid', 'member_id')->map(fn ($d) => substr((string) $d, 0, 10))->all();
    }

    /** Nom qualifié protégé (préfixe de table compris, mode « tables préfixées »). */
    private function wrap(string $col): string
    {
        return DB::connection('tenant')->getQueryGrammar()->wrap($col);
    }

    private static function hasColumn(string $t, string $c): bool
    {
        static $cache = [];
        $db = DB::connection('tenant');
        // Clé = base + préfixe : chaque mutuelle a son propre schéma (tables préfixées, Lot 9).
        $k = $db->getDatabaseName() . '|' . $db->getTablePrefix() . '|' . $t . '.' . $c;

        return $cache[$k] ??= Schema::connection('tenant')->hasColumn($t, $c);
    }
}
