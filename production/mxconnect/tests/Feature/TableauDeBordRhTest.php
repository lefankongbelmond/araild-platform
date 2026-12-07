<?php

/*
 * Écosystème, phase 4, lot E3 (2026-12-22) : tableau de bord RH de l'entreprise. Chiffres réels lus
 * dans la mutuelle partenaire (couverture, demandes, appels et versements), sans donnée de santé ni
 * code adhérent. VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\CollectiveCall;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Services\Organization\EmployerIndicatorsService;
use App\Services\Tenant\CollectiveCallService;
use App\Services\Tenant\CollectiveContractService;
use Illuminate\Support\Facades\Cache;

function rhAccount(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['first_name' => 'Rh', 'last_name' => 'Tableau', 'email' => $email, 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a->fresh();
}

function asOrgRh(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    return test()->actingAs($a, 'org')->withSession(['org_mfa_passed' => true]);
}

beforeEach(function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->emp = Organization::create(['type' => 'employer', 'name' => 'Huilerie du Moungo', 'status' => 'active']);
    OrganizationMutualLink::create(['organization_id' => $this->emp->id, 'mutual_id' => $this->mutual->id, 'kind' => 'employer_client', 'status' => 'active', 'decided_at' => now()]);
    $empId = $this->emp->id;
    $this->mutual->run(function () use ($empId) {
        $g = Guarantee::create(['code' => 'ENT', 'name' => 'Formule Entreprise', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        foreach ([1, 2, 3] as $i) {
            $m = Member::create(['member_code' => 'HM-' . $i, 'first_name' => 'Agent' . $i, 'last_name' => 'Moungo', 'birth_date' => '1985-01-01', 'sex' => 'F',
                'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
                'effective_date' => now()->subMonths(6)->toDateString(), 'status' => 'validated', 'captured_by' => 1]);
            ContributionSchedule::create(['subscription_id' => $s->id, 'period' => 'P0', 'year' => now()->year, 'due_minor' => 5000,
                'due_date' => now()->startOfMonth()->addDays(4)->toDateString(), 'status' => 'to_pay']);
            if ($i === 2) {   // HM-2 : échéance impayée depuis 60 jours → couverture suspendue
                ContributionSchedule::create(['subscription_id' => $s->id, 'period' => 'PX', 'year' => now()->year, 'due_minor' => 5000,
                    'due_date' => now()->subDays(60)->toDateString(), 'status' => 'to_pay']);
            }
        }
        $svc = app(CollectiveContractService::class);
        $c = $svc->create(['organization_id' => $empId, 'guarantee_id' => $g->id, 'employer_share_percent' => 60, 'starts_on' => now()->subMonth()->toDateString()], 1, 'Admin');
        foreach ([1, 2, 3] as $i) {
            $svc->attach($c, 'HM-' . $i, 'M0' . $i, null, 1);
        }
        Member::where('member_code', 'HM-3')->update(['status' => 'left']);   // HM-3 : radié → non couvert
        $svc->request($c, 'add', ['employee_number' => 'M09', 'last_name' => 'Nouvelle', 'first_name' => 'Recrue', 'birth_date' => '1995-02-02', 'sex' => 'F'], 'RH', 1);
        // Appel du mois : 3 × 5 000, puis versement de 5 000 ; date limite dépassée (posée en base).
        $calls = app(CollectiveCallService::class);
        $call = $calls->issue($c, now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString(), 'full', now()->addDays(5)->toDateString(), null, 1, 'Admin');
        $calls->recordPayment($call, 5000, now()->toDateString(), 'bank', 'VIR-77', 1, 'Trésorier');
        CollectiveCall::whereKey($call->id)->update(['pay_by' => now()->subDay()->toDateString()]);
    });
    tenancy()->end();
    Cache::flush();
    $this->hr = rhAccount($this->emp, 'rh@moungo.test', 'viewer');
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('calcule les indicateurs RH réels de l’entreprise, par devise et par mois', function () {
    $d = app(EmployerIndicatorsService::class)->build($this->emp, (int) now()->year);
    $t = $d['totals'];
    expect($t['mutuals'])->toBe(1)->and($t['errors'])->toBe(0)
        ->and($t['contracts']['active'])->toBe(1)
        ->and($t['workers'])->toMatchArray(['active' => 3, 'covered' => 1, 'suspended' => 1, 'not_covered' => 1, 'joined' => 3, 'left' => 0])
        ->and($t['requests']['pending'])->toBe(1)
        ->and($t['calls_overdue'])->toBe(1);
    $b = $t['by_currency'][$this->mutual->currency_id];
    // HM-2 a deux échéances non réglées : l'appel du mois ne prend que celle du mois → 3 lignes.
    expect($b['shares'])->toMatchArray(['contribution' => 15000, 'employer' => 9000, 'worker' => 6000])
        ->and($b['calls'])->toMatchArray(['count' => 1, 'called' => 15000, 'paid' => 5000, 'rest' => 10000, 'overdue' => 1, 'overdue_rest' => 10000])
        ->and($b['monthly'][now()->format('Y-m')])->toBe(['called' => 15000, 'paid' => 5000])
        ->and(array_sum(array_column($b['monthly'], 'called')))->toBe(15000);
    // Année précédente : rien d'appelé, salariés toujours décrits à ce jour.
    Cache::flush();
    $prev = app(EmployerIndicatorsService::class)->build($this->emp, (int) now()->year - 1)['totals'];
    expect($prev['by_currency'][$this->mutual->currency_id]['calls']['count'])->toBe(0)->and($prev['workers']['joined'])->toBe(0);
});

it('montre le tableau de bord RH à l’entreprise seulement, sans code adhérent, et l’exporte', function () {
    $hr = $this->c . '/espace-organisation/tableau-rh';
    asOrgRh($this->hr)->get($hr)->assertOk()->assertSee('Tableau de bord RH')->assertSee($this->mutual->name)
        ->assertSee('Couverture suspendue')->assertDontSee('HM-1')->assertDontSee('HM-2');
    asOrgRh($this->hr)->get($this->c . '/espace-organisation')->assertOk()->assertSee('Appels en retard')->assertSee('Voir le tableau de bord RH');
    $x = asOrgRh($this->hr)->get($hr . '/export');
    $x->assertOk();
    expect($x->headers->get('Content-Type'))->toContain('spreadsheetml');
    $csv = asOrgRh($this->hr)->get($hr . '/export?format=csv');
    $csv->assertOk();
    expect($csv->getContent())->toContain('Salariés rattachés')->toContain($this->mutual->name)->not->toContain('HM-1');
    // Année hors liste → année en cours.
    asOrgRh($this->hr)->get($hr . '?annee=1990')->assertOk();

    // Une fédération n'y a pas accès ; un partenariat terminé retire la mutuelle du tableau.
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération du Littoral', 'status' => 'active']);
    asOrgRh(rhAccount($fed, 'fed@littoral.test', 'admin'))->get($hr)->assertForbidden();
    OrganizationMutualLink::where('organization_id', $this->emp->id)->update(['status' => 'ended']);
    Cache::flush();
    asOrgRh($this->hr)->get($hr)->assertOk()->assertSee('Aucune mutuelle partenaire pour l’instant')->assertDontSee($this->mutual->name);
});
