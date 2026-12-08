<?php

/*
 * Phase 7, lot I2 (2027-01-06) : mesure de charge sur une mutuelle VOLUMINEUSE (10 000 adhérents, 2 ans de
 * cotisations mensuelles). Lancé seulement sur demande, de préférence en tables préfixées (comme sur LWS) :
 *   MX_LOAD_TEST=1 MX_TEST_STORAGE=prefix vendor/bin/pest tests/Feature/ChargeVolumineuseTest.php
 * Les temps mesurés sont écrits dans storage/app/mesure-charge.json. Les données sont dans la base de TEST,
 * jamais dans la base du site, et sont supprimées à la fin du test.
 */

use App\Services\Tenant\PilotageService;
use App\Services\Tenant\RetentionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

it('reste utilisable avec 10 000 adhérents et 2 ans de cotisations', function () {
    if (getenv('MX_LOAD_TEST') !== '1') {
        $this->markTestSkipped('Mesure de charge : lancer avec MX_LOAD_TEST=1.');
    }
    $N = (int) (getenv('MX_LOAD_MEMBERS') ?: 10000);
    provisionTestMutual();
    $t0 = microtime(true);
    $counts = $this->mutual->run(function () use ($N) {
        $db = DB::connection('tenant');
        $now = now()->toDateTimeString();
        $gid = $db->table('guarantees')->insertGetId(['code' => 'CHG', 'name' => 'Formule charge', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $vid = $db->table('guarantee_versions')->insertGetId(['guarantee_id' => $gid, 'version_no' => 1, 'valid_from' => '2025-01-01', 'base_contribution_minor' => 2500,
            'periodicity' => 'monthly', 'coverage_rate' => 70, 'copay_rate' => 30, 'observation_days' => 0, 'created_at' => $now, 'updated_at' => $now]);
        $m0 = (int) $db->table('members')->max('id');
        $s0 = (int) $db->table('subscriptions')->max('id');
        $c0 = (int) $db->table('contribution_schedules')->max('id');
        foreach (array_chunk(range(1, $N), 1000) as $chunk) {
            $db->table('members')->insert(array_map(fn ($i) => ['member_code' => sprintf('CHG-%05d', $i), 'first_name' => 'Adhérent' . $i, 'last_name' => 'Charge',
                'birth_date' => '1985-01-01', 'sex' => $i % 2 ? 'F' : 'M', 'status' => $i % 20 === 0 ? 'suspended' : 'active', 'joined_at' => '2025-01-01',
                'created_at' => $now, 'updated_at' => $now], $chunk));
            $db->table('subscriptions')->insert(array_map(fn ($i) => ['member_id' => $m0 + $i, 'guarantee_version_id' => $vid, 'contribution_minor' => 2500,
                'effective_date' => '2025-01-01', 'status' => 'validated', 'captured_by' => 1, 'created_at' => $now, 'updated_at' => $now], $chunk));
        }
        // 24 échéances mensuelles par adhérent (2025-2026) ; environ 85 % réglées.
        $months = [];
        for ($k = 0; $k < 24; $k++) {
            $months[] = Carbon::create(2025, 1, 5)->addMonths($k)->toDateString();
        }
        $sched = [];
        $pay = [];
        $sid = $c0;
        $flush = function () use ($db, &$sched, &$pay) {
            if ($sched) { $db->table('contribution_schedules')->insert($sched); $sched = []; }
            if ($pay) { $db->table('contribution_payments')->insert($pay); $pay = []; }
        };
        for ($i = 1; $i <= $N; $i++) {
            foreach ($months as $k => $d) {
                $sid++;
                $paid = (($i * 7 + $k * 3) % 100) < 85 && $d <= now()->toDateString();
                $sched[] = ['subscription_id' => $s0 + $i, 'period' => substr($d, 0, 7), 'year' => (int) substr($d, 0, 4), 'due_minor' => 2500,
                    'due_date' => $d, 'status' => $paid ? 'paid' : 'to_pay', 'created_at' => $now, 'updated_at' => $now];
                if ($paid) {
                    $pay[] = ['schedule_id' => $sid, 'amount_minor' => 2500, 'paid_on' => $d, 'mode' => 'cash', 'created_at' => $now, 'updated_at' => $now];
                }
            }
            if (count($sched) >= 4000) {
                $flush();
            }
        }
        $flush();

        return ['members' => $db->table('members')->count(), 'schedules' => $db->table('contribution_schedules')->count(), 'payments' => $db->table('contribution_payments')->count()];
    });
    $load = round(microtime(true) - $t0, 1);
    expect($counts['members'])->toBeGreaterThanOrEqual($N);

    $time = function (callable $fn) {
        $t = microtime(true);
        $fn();

        return (int) round((microtime(true) - $t) * 1000);
    };
    $r = ['volume' => $counts, 'chargement_s' => $load, 'stockage' => getenv('MX_TEST_STORAGE') === 'prefix' ? 'tables préfixées' : 'base dédiée'];
    $r['service_pilotage_annee_ms'] = $time(fn () => $this->mutual->run(fn () => app(PilotageService::class)->build(Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'), [])));
    $r['service_fidelisation_ms'] = $time(fn () => $this->mutual->run(fn () => app(RetentionService::class)->build(2026)));
    tenancy()->end();
    foreach (['adherents' => '/adherents', 'adherents_recherche' => '/adherents?q=CHG-0999', 'cotisations' => '/cotisations', 'pilotage' => '/pilotage',
        'fidelisation' => '/pilotage/fidelisation', 'renouvellements' => '/renouvellements'] as $k => $path) {
        $status = 0;
        $r['page_' . $k . '_ms'] = $time(function () use ($path, &$status) { $status = asAdmin()->get($this->host . $path)->status(); });
        $r['page_' . $k . '_statut'] = $status;
        expect($status)->toBeLessThan(400, $path);
    }
    $r['memoire_max_mo'] = round(memory_get_peak_usage(true) / 1048576);
    fwrite(STDERR, json_encode($r, JSON_UNESCAPED_UNICODE) . "\n");
    // base_path : dans le contexte d'une mutuelle, storage_path() est suffixé « tenant<id> ».
    file_put_contents(base_path('storage/app/mesure-charge.json'), json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    // Aucune donnée volumineuse laissée dans la base de test.
    $this->mutual->run(function () {
        $db = DB::connection('tenant');
        $ids = $db->table('members')->where('member_code', 'like', 'CHG-%')->pluck('id');
        foreach ($ids->chunk(1000) as $c) {
            $sub = $db->table('subscriptions')->whereIn('member_id', $c)->pluck('id');
            $sched = $db->table('contribution_schedules')->whereIn('subscription_id', $sub)->pluck('id');
            foreach ($sched->chunk(5000) as $s) {
                $db->table('contribution_payments')->whereIn('schedule_id', $s)->delete();
            }
            $db->table('contribution_schedules')->whereIn('subscription_id', $sub)->delete();
            $db->table('subscriptions')->whereIn('id', $sub)->delete();
            $db->table('members')->whereIn('id', $c)->delete();
        }
        $g = $db->table('guarantees')->where('code', 'CHG')->value('id');
        $db->table('guarantee_versions')->where('guarantee_id', $g)->delete();
        $db->table('guarantees')->where('id', $g)->delete();
    });
})->group('charge');
