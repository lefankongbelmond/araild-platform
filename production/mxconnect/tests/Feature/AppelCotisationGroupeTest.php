<?php

/*
 * Écosystème, phase 4, lot E2b (2026-12-21) : appel de cotisation groupé à l'employeur, versements
 * de l'employeur enregistrés par la mutuelle (répartis en encaissements ordinaires), lecture par
 * l'entreprise. VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\CollectionCancellation;
use App\Models\Tenant\CollectiveCall;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\TreasuryMovement;
use App\Services\Tenant\CollectiveContractService;
use App\Services\Tenant\ContributionCollectionService;

beforeEach(function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->emp = Organization::create(['type' => 'employer', 'name' => 'Cimenterie du Wouri', 'status' => 'active']);
    OrganizationMutualLink::create(['organization_id' => $this->emp->id, 'mutual_id' => $this->mutual->id, 'kind' => 'employer_client', 'status' => 'active', 'decided_at' => now()]);
    $empId = $this->emp->id;
    $this->ids = $this->mutual->run(function () use ($empId) {
        $g = Guarantee::create(['code' => 'ENT', 'name' => 'Formule Entreprise', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $sched = [];
        foreach ([1, 2, 3] as $i) {
            $m = Member::create(['member_code' => 'CW-' . $i, 'first_name' => 'Agent' . $i, 'last_name' => 'Wouri', 'birth_date' => '1988-01-01', 'sex' => 'M',
                'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
                'effective_date' => now()->subMonths(6)->toDateString(), 'status' => 'validated', 'captured_by' => 1]);
            // Deux échéances dans la période (mois courant et suivant), une hors période.
            foreach ([0, 1, 4] as $k => $months) {
                $sched[$i][$k] = ContributionSchedule::create(['subscription_id' => $s->id, 'period' => 'P' . $months, 'year' => now()->year, 'due_minor' => 5000,
                    'due_date' => now()->startOfMonth()->addMonths($months)->addDays(4)->toDateString(), 'status' => 'to_pay'])->id;
            }
        }
        $svc = app(CollectiveContractService::class);
        $c = $svc->create(['organization_id' => $empId, 'guarantee_id' => $g->id, 'employer_share_percent' => 60, 'starts_on' => now()->subMonth()->toDateString()], 1, 'Admin');
        $svc->attach($c, 'CW-1', 'W1', null, 1);
        $svc->attach($c, 'CW-2', 'W2', null, 1);
        // CW-3 n'est pas salarié du contrat ; l'échéance du mois de CW-1 est déjà réglée en partie au guichet.
        app(ContributionCollectionService::class)->collect(Member::where('member_code', 'CW-1')->first(), 1000, now()->toDateString(), 'cash', null, 1, [$sched[1][0]]);

        return ['c' => $c->id, 'sched' => $sched];
    });
    tenancy()->end();
    staffUser('tresorier@equipe.test', ['treasurer_accountant']);
    staffUser('controleur@equipe.test', ['controller_validator']);
    staffUser('auditeur@equipe.test', ['auditor']);
    tenancy()->end();
    $this->h = $this->host;
    $this->from = now()->startOfMonth()->toDateString();
    $this->to = now()->startOfMonth()->addMonths(2)->subDay()->toDateString();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('émet un appel groupé, enregistre les versements de l’employeur et le montre à l’entreprise', function () {
    $h = $this->h;
    $store = $h . '/contrats-collectifs/' . $this->ids['c'] . '/appels';
    // Droits : l'auditeur ne peut pas émettre ; le contrôleur non plus.
    as_('auditeur@equipe.test')->post($store, ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'full'])->assertForbidden();
    as_('controleur@equipe.test')->post($store, ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'full'])->assertForbidden();
    // Période vide → refus ; période trop longue → refus.
    as_('tresorier@equipe.test')->post($store, ['period_from' => now()->addYears(3)->toDateString(), 'period_to' => now()->addYears(3)->addDay()->toDateString(), 'scope' => 'full'])->assertSessionHas('error');
    as_('tresorier@equipe.test')->post($store, ['period_from' => $this->from, 'period_to' => now()->addYears(2)->toDateString(), 'scope' => 'full'])->assertSessionHas('error');

    as_('tresorier@equipe.test')->post($store, ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'full', 'note' => 'Merci de préciser la référence.'])->assertRedirect();
    $call = $this->mutual->run(fn () => CollectiveCall::with('lines')->firstOrFail());
    tenancy()->end();
    // 2 salariés × 2 échéances ; l'échéance déjà réglée en partie n'est appelée que pour son reste (4 000).
    expect($call->lines)->toHaveCount(4)->and($call->called_minor)->toBe(19000)->and($call->reference)->toStartWith('APG-');
    // Une échéance ne figure que dans un appel en cours.
    as_('tresorier@equipe.test')->post($store, ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'full'])->assertSessionHas('error');

    $show = $h . '/contrats-collectifs/appels/' . $call->id;
    as_('auditeur@equipe.test')->get($show)->assertOk()->assertSee($call->reference)->assertDontSee('Enregistrer le versement');
    as_('auditeur@equipe.test')->post($show . '/versements', ['amount' => '1000', 'paid_on' => now()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-1'])->assertForbidden();
    // Montant supérieur au reste → refus ; date future → refus (contrôle de l'encaissement) ; rien n'est écrit.
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '19001', 'paid_on' => now()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-1'])->assertSessionHas('error');
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '5000', 'paid_on' => now()->addDay()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-1'])->assertSessionHas('error');
    expect($this->mutual->run(fn () => ContributionPayment::count()))->toBe(1);
    tenancy()->end();

    // Versement partiel de 9 000 : échéances les plus anciennes d'abord (4 000 + 5 000).
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '9000', 'paid_on' => now()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-2026-001'])->assertSessionHas('success');
    $this->mutual->run(function () use ($call) {
        $st = app(\App\Services\Tenant\CollectiveCallService::class)->state(CollectiveCall::find($call->id));
        expect($st['paid'])->toBe(9000)->and($st['state'])->toBe('partial')
            ->and(ContributionSchedule::find($this->ids['sched'][1][0])->status)->toBe('paid')
            ->and(ContributionSchedule::find($this->ids['sched'][2][0])->status)->toBe('paid')
            ->and(TreasuryMovement::where('direction', 'inflow')->where('mode', 'bank')->sum('amount_minor'))->toEqual(9000)
            ->and(ContributionPayment::where('reference', 'like', $call->reference . '%')->count())->toBe(2);
    });
    tenancy()->end();
    // Un appel ayant reçu un règlement ne s'annule plus.
    asAdmin()->post($show . '/annulation', ['note' => 'Erreur de période'])->assertSessionHas('error');

    // L'entreprise voit l'appel, l'état et le versement ; jamais le code adhérent.
    $hr = OrganizationAccount::create(['first_name' => 'Rh', 'last_name' => 'Wouri', 'email' => 'rh@wouri.test', 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $hr->id, 'organization_id' => $this->emp->id, 'role' => 'viewer', 'active' => true]);
    $c = rtrim((string) config('app.url'), '/');
    $orgShow = $c . '/espace-organisation/contrats/' . $this->mutual->id . '/' . $this->ids['c'];
    test()->actingAs($hr->fresh(), 'org')->withSession(['org_mfa_passed' => true])->get($orgShow)->assertOk()->assertSee($call->reference)->assertSee('Réglé en partie');
    test()->actingAs($hr->fresh(), 'org')->withSession(['org_mfa_passed' => true])->get($orgShow . '/appels/' . $call->id)
        ->assertOk()->assertSee('VIR-2026-001')->assertSee('W1')->assertDontSee('CW-1')->assertDontSee('CW-2');
    $csv = test()->actingAs($hr->fresh(), 'org')->withSession(['org_mfa_passed' => true])->get($orgShow . '/appels/' . $call->id . '/export');
    $csv->assertOk();
    expect($csv->getContent())->toContain('W2')->not->toContain('CW-2');
    test()->actingAs($hr->fresh(), 'org')->withSession(['org_mfa_passed' => true])->get($orgShow . '/appels/999999')->assertNotFound();
    $this->app['auth']->forgetGuards();
    $this->flushSession();

    // Solde : 10 000 → appel réglé.
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '10000', 'paid_on' => now()->toDateString(), 'mode' => 'mobile_money', 'reference' => 'MOMO-778'])->assertSessionHas('success');
    expect($this->mutual->run(fn () => app(\App\Services\Tenant\CollectiveCallService::class)->state(CollectiveCall::find($call->id))['state']))->toBe('paid');
});

it('appelle la part patronale seule, relit les annulations « 4 yeux » et annule un appel sans règlement', function () {
    $h = $this->h;
    as_('tresorier@equipe.test')->post($h . '/contrats-collectifs/' . $this->ids['c'] . '/appels', ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'employer'])->assertRedirect();
    $call = $this->mutual->run(fn () => CollectiveCall::with('lines')->firstOrFail());
    tenancy()->end();
    // 60 % de 5 000 = 3 000 par échéance, 4 échéances.
    expect($call->called_minor)->toBe(12000)->and($call->lines->pluck('employer_minor')->unique()->all())->toBe([3000]);
    $show = $h . '/contrats-collectifs/appels/' . $call->id;
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '3000', 'paid_on' => now()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-9'])->assertSessionHas('success');
    // L'échéance n'est réglée qu'en partie (acompte) : le salarié paie sa part au guichet.
    $ref = $this->mutual->run(function () {
        $p = ContributionPayment::where('reference', 'like', 'APG-%')->firstOrFail();
        expect(ContributionSchedule::find($p->schedule_id)->status)->not->toBe('paid');

        return $p->collection_ref;
    });
    tenancy()->end();
    // Annulation « 4 yeux » de l'encaissement (écran Cotisations) → l'appel redevient sans règlement.
    as_('tresorier@equipe.test')->post($h . '/cotisations/encaissements/' . $ref . '/annulation', ['reason' => 'Virement rejeté par la banque'])->assertSessionHas('success');
    $cid = $this->mutual->run(fn () => CollectionCancellation::where('collection_ref', $ref)->value('id'));
    tenancy()->end();
    as_('controleur@equipe.test')->post($h . '/cotisations/annulations/' . $cid . '/validation')->assertSessionHas('success');
    expect($this->mutual->run(fn () => app(\App\Services\Tenant\CollectiveCallService::class)->state(CollectiveCall::find($call->id))['paid']))->toBe(0);
    tenancy()->end();

    // Annulation de l'appel : motif obligatoire, droits A/T ; les échéances redeviennent appelables.
    as_('controleur@equipe.test')->post($show . '/annulation', ['note' => 'Mauvaise période'])->assertForbidden();
    asAdmin()->post($show . '/annulation', ['note' => 'x'])->assertSessionHas('error');
    asAdmin()->post($show . '/annulation', ['note' => 'Mauvaise période'])->assertSessionHas('success');
    as_('tresorier@equipe.test')->post($show . '/versements', ['amount' => '1000', 'paid_on' => now()->toDateString(), 'mode' => 'bank', 'reference' => 'VIR-10'])->assertSessionHas('error');
    as_('tresorier@equipe.test')->post($h . '/contrats-collectifs/' . $this->ids['c'] . '/appels', ['period_from' => $this->from, 'period_to' => $this->to, 'scope' => 'full'])->assertRedirect();
    expect($this->mutual->run(fn () => CollectiveCall::where('status', 'issued')->count()))->toBe(1);
});
