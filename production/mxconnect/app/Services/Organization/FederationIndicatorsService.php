<?php

namespace App\Services\Organization;

use App\Models\Central\Currency;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Services\Tenant\PilotageService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Indicateurs agrégés d'une fédération (écosystème, phase 4, lot F2 — 2026-12-17).
 *
 * Pour chaque mutuelle dont l'affiliation est EN VIGUEUR (acceptée par la mutuelle), les chiffres sont
 * calculés DANS la mutuelle avec PilotageService (mêmes définitions que son propre tableau de pilotage),
 * puis seuls des TOTAUX sortent : adhérents, bénéficiaires, cotisations, prestations, sinistralité.
 * Jamais de nom d'adhérent, d'acte, de prestataire ni de donnée de santé.
 *
 * Seuil de confidentialité : une mutuelle de moins de THRESHOLD adhérents couverts est affichée sans
 * aucun chiffre et n'entre pas dans les totaux (sinon ses chiffres se déduiraient par soustraction).
 * Montants PAR DEVISE, jamais additionnés entre devises ni convertis.
 */
class FederationIndicatorsService
{
    public const THRESHOLD = 10;
    public const CACHE_SECONDS = 300;

    public function __construct(private PilotageService $pilotage) {}

    /** Années proposées : l'année en cours et les deux précédentes. */
    public static function years(): array
    {
        $y = (int) now()->year;

        return [$y, $y - 1, $y - 2];
    }

    public function build(Organization $org, int $year): array
    {
        $year = in_array($year, self::years(), true) ? $year : (int) now()->year;

        return Cache::remember('org.fed.' . $org->id . '.' . $year, self::CACHE_SECONDS, fn () => $this->compute($org, $year));
    }

    public function forget(Organization $org): void
    {
        foreach (self::years() as $y) {
            Cache::forget('org.fed.' . $org->id . '.' . $y);
        }
    }

    private function compute(Organization $org, int $year): array
    {
        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = $year === (int) now()->year ? now()->startOfDay() : Carbon::create($year, 12, 31)->startOfDay();
        $links = OrganizationMutualLink::with('mutual')->where('organization_id', $org->id)
            ->where('kind', 'federation_member')->where('status', 'active')->get();

        $rows = [];
        foreach ($links as $link) {
            $m = $link->mutual;
            if (! $m) {
                continue;
            }
            $row = ['id' => $m->id, 'name' => $m->name, 'currency_id' => $m->currency_id, 'suspended' => $m->status === 'suspended',
                'state' => 'ok', 'members' => null, 'contributions' => null, 'prestations' => null, 'monthly' => []];
            try {
                $d = $m->run(fn () => $this->pilotage->build($from->copy(), $to->copy(), []));
                $covered = (int) $d['members']['active'] + (int) $d['members']['suspended'];
                if ($covered < self::THRESHOLD) {
                    $row['state'] = 'masked';
                } else {
                    $row['members'] = [
                        'covered' => $covered, 'active' => (int) $d['members']['active'], 'suspended' => (int) $d['members']['suspended'],
                        'pending' => (int) $d['members']['pending'], 'beneficiaries' => (int) $d['members']['beneficiaries'],
                    ];
                    $row['contributions'] = [
                        'expected' => (int) $d['contributions']['expected'], 'paid_on_expected' => (int) $d['contributions']['paid_on_expected'],
                        'collected' => (int) $d['contributions']['collected'], 'overdue' => (int) $d['contributions']['overdue'],
                    ];
                    $row['prestations'] = [
                        'validated' => (int) $d['prestations']['validated'], 'pending' => (int) $d['prestations']['pending'],
                        'billed' => (int) $d['prestations']['billed'], 'covered' => (int) $d['prestations']['covered'], 'copay' => (int) $d['prestations']['copay'],
                    ];
                    foreach ($d['monthly'] as $ym => $v) {
                        $row['monthly'][$ym] = ['collected' => (int) $v['collected'], 'mutual' => (int) $v['mutual']];
                    }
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
        usort($rows, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return ['year' => $year, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'computed_at' => now()->toIso8601String(), 'rows' => $rows, 'totals' => $this->totals($rows)];
    }

    /** Totaux sur les mutuelles affichées : effectifs additionnés, montants PAR DEVISE. */
    private function totals(array $rows): array
    {
        $t = ['mutuals' => count($rows), 'shown' => 0, 'masked' => 0, 'errors' => 0,
            'members' => ['covered' => 0, 'active' => 0, 'suspended' => 0, 'pending' => 0, 'beneficiaries' => 0],
            'prestations_count' => ['validated' => 0, 'pending' => 0], 'by_currency' => []];
        foreach ($rows as $r) {
            if ($r['state'] === 'masked') { $t['masked']++; continue; }
            if ($r['state'] === 'error') { $t['errors']++; continue; }
            $t['shown']++;
            foreach ($t['members'] as $k => $_) { $t['members'][$k] += $r['members'][$k]; }
            $t['prestations_count']['validated'] += $r['prestations']['validated'];
            $t['prestations_count']['pending'] += $r['prestations']['pending'];
            $c = (int) $r['currency_id'];
            $b = $t['by_currency'][$c] ?? ['mutuals' => 0, 'expected' => 0, 'paid_on_expected' => 0, 'collected' => 0, 'overdue' => 0,
                'billed' => 0, 'covered' => 0, 'copay' => 0, 'monthly' => []];
            $b['mutuals']++;
            foreach (['expected', 'paid_on_expected', 'collected', 'overdue'] as $k) { $b[$k] += $r['contributions'][$k]; }
            foreach (['billed', 'covered', 'copay'] as $k) { $b[$k] += $r['prestations'][$k]; }
            foreach ($r['monthly'] as $ym => $v) {
                $b['monthly'][$ym]['collected'] = ($b['monthly'][$ym]['collected'] ?? 0) + $v['collected'];
                $b['monthly'][$ym]['mutual'] = ($b['monthly'][$ym]['mutual'] ?? 0) + $v['mutual'];
            }
            ksort($b['monthly']);
            $t['by_currency'][$c] = $b;
        }

        return $t;
    }

    /** Taux en % (une décimale) ou null si le dénominateur est nul. */
    public static function rate(int $num, int $den): ?float
    {
        return $den > 0 ? round($num * 100 / $den, 1) : null;
    }

    /** Devises (modèles) des montants affichés. */
    public static function currencies(array $data): \Illuminate\Support\Collection
    {
        $ids = collect($data['rows'])->pluck('currency_id')->filter()->unique();

        return Currency::on('central')->whereIn('id', $ids)->get()->keyBy('id');
    }
}
