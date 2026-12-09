<?php

/*
 * VERSION 2027.01.14 : défauts de l'application relevés pendant la rédaction des guides officiels.
 * Dans une VRAIE base de mutuelle (ou en tables préfixées avec MX_TEST_STORAGE=prefix).
 * Les taux et montants sont des PARAMÈTRES DE TEST, pas des valeurs du logiciel.
 */

use App\Models\Tenant\ActType;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\CoverageRule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Reimbursement;
use App\Models\Tenant\ServiceCategory;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\TreasuryMovement;
use App\Services\AccountingService;

beforeEach(function () {
    provisionTestMutual();
    staffUser('ctrl@equipe.test', ['controller_validator']);
    staffUser('treso@equipe.test', ['treasurer_accountant']);
    $this->cg = $this->mutual->run(function () {
        $cat = ServiceCategory::where('code', 'consultation')->value('id');
        $g = Guarantee::create(['code' => 'CAT', 'name' => 'Formule catalogue', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 0, 'copay_rate' => 0, 'observation_days' => 0]);
        $act = ActType::create(['code' => 'CONSQ', 'label' => 'Consultation', 'category' => 'consultation', 'tariff_minor' => 10000, 'service_category_id' => $cat]);
        CoverageRule::create(['guarantee_version_id' => $v->id, 'service_category_id' => $cat, 'label' => 'Consultations',
            'beneficiary_category' => 'all', 'coverage_rate' => 80, 'copay_rate' => 20]);
        $m = Member::create(['member_code' => 'QP-0001', 'first_name' => 'Awa', 'last_name' => 'Test', 'birth_date' => '1990-04-02',
            'sex' => 'F', 'status' => 'active', 'joined_at' => now()->subMonths(2)->toDateString()]);
        Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
            'effective_date' => now()->subMonths(2)->toDateString(), 'status' => 'validated', 'captured_by' => 1]);

        return ['g' => $g->id, 'act' => $act->id, 'm' => $m->id];
    });
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('calcule la quote-part d’une formule du catalogue avec le moteur, et l’explique sans adhérent', function () {
    $url = test()->host . '/facturation/quote-part';
    $care = ['care_date' => now()->toDateString(), 'acts' => [['id' => $this->cg['act'], 'amount' => '10000', 'qty' => 1]]];

    // Avant : 0 % pris en charge. Désormais : 80 % de la garantie « Consultations ».
    as_('admin@equipe.test')->post($url, $care + ['member_code' => 'QP-0001'])->assertOk()
        ->assertViewHas('result', fn ($r) => $r['engine'] === true && $r['mutual'] === 8000 && $r['member_part'] === 2000 && $r['errors'] === []);

    // Sans adhérent : aucun faux calcul, un message qui oriente vers le code adhérent ou le simulateur.
    as_('admin@equipe.test')->post($url, $care + ['guarantee_id' => $this->cg['g']])->assertOk()
        ->assertViewHas('result', fn ($r) => $r['lines'] === [] && str_contains(implode(' ', $r['errors']), 'simulateur de la formule'));
});

it('enregistre le mode, la référence et la date du paiement d’un remboursement', function () {
    [$claimId, $rbId] = $this->mutual->run(function () {
        $claim = CareClaim::create(['member_id' => $this->cg['m'], 'opened_on' => now()->toDateString(), 'status' => 'open']);
        $ctrl = \App\Models\Tenant\User::where('email', 'ctrl@equipe.test')->value('id');
        $rb = Reimbursement::create(['care_claim_id' => $claim->id, 'requested_minor' => 8000, 'granted_minor' => 8000, 'status' => 'requested', 'captured_by' => $ctrl]);

        return [$claim->id, $rb->id];
    });
    tenancy()->end();
    $url = test()->host . "/recours/{$claimId}/remboursement/{$rbId}/paiement";

    // Sans référence : refusé, rien n'est payé.
    as_('treso@equipe.test')->post($url, ['mode' => 'mobile_money', 'payment_reference' => '', 'paid_on' => now()->toDateString()])
        ->assertSessionHas('error');
    // Date future : refusée.
    as_('treso@equipe.test')->post($url, ['mode' => 'mobile_money', 'payment_reference' => 'MM-123456', 'paid_on' => now()->addDay()->toDateString()])
        ->assertSessionHas('error');
    $this->mutual->run(fn () => expect(Reimbursement::find($rbId)->status)->toBe('requested'));
    tenancy()->end();

    $day = now()->subDay()->toDateString();
    as_('treso@equipe.test')->post($url, ['mode' => 'mobile_money', 'payment_reference' => 'MM-123456', 'paid_on' => $day])->assertSessionHas('success');
    // Un second envoi ne crée pas de seconde sortie de trésorerie.
    as_('treso@equipe.test')->post($url, ['mode' => 'mobile_money', 'payment_reference' => 'MM-123456', 'paid_on' => $day]);

    $this->mutual->run(function () use ($rbId, $day) {
        $rb = Reimbursement::find($rbId)->getAttributes();
        expect($rb['status'])->toBe('paid')->and($rb['payment_mode'])->toBe('mobile_money')
            ->and($rb['payment_reference'])->toBe('MM-123456')->and(substr((string) $rb['paid_on'], 0, 10))->toBe($day);
        $moves = TreasuryMovement::where('linked_reference', 'RMB-' . $rbId)->get();
        expect($moves)->toHaveCount(1)->and($moves[0]->mode)->toBe('mobile_money')->and($moves[0]->moved_on->toDateString())->toBe($day);
    });
});

it('donne un libellé lisible aux écritures de trésorerie, traduit à l’affichage, y compris les anciennes', function () {
    expect(AccountingService::movementLabel('outflow', 'reimbursement'))->toBe('Décaissement · Remboursement')
        ->and(AccountingService::movementLabel('inflow', 'contribution'))->toBe('Encaissement · Cotisation');

    app()->setLocale('en');
    $old = AccountingService::displayLabel('Décaissement reimbursement');      // libellé d'avant cette version
    $new = AccountingService::displayLabel('Décaissement · Remboursement');
    expect($old)->toBe($new)->not->toContain('Décaissement')->not->toContain('reimbursement')
        ->and(AccountingService::displayLabel('Achat de fournitures'))->toBe('Achat de fournitures');   // saisi : tel quel
    app()->setLocale('fr');
});

it('montre tous les rôles dans « Rôles et droits » et la périodicité en français', function () {
    as_('admin@equipe.test')->get(test()->host . '/equipe/roles-et-droits')->assertOk()
        ->assertSee('Méd.-conseil')->assertSee('Médecin-conseil')->assertSee('Gestionnaire des cotisations')
        ->assertSee('Signaux anti-fraude')->assertDontSee('Alertes anti-fraude');

    as_('admin@equipe.test')->get(test()->host . '/souscriptions')->assertOk()->assertSee('mensuelle')->assertDontSee('/ monthly');
    expect(__('Showing'))->toBe('Affichage de');   // pagination de tout le site
});
