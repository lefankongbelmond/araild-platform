<?php

/*
 * Écosystème, phase 5, lot C2 (2026-12-24) : questions fréquentes publiques des mutuelles
 * (back-office, onglet de la page publique, recherche dans le centre d'aide).
 */

use App\Models\Central\Country;
use App\Models\Social\FaqEntry;
use App\Models\Social\MutualProfile;

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('gère les questions fréquentes depuis le back-office, sans toucher à celles d’une autre mutuelle', function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    staffUser('auditeur@equipe.test', ['auditor']);
    staffUser('cm@equipe.test', ['community_manager']);
    tenancy()->end();
    $h = $this->host . '/reseau-social/questions';
    $q = ['topic' => 'cotisations', 'question' => 'Comment payer ma cotisation ?', 'answer' => "Au guichet de la mutuelle.\nGardez votre reçu.", 'published' => '1', 'privacy_ack' => '1'];

    as_('auditeur@equipe.test')->get($h)->assertForbidden();
    asAdmin()->post($h, ['privacy_ack' => null] + $q)->assertSessionHasErrors('privacy_ack');
    asAdmin()->post($h, $q)->assertRedirect();
    as_('cm@equipe.test')->post($h, ['topic' => 'droits', 'question' => 'Quand mes droits commencent-ils ?', 'answer' => 'Après la période de stage indiquée dans votre formule.'] + $q)->assertRedirect();
    asAdmin()->post($h, ['question' => 'Question interne en préparation', 'published' => '0'] + $q)->assertRedirect();
    $ids = FaqEntry::where('mutual_id', $this->mutual->id)->orderBy('position')->pluck('id')->all();
    expect($ids)->toHaveCount(3);

    // Déplacer la 2e question vers le haut.
    asAdmin()->post($h . '/' . $ids[1] . '/deplacer', ['direction' => 'up'])->assertRedirect();
    expect(FaqEntry::where('mutual_id', $this->mutual->id)->orderBy('position')->pluck('id')->all())->toBe([$ids[1], $ids[0], $ids[2]]);
    asAdmin()->get($h)->assertOk()->assertSee('Comment payer ma cotisation ?')->assertSee('Masquée');
    asAdmin()->put($h . '/' . $ids[0], ['question' => 'Comment régler ma cotisation ?'] + $q)->assertRedirect();
    expect(FaqEntry::find($ids[0])->question)->toBe('Comment régler ma cotisation ?');

    // Une question d'une autre mutuelle est introuvable.
    $this->country = Country::where('active', true)->firstOrFail();
    $other = FaqEntry::create(['mutual_id' => mutualPage()->id, 'topic' => 'autre', 'question' => 'Question d’une autre mutuelle', 'answer' => 'Réponse générale.']);
    asAdmin()->get($h . '/' . $other->id . '/modifier')->assertNotFound();
    asAdmin()->delete($h . '/' . $other->id)->assertNotFound();
    expect(FaqEntry::find($other->id))->not->toBeNull();
    asAdmin()->delete($h . '/' . $ids[2])->assertRedirect();
    expect(FaqEntry::where('mutual_id', $this->mutual->id)->count())->toBe(2);

    // Page publique : questions publiées seulement, groupées par thème ; centre d'aide.
    $c = rtrim((string) config('app.url'), '/');
    $this->get($c . '/mutuelles/' . $this->mutual->slug . '?onglet=questions')->assertOk()
        ->assertSee('Comment régler ma cotisation ?')->assertSee('Quand mes droits commencent-ils ?')->assertSee('Droits et garanties')
        ->assertDontSee('Question interne en préparation');
    $this->get($c . '/aide?q=cotisation')->assertOk()->assertSee('Comment régler ma cotisation ?')->assertSee($this->mutual->name)
        ->assertDontSee('Quand mes droits commencent-ils ?');
    $this->get($c . '/aide?q=stage+formule')->assertOk()->assertSee('Quand mes droits commencent-ils ?');
    $this->get($c . '/aide?q=introuvablexyz')->assertOk()->assertSee('Aucune réponse trouvée');
});

it('ne montre pas l’onglet sur une page de membre ni les questions d’une page de membre, de démonstration ou d’une mutuelle suspendue', function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
    $page = memberPage(account());
    FaqEntry::create(['mutual_id' => $page->id, 'topic' => 'autre', 'question' => 'Question de page de membre', 'answer' => 'Réponse générale.']);
    $this->get(route('social.mutual', [$page->slug, 'onglet' => 'questions']))->assertOk()->assertDontSee('Question de page de membre');
    $this->get(route('social.help', ['q' => 'membre']))->assertOk()->assertDontSee('Question de page de membre');   // page de membre

    $demo = mutualPage();
    $demo->profile->update(['is_demo' => true]);
    FaqEntry::create(['mutual_id' => $demo->id, 'topic' => 'autre', 'question' => 'Question de démonstration', 'answer' => 'Réponse générale.']);
    $this->get(route('social.help', ['q' => 'démonstration']))->assertOk()->assertDontSee('Question de démonstration');

    $real = mutualPage();
    FaqEntry::create(['mutual_id' => $real->id, 'topic' => 'demarches', 'question' => 'Comment adhérer en ligne ?', 'answer' => 'Depuis la page de la mutuelle.']);
    $this->get(route('social.mutual', [$real->slug, 'onglet' => 'questions']))->assertOk()->assertSee('Comment adhérer en ligne ?')->assertSee('Adhésion et démarches');
    $this->get(route('social.help', ['q' => 'adhérer']))->assertOk()->assertSee('Comment adhérer en ligne ?');
    $real->forceFill(['status' => 'suspended'])->save();
    $this->get(route('social.help', ['q' => 'adhérer']))->assertOk()->assertDontSee('Comment adhérer en ligne ?');
});
