<?php

namespace App\Services\Organization;

use App\Models\Central\Currency;
use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Tenant\CollectiveCall;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveRequest;
use App\Services\Tenant\CollectiveCallService;
use App\Services\Tenant\CollectiveContractService;
use Illuminate\Support\Facades\Cache;

/**
 * Tableau de bord RH de l'entreprise (écosystème, phase 4, lot E3 — 2026-12-22).
 *
 * Lu DANS chaque mutuelle partenaire (lien « employer_client » EN VIGUEUR), à partir des seules
 * données déjà montrées à l'entreprise : contrats, salariés et statut de couverture (sans motif),
 * parts de cotisation, appels groupés et versements, demandes. AUCUNE donnée de santé : ni soins, ni
 * prestations, ni consommation des salariés. Montants PAR DEVISE, jamais additionnés entre devises.
 * Une mutuelle illisible est signalée (state=error) sans bloquer les autres.
 */
class EmployerIndicatorsService
{
    public const CACHE_SECONDS = 120;

    public function __construct(private CollectiveContractService $contracts, private CollectiveCallService $calls) {}

    /** Années proposées : l'année en cours et les deux précédentes. */
    public static function years(): array
    {
        $y = (int) now()->year;

        return [$y, $y - 1, $y - 2];
    }

    public function build(Organization $org, int $year): array
    {
        $year = in_array($year, self::years(), true) ? $year : (int) now()->year;

        return Cache::remember('org.hr.' . $org->id . '.' . $year, self::CACHE_SECONDS, fn () => $this->compute($org, $year));
    }

    private function compute(Organization $org, int $year): array
    {
        $ids = OrganizationMutualLink::where('organization_id', $org->id)->where('kind', 'employer_client')->where('status', 'active')->pluck('mutual_id');
        $rows = [];
        // Modèle COMPLET : run() a besoin des réglages internes de la mutuelle.
        foreach (Mutual::whereIn('id', $ids)->orderBy('name')->get() as $mutual) {
            try {
                $rows[] = ['id' => $mutual->id, 'name' => $mutual->name, 'currency_id' => $mutual->currency_id, 'state' => 'ok'] + $mutual->run(fn () => $this->forMutual($org, $year));
            } catch (\Throwable $e) {
                report($e);
                $rows[] = ['id' => $mutual->id, 'name' => $mutual->name, 'currency_id' => $mutual->currency_id, 'state' => 'error'];
            }
        }
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        return ['year' => $year, 'rows' => $rows, 'totals' => $this->totals($rows), 'computed_at' => now()->format('d/m/Y H:i')];
    }

