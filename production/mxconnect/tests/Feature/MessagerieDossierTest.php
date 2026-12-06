<?php

/*
 * Écosystème, phase 3, lot P1 (2026-12-10) : messagerie par dossier et réclamation sur facture entre un
 * établissement de soins et la mutuelle. VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Provider\ProviderNotification;
use App\Models\Tenant\ActType;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\CaseMessage;
use App\Models\Tenant\CaseThread;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\ProviderInvoice;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\User;

beforeEach(function () {
    provisionTestMutual();
    staffUser('ctrl@equipe.test', ['controller_validator']);
    staffUser('gest@equipe.test', ['benefits_manager']);
    staffUser('audit@equipe.test', ['auditor']);
    $this->conv = conventioned('CSI Akono');
    $this->conv2 = conventioned('Clinique Mvog');
    staffUser('accueil@akono.test', ['provider'], ['care_provider_id' => $this->conv->care_provider_id]);
    staffUser('accueil@mvog.test', ['provider'], ['care_provider_id' => $this->conv2->care_provider_id]);
    $this->presta = $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'ESS', 'name' => 'Essentielle', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 1000,
            'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $m = Member::create(['member_code' => 'MUT-MSG-01', 'first_name' => 'Awa', 'last_name' => 'Ngono', 'birth_date' => '1990-04-02', 'sex' => 'F', 'status' => 'active', 'joined_at' => '2026-01-01']);
        Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 1000, 'effective_date' => '2026-01-01',
            'observation_ends_on' => '2026-01-01', 'status' => 'validated', 'captured_by' => 1]);
        $act = ActType::create(['code' => 'CONS', 'label' => 'Consultation', 'category' => 'consultation']);
        $claim = CareClaim::create(['member_id' => $m->id, 'opened_on' => now()->subDay()->toDateString(), 'status' => 'open']);

        return Prestation::create(['care_claim_id' => $claim->id, 'act_type_id' => $act->id, 'provider_id' => $this->conv->care_provider_id,
            'guarantee_version_id' => $v->id, 'care_date' => now()->subDay()->toDateString(), 'total_minor' => 10000, 'mutual_part_minor' => 8000,
            'beneficiary_part_minor' => 2000, 'status' => 'validated', 'captured_by' => User::where('email', 'gest@equipe.test')->value('id')])->id;
    });
    tenancy()->end();
    as_('accueil@akono.test')->post($this->host . '/prestataire/factures/bordereau', ['prestations' => [$this->presta]])->assertRedirect();
    $this->inv = $this->mutual->run(fn () => ProviderInvoice::firstOrFail()->id);
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('échange des messages sur une facture, avec avis sans contenu à l’établissement', function () {
    $h = $this->host;
    as_('accueil@akono.test')->get($h . "/prestataire/factures/{$this->inv}")->assertOk()->assertSee('Messages et réclamation')->assertSee('Poser une question');
    as_('accueil@akono.test')->post($h . "/prestataire/factures/{$this->inv}/messages", ['kind' => 'message', 'body' => 'Quand le paiement est-il prévu ?'])->assertRedirect();
    $t = $this->mutual->run(fn () => CaseThread::firstOrFail());
    expect($t->reference)->toStartWith('FIL-')->and($t->kind)->toBe('message')->and($t->mutual_unread)->toBeTrue()->and($t->status)->toBe('open');

    // L'auditeur lit sans répondre et sans marquer comme lu.
    as_('audit@equipe.test')->get($h . '/factures-prestataires/messages')->assertOk()->assertSee($t->reference)->assertSee('CSI Akono');
    as_('audit@equipe.test')->get($h . "/factures-prestataires/messages/{$t->id}")->assertOk()->assertSee('Quand le paiement est-il prévu ?')->assertDontSee('Répondre à l’établissement');
    as_('audit@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}", ['body' => 'Bonjour'])->assertForbidden();
    expect($this->mutual->run(fn () => CaseThread::find($t->id)->mutual_unread))->toBeTrue();

    // Le gestionnaire répond : avis à l'établissement, sans le texte du message.
    as_('gest@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}", ['body' => 'Paiement prévu vendredi, référence à venir.'])->assertSessionHas('success');
    $t = $this->mutual->run(fn () => CaseThread::find($t->id));
    expect($t->status)->toBe('answered')->and($t->provider_unread)->toBeTrue()->and($t->mutual_unread)->toBeFalse();
    tenancy()->end();
    $n = ProviderNotification::where('kind', 'case_reply')->firstOrFail();
    expect($n->care_provider_id)->toBe($this->conv->care_provider_id)->and($n->title . $n->body)->not->toContain('vendredi');

    as_('accueil@akono.test')->get($h . "/prestataire/messages/{$t->id}")->assertOk()->assertSee('Paiement prévu vendredi');
    expect($this->mutual->run(fn () => CaseThread::find($t->id)->provider_unread))->toBeFalse();

    // Clôture par la mutuelle : plus de message possible.
    as_('gest@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}/cloture")->assertSessionHas('success');
    as_('accueil@akono.test')->post($h . "/prestataire/messages/{$t->id}", ['body' => 'Encore une question'])->assertSessionHas('error');
    expect($this->mutual->run(fn () => CaseMessage::where('case_thread_id', $t->id)->count()))->toBe(3);   // question, réponse, clôture
});

it('traite une réclamation : une seule en cours, décision motivée par la mutuelle, retrait possible', function () {
    $h = $this->host;
    $url = $h . "/prestataire/factures/{$this->inv}/messages";
    as_('accueil@akono.test')->post($url, ['kind' => 'dispute', 'body' => 'Montant réduit sans explication.'])->assertSessionHas('error');   // motif obligatoire
    as_('accueil@akono.test')->post($url, ['kind' => 'dispute', 'category' => 'amount', 'disputed' => 999999, 'body' => 'Trop élevé'])->assertSessionHas('error');   // > facture
    as_('accueil@akono.test')->post($url, ['kind' => 'dispute', 'category' => 'amount', 'disputed' => 20, 'body' => 'Montant réduit sans explication.'])->assertRedirect();
    as_('accueil@akono.test')->post($url, ['kind' => 'dispute', 'category' => 'other', 'body' => 'Deuxième réclamation'])->assertSessionHas('error');
    $t = $this->mutual->run(fn () => CaseThread::where('kind', 'dispute')->firstOrFail());
    expect(CaseThread::KINDS)->toHaveKey('dispute')->and($t->category)->toBe('amount')->and($t->disputed_minor)->toBeGreaterThan(0);

    // Seuls l'administrateur et le contrôleur décident ; refus motivé.
    as_('gest@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}/decision", ['decision' => 'reject', 'note' => 'Tarif conventionnel'])->assertForbidden();
    as_('ctrl@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}/decision", ['decision' => 'reject'])->assertSessionHas('error');
    as_('ctrl@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}/cloture")->assertSessionHas('error');   // une réclamation se décide
    as_('ctrl@equipe.test')->post($h . "/factures-prestataires/messages/{$t->id}/decision", ['decision' => 'reject', 'note' => 'Tarif conventionnel appliqué'])->assertSessionHas('success');
    $t = $this->mutual->run(fn () => CaseThread::find($t->id));
    expect($t->status)->toBe('rejected')->and($t->decision_note)->toBe('Tarif conventionnel appliqué')->and($t->decided_at)->not->toBeNull();
    // La facture n'est pas touchée par la décision.
    expect($this->mutual->run(fn () => ProviderInvoice::find($this->inv)->status))->toBe('captured');
    tenancy()->end();
    expect(ProviderNotification::where('kind', 'case_rejected')->exists())->toBeTrue();

    // Une nouvelle réclamation redevient possible ; l'établissement peut la retirer.
    as_('accueil@akono.test')->post($url, ['kind' => 'dispute', 'category' => 'payment_delay', 'body' => 'Toujours pas payée.'])->assertRedirect();
    $t2 = $this->mutual->run(fn () => CaseThread::where('kind', 'dispute')->where('status', 'open')->firstOrFail());
    as_('accueil@akono.test')->post($h . "/prestataire/messages/{$t2->id}/retrait")->assertSessionHas('success');
    expect($this->mutual->run(fn () => CaseThread::find($t2->id)->status))->toBe('withdrawn');
});

it('cloisonne les établissements : un autre ne voit ni n’écrit sur ces factures', function () {
    $h = $this->host;
    as_('accueil@akono.test')->post($h . "/prestataire/factures/{$this->inv}/messages", ['kind' => 'message', 'body' => 'Question privée'])->assertRedirect();
    $t = $this->mutual->run(fn () => CaseThread::firstOrFail());
    as_('accueil@mvog.test')->get($h . '/prestataire/messages')->assertOk()->assertDontSee($t->reference);
    as_('accueil@mvog.test')->get($h . "/prestataire/messages/{$t->id}")->assertNotFound();
    as_('accueil@mvog.test')->post($h . "/prestataire/messages/{$t->id}", ['body' => 'Intrusion'])->assertNotFound();
    as_('accueil@mvog.test')->post($h . "/prestataire/factures/{$this->inv}/messages", ['kind' => 'message', 'body' => 'Intrusion'])->assertNotFound();
    expect($this->mutual->run(fn () => CaseMessage::count()))->toBe(1);
});
