<?php

/*
 * Écosystème, phase 4, lot F2 (2026-12-17) : indicateurs agrégés d'une fédération.
 * Chiffres calculés DANS la mutuelle (PilotageService), affiliation en vigueur seulement, seuil de
 * confidentialité de 10 adhérents, aucune donnée individuelle. VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\ActType;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\Subscription;
use App\Services\Organization\FederationIndicatorsService;

function fedPerson(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['first_name' => 'Ana', 'last_name' => 'Lyste', 'email' => $email, 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a->fresh();
}

beforeEach(function () {
    provisionTestMutual();
    $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'FAM', 'name' => 'Famille', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $act = ActType::create(['code' => 'CONS', 'label' => 'Consultation', 'category' => 'Consultations']);
        $due = now()->startOfYear()->toDateString();
        for ($i = 1; $i <= 12; $i++) {
            $m = Member::create(['member_code' => sprintf('FED-%02d', $i), 'first_name' => 'Adherentsecret' . $i, 'last_name' => 'Test', 'birth_date' => '1990-01-01',
                'sex' => 'F', 'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
                'effective_date' => now()->subYear()->toDateString(), 'status' => 'validated', 'captured_by' => 1]);
            $sc = ContributionSchedule::create(['subscription_id' => $s->id, 'period' => 'P1', 'year' => now()->year, 'due_minor' => 5000, 'due_date' => $due, 'status' => 'paid']);
            ContributionPayment::create(['schedule_id' => $sc->id, 'amount_minor' => 5000, 'paid_on' => $due, 'mode' => 'cash']);
            if ($i === 1) {
                $claim = CareClaim::create(['member_id' => $m->id, 'opened_on' => $due, 'status' => 'open']);
                Prestation::create(['care_claim_id' => $claim->id, 'act_type_id' => $act->id, 'guarantee_version_id' => $v->id, 'care_date' => $due,
                    'provider_id' => 11, 'total_minor' => 30000, 'mutual_part_minor' => 24000, 'beneficiary_part_minor' => 6000, 'status' => 'validated']);
            }
        }
    });
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->fed = Organization::create(['type' => 'federation', 'name' => 'Fédération du Centre', 'status' => 'active']);
    $this->link = OrganizationMutualLink::create(['organization_id' => $this->fed->id, 'mutual_id' => $this->mutual->id, 'status' => 'active', 'decided_at' => now()]);
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('agrège les chiffres réels des mutuelles affiliées, sans aucune donnée individuelle', function () {
    $d = app(FederationIndicatorsService::class)->build($this->fed, (int) now()->year);
    expect($d['totals'])->toMatchArray(['mutuals' => 1, 'shown' => 1, 'masked' => 0, 'errors' => 0])
        ->and($d['totals']['members']['covered'])->toBe(12)
        ->and($d['totals']['prestations_count']['validated'])->toBe(1);
    $b = $d['totals']['by_currency'][(int) $this->mutual->currency_id];
    expect($b)->toMatchArray(['expected' => 60000, 'paid_on_expected' => 60000, 'collected' => 60000, 'covered' => 24000, 'billed' => 30000]);
    expect(FederationIndicatorsService::rate($b['covered'], $b['collected']))->toBe(40.0);

    $an = fedPerson($this->fed, 'analyste@fed.test', 'analyst');
    $page = test()->actingAs($an, 'org')->withSession(['org_mfa_passed' => true])->get($this->c . '/espace-organisation/indicateurs');
    $page->assertOk()->assertSee($this->mutual->name)->assertSee('40,0 %')->assertDontSee('Adherentsecret')->assertDontSee('FED-01');

    $x = test()->actingAs($an, 'org')->withSession(['org_mfa_passed' => true])->get($this->c . '/espace-organisation/indicateurs/export');
    $x->assertOk();
    expect($x->headers->get('Content-Disposition'))->toContain('indicateurs-reseau-');
    $csv = test()->actingAs($an, 'org')->withSession(['org_mfa_passed' => true])->get($this->c . '/espace-organisation/indicateurs/export?format=csv');
    expect($csv->getContent())->toContain($this->mutual->name)->not->toContain('Adherentsecret');
});

it('masque une mutuelle sous le seuil de confidentialité et ignore les affiliations qui ne sont pas en vigueur', function () {
    $svc = app(FederationIndicatorsService::class);
    $this->mutual->run(fn () => Member::whereIn('member_code', ['FED-10', 'FED-11', 'FED-12'])->update(['status' => 'left']));
    tenancy()->end();
    $svc->forget($this->fed);
    $d = $svc->build($this->fed, (int) now()->year);
    expect($d['rows'][0]['state'])->toBe('masked')->and($d['rows'][0]['members'])->toBeNull()
        ->and($d['totals'])->toMatchArray(['masked' => 1, 'shown' => 0])->and($d['totals']['by_currency'])->toBe([]);

    $an = fedPerson($this->fed, 'analyste@fed.test', 'admin');
    test()->actingAs($an, 'org')->withSession(['org_mfa_passed' => true])->get($this->c . '/espace-organisation/indicateurs')
        ->assertOk()->assertSee('chiffres masqués')->assertDontSee('60 000');

    // Affiliation terminée : la mutuelle disparaît des indicateurs.
    $this->link->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
    $svc->forget($this->fed);
    expect($svc->build($this->fed, (int) now()->year)['totals']['mutuals'])->toBe(0);

    // Une entreprise n'a pas d'indicateurs de réseau.
    $emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie', 'status' => 'active']);
    $rh = fedPerson($emp, 'rh@brasserie.test', 'admin');
    test()->actingAs($rh, 'org')->withSession(['org_mfa_passed' => true])->get($this->c . '/espace-organisation/indicateurs')->assertForbidden();
});
