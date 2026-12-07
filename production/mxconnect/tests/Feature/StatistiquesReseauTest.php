<?php

/*
 * Écosystème, phase 5, lot A2 (2026-12-28) : statistiques du réseau (super-admin).
 * Distribution et positions (calcul pur), puis scénario réel calculé à la main.
 */

use App\Models\Central\NetworkUser;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Services\NetworkAnalyticsService;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function statsNet(string $role): NetworkUser
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate($role, 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole($role);

    return $u;
}

it('calcule médiane, quartiles et positions selon le sens de l’indicateur', function () {
    $s = NetworkAnalyticsService::distribution([50, 10, 40, 20, 30]);
    expect($s)->toMatchArray(['n' => 5, 'min' => 10, 'q1' => 20.0, 'median' => 30.0, 'q3' => 40.0, 'max' => 50]);
    expect(NetworkAnalyticsService::position(15, $s, true))->toBe('watch')
        ->and(NetworkAnalyticsService::position(45, $s, true))->toBe('best')
        ->and(NetworkAnalyticsService::position(35, $s, true))->toBe('above')
        ->and(NetworkAnalyticsService::position(25, $s, true))->toBe('below')
        ->and(NetworkAnalyticsService::position(45, $s, false))->toBe('watch')     // sinistralité élevée
        ->and(NetworkAnalyticsService::position(null, $s, true))->toBe('none');
    // Moins de 4 valeurs : pas de quartiles, donc jamais de « point d'attention ».
    $few = NetworkAnalyticsService::distribution([10, 90]);
    expect($few['q1'])->toBeNull()->and(NetworkAnalyticsService::position(10, $few, true))->toBe('below');
});

it('compare les mutuelles réelles, compte celles qu’il ne peut lire et projette en l’expliquant', function () {
    provisionTestMutual();
    $this->mutual->run(function () {
        $v = GuaranteeVersion::create(['guarantee_id' => Guarantee::create(['code' => 'FAM', 'name' => 'Famille', 'status' => 'active'])->id,
            'version_no' => 1, 'valid_from' => '2024-01-01', 'base_contribution_minor' => 1000, 'periodicity' => 'monthly', 'coverage_rate' => 70, 'copay_rate' => 30, 'observation_days' => 0]);
        for ($i = 1; $i <= 12; $i++) {
            $m = Member::create(['member_code' => 'STAT-' . $i, 'first_name' => 'A' . $i, 'last_name' => 'Stat', 'birth_date' => '1990-01-01', 'sex' => 'F', 'status' => 'active', 'joined_at' => '2024-06-01']);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 1000, 'effective_date' => '2024-06-01', 'status' => 'validated', 'captured_by' => 1]);
            $dates = $i <= 10 ? ['2025-03-01', '2025-10-01'] : [];
            if ($i <= 8) { $dates[] = '2026-03-01'; }
            if ($i > 10) { $dates[] = '2026-04-01'; }
            foreach ($dates as $d) {
                $sc = ContributionSchedule::create(['subscription_id' => $s->id, 'period' => substr($d, 0, 7), 'year' => (int) substr($d, 0, 4), 'due_minor' => 1000, 'due_date' => $d, 'status' => 'paid']);
                ContributionPayment::create(['schedule_id' => $sc->id, 'amount_minor' => 1000, 'paid_on' => $d, 'mode' => 'cash']);
            }
        }
    });
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->country = \App\Models\Central\Country::findOrFail($this->mutual->country_id);
    $unreadable = mutualPage();                       // agréée mais sans base : lecture impossible
    $test = mutualPage();
    $test->forceFill(['is_test' => true])->save();   // exclue par défaut

    $r = app(NetworkAnalyticsService::class)->compute(2026, false, Carbon::parse('2026-06-30'));
    $rows = collect($r['rows'])->keyBy('id');
    expect($rows->has($test->id))->toBeFalse()
        ->and($rows[$unreadable->id]['state'])->toBe('error');
    $x = $rows[$this->mutual->id];
    expect($x['state'])->toBe('ok')->and($x['covered'])->toBe(12)
        ->and($x['renewal'])->toBe(80.0)->and($x['growth'])->toBe(0.0)
        ->and($x['collected'])->toBe(10000)->and($x['collected_prev'])->toBe(10000)->and($x['collected_prev_full'])->toBe(20000)
        ->and($x['projection']['collected'])->toBe(20000)     // 10 000 × 20 000 ÷ 10 000
        ->and($x['projection']['renewal'])->toBeNull();       // aucun cotisant en 2024 : pas de base de comparaison
    expect($r['totals'])->toMatchArray(['shown' => 1, 'errors' => 1, 'below' => 0, 'covered' => 12])
        ->and($r['stats']['renewal']['median'])->toBe(80.0);

    $withTest = app(NetworkAnalyticsService::class)->compute(2026, true, Carbon::parse('2026-06-30'));
    expect(collect($withTest['rows'])->pluck('id'))->toContain($test->id);

    // Année terminée : pas d'estimation.
    $done = app(NetworkAnalyticsService::class)->compute(2025, false, Carbon::parse('2026-06-30'));
    expect($done['inProgress'])->toBeFalse()->and(collect($done['rows'])->keyBy('id')[$this->mutual->id]['projection'])->toBe(['collected' => null, 'renewal' => null]);
});

it('ouvre la page aux rôles d’analyse et la refuse au modérateur', function () {
    $this->actingAs(statsNet('moderator'), 'network')->withSession(['mfa_passed' => true])->get(route('network.analytics.index'))->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->actingAs(statsNet('analyst'), 'network')->withSession(['mfa_passed' => true])->get(route('network.analytics.index'))
        ->assertOk()->assertSee('Statistiques du réseau')->assertSee('Méthode');
    $res = $this->actingAs(statsNet('analyst'), 'network')->withSession(['mfa_passed' => true])->get(route('network.analytics.export'));
    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain(\App\Support\SimpleXlsx::available() ? 'spreadsheetml' : 'text/csv');
});
