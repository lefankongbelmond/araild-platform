<?php

/*
 * VERSION 2027.01.10 : annulation PARTIELLE d'un encaissement de cotisation. Même contrôle « 4 yeux » que
 * l'annulation complète ; la somme annulée est retirée des échéances réglées en DERNIER (une ligne réduite est
 * remplacée, l'originale reste en base) ; trésorerie et comptabilité corrigées de ce montant exactement ; reçu
 * « PARTIELLEMENT ANNULÉ ». Testé dans une VRAIE base de mutuelle (aussi avec MX_TEST_STORAGE=prefix).
 */

use App\Models\Tenant\CollectionCancellation;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\TreasuryMovement;
use App\Services\ScheduleGenerationService;
use App\Services\Tenant\AccountingStatementsService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-27 10:00:00'));
    provisionTestMutual();
    [$this->member, $this->sub] = $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'ESS', 'name' => 'Essentielle', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 5000,
            'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $m = Member::create(['member_code' => 'MUT-002000', 'first_name' => 'Ada', 'last_name' => 'Mballa', 'birth_date' => '1992-02-02',
            'sex' => 'F', 'status' => 'active', 'joined_at' => '2026-09-01']);
        $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000, 'effective_date' => '2026-09-01',
            'observation_ends_on' => '2026-09-01', 'status' => 'validated', 'captured_by' => 1, 'validated_at' => now()]);
        app(ScheduleGenerationService::class)->extend(Subscription::with('guaranteeVersion')->find($s->id));

        return [$m, $s];
    });
    staffUser('tres@equipe.test', ['treasurer_accountant']);
    staffUser('ctrl@equipe.test', ['controller_validator']);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('annule une partie d’un encaissement : échéances récentes rouvertes, trésorerie et comptabilité du montant exact', function () {
    $h = $this->host; $id = $this->member->id;
    as_('tres@equipe.test')->post($h . "/cotisations/adherent/{$id}/encaissement", ['amount' => '12000', 'paid_on' => '2026-10-20', 'mode' => 'cash'])->assertSessionHas('success');
    $ref = $this->mutual->run(fn () => ContributionPayment::latest('id')->value('collection_ref'));
    as_('tres@equipe.test')->post($h . '/comptabilite/poster-tresorerie');
    $statuses = fn () => $this->mutual->run(fn () => ContributionSchedule::whereIn('period', ['2026-09', '2026-10', '2026-11'])->orderBy('period')->pluck('status')->all());
    expect($statuses())->toBe(['paid', 'paid', 'to_pay']);   // novembre : acompte de 2 000

    // Montant : ni nul ni supérieur à l'encaissement.
    $url = $h . "/cotisations/encaissements/{$ref}/annulation";
    as_('tres@equipe.test')->post($url, ['reason' => 'Saisie en trop', 'amount' => '0'])->assertSessionHas('error');
    as_('tres@equipe.test')->post($url, ['reason' => 'Saisie en trop', 'amount' => '13000'])->assertSessionHas('error');
    as_('tres@equipe.test')->post($url, ['reason' => '3 000 saisis en trop', 'amount' => '3000'])->assertSessionHas('success');
    $c = $this->mutual->run(fn () => CollectionCancellation::firstOrFail());
    expect($c->only('status', 'amount_minor'))->toBe(['status' => 'pending', 'amount_minor' => 3000])->and($c->isPartial())->toBeTrue();
    as_('ctrl@equipe.test')->get($h . '/cotisations')->assertSee('annulation partielle', false);

    // Décision par une autre personne ; le demandeur ne peut pas valider.
    as_('tres@equipe.test')->post($h . "/cotisations/annulations/{$c->id}/validation")->assertForbidden();
    as_('ctrl@equipe.test')->post($h . "/cotisations/annulations/{$c->id}/validation")->assertSessionHas('success');

    // Novembre (2 000) puis 1 000 d'octobre annulés ; septembre reste réglé ; une ligne remplaçante de 4 000.
    [$live, $trashed, $replacement, $moves] = $this->mutual->run(fn () => [
        (int) ContributionPayment::sum('amount_minor'),
        ContributionPayment::onlyTrashed()->count(),
        ContributionPayment::whereNotNull('replaces_id')->first()?->only('amount_minor', 'collection_ref'),
        TreasuryMovement::orderBy('id')->get()->map(fn ($m) => [$m->direction, $m->amount_minor, $m->linked_reference])->all(),
    ]);
    expect($live)->toBe(9000)->and($trashed)->toBe(2)->and($replacement)->toBe(['amount_minor' => 4000, 'collection_ref' => $ref])
        ->and($statuses())->toBe(['paid', 'overdue', 'to_pay'])
        ->and($moves)->toBe([['inflow', 12000, $ref], ['outflow', 3000, 'ANN-' . $ref]]);

    // Comptabilité : 3 000 contre-passés, 9 000 de produit maintenus.
    as_('tres@equipe.test')->post($h . '/comptabilite/poster-tresorerie');
    $b = collect($this->mutual->run(fn () => app(AccountingStatementsService::class)->balance(Carbon::parse('2026-01-01'), Carbon::parse('2026-10-27')))['rows'])->keyBy('number');
    expect($b['7561'])->toMatchArray(['mov_d' => 3000, 'mov_c' => 12000, 'close_c' => 9000]);

    // Reçu : « PARTIELLEMENT ANNULÉ » avec le montant maintenu ; relevé : montant net et détail de l'annulation.
    $pid = $this->mutual->run(fn () => ContributionPayment::whereNotNull('replaces_id')->value('id'));
    expect(as_('tres@equipe.test')->get($h . "/recus/{$pid}")->assertOk()->getContent())->toContain('PARTIELLEMENT ANNULÉ')->toContain('3 000 saisis en trop')->toContain('Montant maintenu');
    // Le bandeau suit la langue de la personne qui consulte (retests phase 7 : il était écrit en dur en français).
    $this->mutual->run(fn () => \App\Models\Tenant\User::where('email', 'tres@equipe.test')->update(['locale' => 'en']));
    expect(as_('tres@equipe.test')->get($h . "/recus/{$pid}")->getContent())->toContain('PARTIALLY CANCELLED.')->toContain('Amount kept:')->not->toContain('PARTIELLEMENT ANNULÉ');
    $this->mutual->run(fn () => \App\Models\Tenant\User::where('email', 'tres@equipe.test')->update(['locale' => null]));
    as_('tres@equipe.test')->get($h . "/cotisations/adherent/{$id}")->assertSee('annulés le', false)->assertSee('encaissés', false)
        ->assertDontSee('line-through', false)->assertSee('Demander l’annulation', false);

    // Seconde demande, sans montant = tout ce qui reste ; plus que le reste = refusé.
    as_('tres@equipe.test')->post($url, ['reason' => 'Mauvais adhérent finalement', 'amount' => '9500'])->assertSessionHas('error');
    as_('tres@equipe.test')->post($url, ['reason' => 'Mauvais adhérent finalement'])->assertSessionHas('success');
    $c2 = $this->mutual->run(fn () => CollectionCancellation::latest('id')->firstOrFail());
    expect($c2->amount_minor)->toBe(9000)->and($c2->isPartial())->toBeFalse();
    as_('ctrl@equipe.test')->post($h . "/cotisations/annulations/{$c2->id}/validation")->assertSessionHas('success');
    expect($this->mutual->run(fn () => [(int) ContributionPayment::sum('amount_minor'), (int) TreasuryMovement::where('direction', 'outflow')->sum('amount_minor')]))->toBe([0, 12000])
        ->and($statuses())->toBe(['overdue', 'overdue', 'to_pay']);
    expect(as_('tres@equipe.test')->get($h . "/recus/{$pid}")->getContent())->toContain('ANNULÉ')->toContain('Ce reçu n’a plus de valeur');
    as_('tres@equipe.test')->get($h . "/cotisations/adherent/{$id}")->assertSee('line-through', false)->assertDontSee('Demander l’annulation', false);
});

it('refuse de valider une annulation partielle si l’encaissement a changé entre-temps', function () {
    $h = $this->host; $id = $this->member->id;
    as_('tres@equipe.test')->post($h . "/cotisations/adherent/{$id}/encaissement", ['amount' => '5000', 'paid_on' => '2026-10-20', 'mode' => 'cash']);
    $ref = $this->mutual->run(fn () => ContributionPayment::latest('id')->value('collection_ref'));
    as_('tres@equipe.test')->post($h . "/cotisations/encaissements/{$ref}/annulation", ['reason' => 'Trop saisi', 'amount' => '4000'])->assertSessionHas('success');
    $c = $this->mutual->run(fn () => CollectionCancellation::firstOrFail());
    // Situation forcée (hors parcours normal) : il ne reste que 3 000 sur l'encaissement.
    $this->mutual->run(fn () => ContributionPayment::where('collection_ref', $ref)->update(['amount_minor' => 3000]));
    as_('ctrl@equipe.test')->post($h . "/cotisations/annulations/{$c->id}/validation")->assertSessionHas('error');
    expect($this->mutual->run(fn () => [$c->fresh()->status, TreasuryMovement::where('direction', 'outflow')->count()]))->toBe(['pending', 0]);
});