    /** Chiffres d'UNE mutuelle (exécuté dans son contexte). */
    private function forMutual(Organization $org, int $year): array
    {
        $r = ['contracts' => ['active' => 0, 'suspended' => 0, 'ended' => 0],
            'workers' => ['active' => 0, 'covered' => 0, 'suspended' => 0, 'not_covered' => 0, 'joined' => 0, 'left' => 0],
            'shares' => ['contribution' => 0, 'employer' => 0, 'worker' => 0],
            'calls' => ['count' => 0, 'called' => 0, 'paid' => 0, 'rest' => 0, 'overdue' => 0, 'overdue_rest' => 0],
            'requests' => ['pending' => 0, 'applied' => 0, 'rejected' => 0],
            'monthly' => []];
        for ($m = 1; $m <= 12; $m++) {
            $r['monthly'][sprintf('%04d-%02d', $year, $m)] = ['called' => 0, 'paid' => 0];
        }
        if (! CollectiveContractService::ready()) {
            return $r;
        }
        $contracts = CollectiveContract::where('organization_id', $org->id)->get();
        foreach ($contracts as $c) {
            $r['contracts'][$c->status] = ($r['contracts'][$c->status] ?? 0) + 1;
            if ($c->status !== 'ended') {
                $split = $this->contracts->split($c);
                foreach ($split['workers'] as $w) {
                    $r['workers']['active']++;
                    $r['workers'][$this->contracts->coverageStatus($w, $c)]++;
                }
                foreach (['contribution', 'employer', 'worker'] as $k) {
                    $r['shares'][$k] += $split['totals'][$k];
                }
            }
            $r['workers']['joined'] += $c->workers()->whereYear('joined_on', $year)->count();
            $r['workers']['left'] += $c->workers()->where('status', 'left')->whereYear('left_on', $year)->count();
        }
        $cids = $contracts->pluck('id');
        if (\Illuminate\Support\Facades\Schema::hasTable('collective_requests')) {
            $r['requests']['pending'] = CollectiveRequest::whereIn('collective_contract_id', $cids)->where('status', 'pending')->count();
            foreach (['applied', 'rejected'] as $s) {
                $r['requests'][$s] = CollectiveRequest::whereIn('collective_contract_id', $cids)->where('status', $s)->whereYear('decided_at', $year)->count();
            }
        }
        if (CollectiveCallService::ready()) {
            // Appels de l'année : période qui commence dans l'année ; les appels annulés ne comptent pas.
            $calls = CollectiveCall::whereIn('collective_contract_id', $cids)->where('status', 'issued')->whereYear('period_from', $year)->get();
            foreach ($calls as $call) {
                $st = $this->calls->state($call);
                $r['calls']['count']++;
                $r['calls']['called'] += $st['called'];
                $r['calls']['paid'] += $st['paid'];
                $r['calls']['rest'] += $st['rest'];
                if ($st['rest'] > 0 && $call->pay_by && $call->pay_by->lt(today())) {
                    $r['calls']['overdue']++;
                    $r['calls']['overdue_rest'] += $st['rest'];
                }
                foreach ($st['lines'] as $l) {
                    $ym = $l->due_date->format('Y-m');
                    if (isset($r['monthly'][$ym])) {
                        $r['monthly'][$ym]['called'] += $l->called_minor;
                        $r['monthly'][$ym]['paid'] += $l->paid_minor;
                    }
                }
            }
        }

        return $r;
    }

    private function totals(array $rows): array
    {
        $t = ['mutuals' => count($rows), 'errors' => 0, 'contracts' => ['active' => 0, 'suspended' => 0, 'ended' => 0],
            'workers' => ['active' => 0, 'covered' => 0, 'suspended' => 0, 'not_covered' => 0, 'joined' => 0, 'left' => 0],
            'requests' => ['pending' => 0, 'applied' => 0, 'rejected' => 0], 'calls_overdue' => 0, 'by_currency' => []];
        foreach ($rows as $r) {
            if ($r['state'] !== 'ok') {
                $t['errors']++;
                continue;
            }
            foreach (['contracts', 'workers', 'requests'] as $g) {
                foreach ($r[$g] as $k => $v) {
                    $t[$g][$k] = ($t[$g][$k] ?? 0) + $v;
                }
            }
            $t['calls_overdue'] += $r['calls']['overdue'];
            $b = &$t['by_currency'][$r['currency_id']];
            $b ??= ['mutuals' => 0, 'shares' => ['contribution' => 0, 'employer' => 0, 'worker' => 0],
                'calls' => ['count' => 0, 'called' => 0, 'paid' => 0, 'rest' => 0, 'overdue' => 0, 'overdue_rest' => 0], 'monthly' => []];
            $b['mutuals']++;
            foreach ($r['shares'] as $k => $v) {
                $b['shares'][$k] += $v;
            }
            foreach ($r['calls'] as $k => $v) {
                $b['calls'][$k] += $v;
            }
            foreach ($r['monthly'] as $ym => $v) {
                $b['monthly'][$ym] ??= ['called' => 0, 'paid' => 0];
                $b['monthly'][$ym]['called'] += $v['called'];
                $b['monthly'][$ym]['paid'] += $v['paid'];
            }
            unset($b);
        }

        return $t;
    }

    /** Taux en % (une décimale) ou null si le dénominateur est nul. */
    public static function rate(int $num, int $den): ?float
    {
        return $den > 0 ? round($num * 100 / $den, 1) : null;
    }

    public static function currencies(array $data): \Illuminate\Support\Collection
    {
        return Currency::on('central')->whereIn('id', collect($data['rows'])->pluck('currency_id')->filter()->unique())->get()->keyBy('id');
    }
}
