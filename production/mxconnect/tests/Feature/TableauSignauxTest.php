<?php

/*
 * Tableau des signaux anti-fraude (portail prestataire V2, fin de la phase 6 — VERSION 2027.01.11).
 * Chiffres réels par type et par établissement, traitement motivé fondé / non fondé, jamais par la personne
 * qui a saisi la prestation, traitement groupé, export, acte visible seulement avec le droit santé.
 * VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Tenant\ActType;
use App\Models\Tenant\Alert;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\User;
use App\Services\FraudDetectionService;

beforeEach(function () {
    provisionTestMutual();
    staffUser('ctrl@equipe.test', ['controller_validator']);
    staffUser('gest@equipe.test', ['benefits_manager']);
    staffUser('tres@equipe.test', ['treasurer_accountant']);
    staffUser('audit@equipe.test', ['auditor']);
    $this->convA = conventioned('CSI Akono');
    $this->convB = conventioned('Clinique Bastos');
    $this->ids = $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'ESS', 'name' => 'Essentielle', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 1000,
            'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $m = Member::create(['member_code' => 'MUT-SIG-01', 'first_name' => 'Awa', 'last_name' => 'Ngono', 'birth_date' => '1990-04-02', 'sex' => 'F', 'status' => 'active', 'joined_at' => '2026-01-01']);
        $act = ActType::create(['code' => 'ECHO', 'label' => 'Échographie pelvienne', 'category' => 'imaging', 'tariff_minor' => 10000]);
        $gest = User::where('email', 'gest@equipe.test')->value('id');
        $ctrl = User::where('email', 'ctrl@equipe.test')->value('id');
        $fraud = app(FraudDetectionService::class);
        $mk = function (int $pid, int $total, int $by, int $daysAgo) use ($m, $act, $v) {
            $claim = CareClaim::create(['member_id' => $m->id, 'opened_on' => now()->subDays($daysAgo)->toDateString(), 'status' => 'open']);

            return Prestation::create(['care_claim_id' => $claim->id, 'act_type_id' => $act->id, 'provider_id' => $pid, 'guarantee_version_id' => $v->id,
                'care_date' => now()->subDays($daysAgo)->toDateString(), 'total_minor' => $total, 'mutual_part_minor' => (int) ($total * 0.8),
                'beneficiary_part_minor' => $total - (int) ($total * 0.8), 'status' => 'captured', 'captured_by' => $by]);
        };
        // Établissement A : 3 prestations enregistrées, 2 au-dessus du tarif (dont une saisie par le contrôleur lui-même).
        $p1 = $mk($this->convA->care_provider_id, 15000, $gest, 5);
        $p2 = $mk($this->convA->care_provider_id, 12000, $ctrl, 4);
        $mk($this->convA->care_provider_id, 9000, $gest, 3);
        // Établissement B : 1 prestation, en doublon + au-dessus du tarif.
        $p4 = $mk($this->convB->care_provider_id, 20000, $gest, 2);
        $fraud->signal($p1, 'financial', 'watch', 'above_tariff');
        $fraud->signal($p2, 'financial', 'watch', 'above_tariff');
        $fraud->signal($p4, 'financial', 'watch', 'above_tariff');
        $fraud->signal($p4, 'duplicate', 'critical', 'duplicate_care_event');

        return ['p1' => $p1->id, 'p2' => $p2->id, 'p4' => $p4->id, 'a' => Alert::orderBy('id')->pluck('id')->all()];
    });
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('affiche des chiffres réels et se traite avec un motif, jamais par la personne qui a saisi', function () {
    $h = $this->host;
    [$a1, $a2, $a3, $a4] = $this->ids['a'];

    // Le code du signal est enregistré dans sa colonne.
    expect($this->mutual->run(fn () => Alert::whereKey($a4)->value('code')))->toBe('duplicate_care_event');

    // Tableau : 4 à traiter dont 1 critique ; par établissement : A = 2 prestations signalées sur 3 (66,7 %), B = 1 sur 1 (100 %).
    as_('ctrl@equipe.test')->get($h . '/alertes')->assertOk()
        ->assertSee('Tableau des signaux')->assertSee('1 critique')
        ->assertSee('CSI Akono')->assertSee('Clinique Bastos')
        ->assertSee('66,7 %')->assertSee('100,0 %')
        ->assertSee('2 prestations signalées sur 3 enregistrées')
        ->assertSee('Échographie pelvienne')   // le contrôleur a le droit santé
        ->assertSee('Vous avez saisi cette prestation');

    // Filtres : par établissement et par signal.
    as_('ctrl@equipe.test')->get($h . '/alertes?etablissement=' . $this->convB->care_provider_id . '&signal=duplicate_care_event')->assertOk()
        ->assertSee('Événement de soin en doublon')->assertDontSee('signal-' . $a1, false);

    // Motif obligatoire, décision obligatoire.
    as_('ctrl@equipe.test')->post($h . "/alertes/{$a1}/traitement", ['decision' => 'founded', 'note' => 'ok'])->assertSessionHas('error');
    as_('ctrl@equipe.test')->post($h . "/alertes/{$a1}/traitement", ['decision' => 'peut-être', 'note' => 'Vérification faite'])->assertSessionHas('error');
    // Le contrôleur ne traite pas le signal d'une prestation qu'il a saisie.
    as_('ctrl@equipe.test')->post($h . "/alertes/{$a2}/traitement", ['decision' => 'unfounded', 'note' => 'Tarif négocié à part'])->assertSessionHas('error');
    expect($this->mutual->run(fn () => Alert::find($a2)->status))->toBe('open');

    as_('ctrl@equipe.test')->post($h . "/alertes/{$a1}/traitement", ['decision' => 'founded', 'note' => 'Facture vérifiée : montant non justifié.'])->assertSessionHas('success');
    $a = $this->mutual->run(fn () => Alert::find($a1));
    expect($a->status)->toBe('cleared')->and($a->decision)->toBe('founded')->and($a->decision_note)->toContain('non justifié')
        ->and($a->cleared_at)->not->toBeNull()->and((int) $a->cleared_by)->toBe($this->mutual->run(fn () => User::where('email', 'ctrl@equipe.test')->value('id')));
    // Une seule décision.
    as_('ctrl@equipe.test')->post($h . "/alertes/{$a1}/traitement", ['decision' => 'unfounded', 'note' => 'Changement d’avis'])->assertSessionHas('error');
    expect($this->mutual->run(fn () => Alert::find($a1)->decision))->toBe('founded');

    // Historique : le signal traité apparaît sous « Fondés » avec son motif.
    as_('ctrl@equipe.test')->get($h . '/alertes?statut=founded')->assertOk()->assertSee('Facture vérifiée : montant non justifié.');

    // Traitement groupé : le signal saisi par le contrôleur est laissé tel quel.
    as_('ctrl@equipe.test')->post($h . '/alertes/traitement-groupe', ['alerts' => [$a2, $a3, $a4], 'decision' => 'unfounded', 'note' => 'Tarif révisé par avenant.'])
        ->assertSessionHas('success');
    expect($this->mutual->run(fn () => Alert::whereIn('id', [$a3, $a4])->where('decision', 'unfounded')->count()))->toBe(2)
        ->and($this->mutual->run(fn () => Alert::find($a2)->status))->toBe('open');
});

it('réserve le tableau aux rôles prévus et l’exporte', function () {
    $h = $this->host;

    as_('tres@equipe.test')->get($h . '/alertes')->assertForbidden();
    as_('gest@equipe.test')->get($h . '/alertes')->assertForbidden();
    as_('audit@equipe.test')->get($h . '/alertes')->assertForbidden();

    // Administrateur : lecture et export (CSV) ; l'acte n'apparaît qu'avec le droit santé (administrateur : oui).
    $csv = as_('admin@equipe.test')->get($h . '/alertes/export?statut=all')->assertOk()->getContent();
    expect($csv)->toContain('Montant supérieur au tarif conventionnel')->toContain('CSI Akono')->toContain('Échographie pelvienne')
        ->and(substr_count($csv, "\n"))->toBe(5);

    // Le tableau n'est jamais montré dans le portail de l'établissement.
    $prov = staffUser('accueil@akono.test', ['provider'], ['care_provider_id' => $this->convA->care_provider_id]);
    as_('accueil@akono.test')->get($h . '/alertes')->assertForbidden();
});
