<?php

/*
 * Écosystème, phase 5, lot A1 (2026-12-27) : renouvellement et fidélisation dans le pilotage.
 * Scénario calculé à la main ; VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Services\Tenant\RetentionService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    provisionTestMutual();
    staffUser('auditeur@equipe.test', ['auditor']);
    staffUser('agent@equipe.test', ['enrollment_agent']);
    $this->mutual->run(function () {
        $v = fn ($code, $name) => GuaranteeVersion::create(['guarantee_id' => Guarantee::create(['code' => $code, 'name' => $name, 'status' => 'active'])->id,
            'version_no' => 1, 'valid_from' => '2023-01-01', 'base_contribution_minor' => 1000, 'periodicity' => 'monthly', 'coverage_rate' => 70, 'copay_rate' => 30, 'observation_days' => 0]);
        $fam = $v('FAM', 'Famille');
        $ess = $v('ESS', 'Essentielle');
        $pay = function (string $code, $version, array $dates, string $status = 'active') {
            $m = Member::create(['member_code' => $code, 'first_name' => $code, 'last_name' => 'Fidèle', 'birth_date' => '1990-01-01', 'sex' => 'F', 'status' => $status, 'joined_at' => '2023-01-01']);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $version->id, 'contribution_minor' => 1000, 'effective_date' => '2023-01-01', 'status' => 'validated', 'captured_by' => 1]);
            foreach ($dates as $d) {
                $sc = ContributionSchedule::create(['subscription_id' => $s->id, 'period' => substr($d, 0, 7), 'year' => (int) substr($d, 0, 4), 'due_minor' => 1000, 'due_date' => $d, 'status' => 'paid']);
                ContributionPayment::create(['schedule_id' => $sc->id, 'amount_minor' => 1000, 'paid_on' => $d, 'mode' => 'cash']);
            }

            return $s;
        };
        $pay('MUT-A', $fam, ['2025-03-05', '2026-02-10']);                  // renouvelé (nouveau en 2025)
        $pay('MUT-B', $fam, ['2025-05-10'], 'suspended');                    // non renouvelé
        $pay('MUT-C', $fam, ['2024-04-01', '2026-04-01']);                   // retour
        $pay('MUT-D', $fam, ['2026-03-01']);                                 // nouveau
        $pay('MUT-E', $fam, ['2024-06-01', '2025-06-10', '2026-05-02']);     // renouvelé, 3 années
        $f = $pay('MUT-F', $ess, ['2025-02-01']);                            // non renouvelé malgré :
        $sc = ContributionSchedule::create(['subscription_id' => $f->id, 'period' => '2026-03', 'year' => 2026, 'due_minor' => 1000, 'due_date' => '2026-03-01', 'status' => 'to_pay']);
        ContributionPayment::create(['schedule_id' => $sc->id, 'amount_minor' => 1000, 'paid_on' => '2026-03-01', 'mode' => 'cash'])->delete();   // paiement annulé
        $fee = ContributionSchedule::create(['subscription_id' => $f->id, 'period' => 'ADH', 'year' => 2026, 'due_minor' => 500, 'due_date' => '2026-03-01', 'status' => 'paid', 'kind' => 'membership_fee']);
        ContributionPayment::create(['schedule_id' => $fee->id, 'amount_minor' => 500, 'paid_on' => '2026-03-01', 'mode' => 'cash']);   // droit d'adhésion
    });
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('calcule renouvellement, nouveaux, retours, fidélité et formule à date égale', function () {
    $r = $this->mutual->run(fn () => app(RetentionService::class)->build(2026, Carbon::parse('2026-06-30')));

    expect($r['cut']->toDateString())->toBe('2026-06-30')->and($r['prevCut']->toDateString())->toBe('2025-06-30')
        ->and($r['cur'])->toMatchArray(['base' => 4, 'renewed' => 2, 'lapsed' => 2, 'rate' => 50.0, 'payers' => 4, 'new' => 1, 'returning' => 1])
        ->and($r['prev'])->toMatchArray(['base' => 2, 'renewed' => 1, 'rate' => 50.0, 'new' => 3])
        ->and($r['loyalty'])->toBe(['1' => 1, '2' => 2, '3' => 1, '4+' => 0]);
    $byF = collect($r['by_formula'])->keyBy('label');
    expect($byF['Famille'])->toMatchArray(['base' => 3, 'renewed' => 2, 'rate' => 66.7])
        ->and($byF['Essentielle'])->toMatchArray(['base' => 1, 'renewed' => 0, 'rate' => 0.0])
        ->and($r['monthly'][2]['cur'])->toBe(25.0)->and($r['monthly'][7]['cur'])->toBeNull();
    $lapsed = $this->mutual->run(fn () => Member::whereIn('id', $r['lapsed'])->orderBy('member_code')->pluck('member_code')->all());
    expect($lapsed)->toBe(['MUT-B', 'MUT-F']);
    $last = $this->mutual->run(fn () => collect($r['lastPaid'])->mapWithKeys(fn ($d, $id) => [Member::find($id)->member_code => $d])->all());
    expect($last['MUT-F'])->toBe('2025-02-01');   // ni le paiement annulé, ni le droit d'adhésion

    // Année terminée : calcul au 31/12.
    $r25 = $this->mutual->run(fn () => app(RetentionService::class)->build(2025, Carbon::parse('2026-06-30')));
    expect($r25['complete'])->toBeTrue()->and($r25['cur'])->toMatchArray(['base' => 2, 'renewed' => 1, 'payers' => 4]);
});

it('ouvre la page et l’export aux rôles du pilotage seulement', function () {
    $h = $this->host . '/pilotage/fidelisation';
    as_('agent@equipe.test')->get($h)->assertForbidden();
    as_('auditeur@equipe.test')->get($h . '?annee=2025')->assertOk()
        ->assertSee('Renouvellement et fidélisation')->assertSee('Définitions')->assertSee('MUT-C')->assertDontSee('MUT-E');   // 2025 : seul C (payé en 2024) n'a pas renouvelé
    $res = asAdmin()->get($this->host . '/pilotage/fidelisation/export.xlsx?annee=2026');
    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain(\App\Support\SimpleXlsx::available() ? 'spreadsheetml' : 'text/csv');
    asAdmin()->get($this->host . '/pilotage')->assertOk()->assertSee('/pilotage/fidelisation', false);
});
