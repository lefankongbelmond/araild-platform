<?php

/*
 * Écosystème, phase 4, lot E2a (2026-12-20) : espace RH de l'entreprise. Contrats lus dans la mutuelle
 * partenaire, statut de couverture sans motif, demandes d'ajout et de retrait appliquées par la
 * mutuelle. VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveContractMember;
use App\Models\Tenant\CollectiveRequest;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Services\Tenant\CollectiveContractService;

function rhPerson(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['first_name' => 'Rh', 'last_name' => 'Org', 'email' => $email, 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a->fresh();
}

function asRh(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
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
    $this->emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie du Littoral', 'status' => 'active']);
    $this->link = OrganizationMutualLink::create(['organization_id' => $this->emp->id, 'mutual_id' => $this->mutual->id, 'kind' => 'employer_client', 'status' => 'active', 'decided_at' => now()]);
    $empId = $this->emp->id;
    $this->ids = $this->mutual->run(function () use ($empId) {
        $g = Guarantee::create(['code' => 'ENT', 'name' => 'Formule Entreprise', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $subs = [];
        foreach ([1, 2, 3] as $i) {
            $m = Member::create(['member_code' => 'SAL-' . $i, 'first_name' => 'Prenom' . $i, 'last_name' => 'Salarie', 'birth_date' => '1990-01-01', 'sex' => 'F',
                'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
            $subs[$i] = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
                'effective_date' => now()->subMonths(6)->toDateString(), 'status' => 'validated', 'captured_by' => 1]);
        }
        // SAL-3 : échéance impayée depuis 60 jours → couverture suspendue (aucun délai de grâce réglé).
        ContributionSchedule::create(['subscription_id' => $subs[3]->id, 'period' => 'P1', 'year' => now()->year, 'due_minor' => 5000,
            'due_date' => now()->subDays(60)->toDateString(), 'status' => 'to_pay']);
        $svc = app(CollectiveContractService::class);
        $c = $svc->create(['organization_id' => $empId, 'guarantee_id' => $g->id, 'employer_share_percent' => 70, 'starts_on' => now()->subMonth()->toDateString()], 1, 'Admin');
        $svc->attach($c, 'SAL-1', 'M001', null, 1);
        $svc->attach($c, 'SAL-3', 'M003', null, 1);

        return ['c' => $c->id];
    });
    tenancy()->end();
    $this->hr = rhPerson($this->emp, 'rh@brasserie.test', 'hr');
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('montre à l’entreprise ses contrats, ses salariés et leur couverture sans motif ni code adhérent', function () {
    $base = $this->c . '/espace-organisation/contrats';
    asRh($this->hr)->get($base)->assertOk()->assertSee($this->mutual->name)->assertSee('part patronale 70 %');
    $page = asRh($this->hr)->get($base . '/' . $this->mutual->id . '/' . $this->ids['c']);
    $page->assertOk()->assertSee('M001')->assertSee('Salarie Prenom1')->assertSee('Couvert')->assertSee('Couverture suspendue')
        ->assertDontSee('SAL-1')->assertDontSee('SAL-3');

    // Viewer : lecture seule ; fédération : pas d'accès ; autre entreprise : introuvable ; partenariat terminé : introuvable.
    $viewer = rhPerson($this->emp, 'lecture@brasserie.test', 'viewer');
    asRh($viewer)->get($base . '/' . $this->mutual->id . '/' . $this->ids['c'])->assertOk()->assertDontSee('Demander l’ajout d’un salarié');
    asRh($viewer)->post($base . '/' . $this->mutual->id . '/' . $this->ids['c'] . '/demandes', ['kind' => 'add'])->assertForbidden();
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération', 'status' => 'active']);
    asRh(rhPerson($fed, 'fed@fed.test', 'admin'))->get($base)->assertForbidden();
    $other = Organization::create(['type' => 'employer', 'name' => 'Cimenterie', 'status' => 'active']);
    asRh(rhPerson($other, 'rh@ciment.test', 'admin'))->get($base . '/' . $this->mutual->id . '/' . $this->ids['c'])->assertNotFound();
    $this->link->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
    asRh($this->hr)->get($base . '/' . $this->mutual->id . '/' . $this->ids['c'])->assertNotFound();
});

it('transmet les demandes d’ajout et de retrait, appliquées ou refusées par la mutuelle', function () {
    $url = $this->c . '/espace-organisation/contrats/' . $this->mutual->id . '/' . $this->ids['c'] . '/demandes';
    $add = ['kind' => 'add', 'employee_number' => 'M002', 'last_name' => 'Salarie', 'first_name' => 'Prenom2', 'birth_date' => '1990-01-01', 'sex' => 'F'];
    asRh($this->hr)->post($url, $add)->assertSessionHas('success');
    asRh($this->hr)->post($url, $add)->assertSessionHas('error');                                    // déjà en attente
    asRh($this->hr)->post($url, ['employee_number' => 'M001'] + $add)->assertSessionHas('error');   // matricule actif
    $w1 = $this->mutual->run(fn () => CollectiveContractMember::where('employee_number', 'M001')->value('id'));
    asRh($this->hr)->post($url, ['kind' => 'remove', 'worker_id' => $w1, 'note' => 'Fin de contrat de travail', 'effective_on' => now()->toDateString()])->assertSessionHas('success');

    [$rAdd, $rRem] = $this->mutual->run(fn () => [CollectiveRequest::where('kind', 'add')->firstOrFail(), CollectiveRequest::where('kind', 'remove')->firstOrFail()]);
    tenancy()->end();
    $h = $this->host;
    asAdmin()->get($h . '/contrats-collectifs/' . $this->ids['c'])->assertOk()->assertSee('Demandes de l’entreprise')->assertSee('Prenom2');
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $rAdd->id . '/decision', ['decision' => 'apply'])->assertSessionHas('error');   // code requis
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $rAdd->id . '/decision', ['decision' => 'apply', 'member_code' => 'SAL-2'])->assertSessionHas('success');
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $rRem->id . '/decision', ['decision' => 'apply'])->assertSessionHas('success');
    $this->mutual->run(function () {
        expect(CollectiveContractMember::where('employee_number', 'M002')->where('status', 'active')->exists())->toBeTrue()
            ->and(CollectiveContractMember::where('employee_number', 'M001')->value('status'))->toBe('left')
            ->and(CollectiveRequest::where('status', 'applied')->count())->toBe(2);
    });
    tenancy()->end();

    // Refus motivé, puis retrait d'une demande par l'entreprise.
    $add3 = ['kind' => 'add', 'employee_number' => 'M009', 'last_name' => 'Nouveau', 'first_name' => 'Salarie', 'birth_date' => '1992-05-01', 'sex' => 'M'];
    asRh($this->hr)->post($url, $add3)->assertSessionHas('success');
    $r3 = $this->mutual->run(fn () => CollectiveRequest::where('status', 'pending')->firstOrFail());
    tenancy()->end();
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $r3->id . '/decision', ['decision' => 'reject', 'note' => 'x'])->assertSessionHas('error');
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $r3->id . '/decision', ['decision' => 'reject', 'note' => 'Pièces manquantes'])->assertSessionHas('success');
    asAdmin()->post($h . '/contrats-collectifs/demandes/' . $r3->id . '/decision', ['decision' => 'reject', 'note' => 'Deuxième décision'])->assertSessionHas('error');   // une seule décision
    asRh($this->hr)->get($this->c . '/espace-organisation/contrats/' . $this->mutual->id . '/' . $this->ids['c'])->assertSee('Pièces manquantes');
    asRh($this->hr)->post($url, ['employee_number' => 'M010'] + $add3)->assertSessionHas('success');
    $r4 = $this->mutual->run(fn () => CollectiveRequest::where('status', 'pending')->firstOrFail());
    tenancy()->end();
    asRh($this->hr)->post($url . '/' . $r4->id . '/retrait')->assertSessionHas('success');
    expect($this->mutual->run(fn () => CollectiveRequest::find($r4->id)->status))->toBe('withdrawn');
});
