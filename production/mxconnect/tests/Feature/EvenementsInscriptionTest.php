<?php

/*
 * Écosystème, phase 5, lot C1 (2026-12-23) : inscription aux événements des mutuelles (places,
 * clôture, lien réservé aux inscrits, agenda .ics, rappel la veille une seule fois, liste des
 * inscrits pour la mutuelle).
 */

use App\Models\Central\Country;
use App\Models\Social\EventRegistration;
use App\Models\Social\EventSetting;
use App\Models\Social\Post;
use App\Models\Social\SocialNotification;
use App\Services\Social\EventService;
use App\Services\Social\PostService;
use Illuminate\Support\Facades\Storage;

function eventPost($page, array $settings = [], ?string $starts = null): Post
{
    $post = app(PostService::class)->create(['body' => "Webinaire : bien utiliser sa mutuelle\nPrésentation et questions.", 'type' => 'evenement',
        'event_starts_at' => $starts ?? now()->addDays(5)->format('Y-m-d H:i:s'), 'event_location' => 'Douala'], [], null, $page);
    app(EventService::class)->save($post, $settings + ['event_format' => 'hybrid', 'event_online_url' => 'https://visio.exemple.cm/salle-42',
        'event_registration' => true, 'event_capacity' => 2]);

    return $post->fresh('eventSetting');
}

describe('membres', function () {
    beforeEach(function () {
        Storage::fake('social');
        $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
        $this->country = Country::where('active', true)->firstOrFail();
        $this->page = mutualPage();
    });

    it('inscrit dans la limite des places, montre le lien aux seuls inscrits et rappelle une seule fois', function () {
        $post = eventPost($this->page);
        [$a, $b, $c] = [account('Awa'), account('Bello'), account('Chantal')];
        $show = route('social.post', $post->id);

        $this->get($show)->assertOk()->assertSee('Se connecter pour s’inscrire')->assertDontSee('salle-42');
        $this->actingAs($a, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('ok');
        $this->actingAs($a, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('error');   // déjà inscrite
        $this->actingAs($a, 'member')->get($show)->assertSee('Vous êtes inscrit(e)')->assertSee('salle-42')->assertSee('1 place restante');
        expect(SocialNotification::where('public_account_id', $a->id)->where('type', 'evenement')->count())->toBe(1);

        $this->actingAs($b, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('ok');
        $this->actingAs($c, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('error', 'Il n’y a plus de place pour cet événement.');
        $this->actingAs($c, 'member')->get($show)->assertSee('Complet')->assertDontSee('salle-42');
        $this->actingAs($a, 'member')->post(route('social.events.cancel', $post->id))->assertSessionHas('ok');
        $this->actingAs($c, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('ok');
        $this->actingAs($a, 'member')->post(route('social.events.register', $post->id))->assertSessionHas('error');   // de nouveau complet
        expect(app(EventService::class)->taken($post))->toBe(2);

        // Agenda : le lien n'y figure que pour un inscrit.
        $ics = $this->actingAs($c, 'member')->get(route('social.events.ics', $post->id));
        $ics->assertOk();
        expect($ics->headers->get('Content-Type'))->toContain('text/calendar');
        expect($ics->getContent())->toContain('BEGIN:VEVENT')->toContain('salle-42')->toContain('SUMMARY:Webinaire : bien utiliser sa mutuelle');
        expect($this->actingAs($a, 'member')->get(route('social.events.ics', $post->id))->getContent())->not->toContain('salle-42');
        $this->actingAs($c, 'member')->get(route('social.events.mine'))->assertOk()->assertSee('Webinaire : bien utiliser sa mutuelle');
        $this->actingAs($a, 'member')->get(route('social.events.mine'))->assertOk()->assertSee('Aucune inscription à venir');

        // Rappel : seulement dans les 24 heures, une fois par inscription.
        $svc = app(EventService::class);
        expect($svc->remindDue())->toBe(0);
        $post->update(['event_starts_at' => now()->addHours(3)]);
        expect($svc->remindDue())->toBe(2)->and($svc->remindDue())->toBe(0)
            ->and(SocialNotification::where('public_account_id', $c->id)->where('title', 'like', 'Rappel%')->count())->toBe(1)
            ->and(SocialNotification::where('public_account_id', $a->id)->where('title', 'like', 'Rappel%')->count())->toBe(0);
    });

    it('refuse les inscriptions fermées, closes, commencées ou d’une publication qui n’est pas un événement', function () {
        $u = account('Dora');
        $closed = eventPost($this->page, ['event_registration' => false]);
        $this->actingAs($u, 'member')->post(route('social.events.register', $closed->id))->assertSessionHas('error', 'Les inscriptions ne sont pas ouvertes pour cet événement.');
        $this->actingAs($u, 'member')->get(route('social.post', $closed->id))->assertDontSee('S’inscrire');

        $late = eventPost($this->page, ['event_closes_at' => now()->subHour()->format('Y-m-d H:i:s')]);
        $this->actingAs($u, 'member')->post(route('social.events.register', $late->id))->assertSessionHas('error', 'Les inscriptions sont closes.');

        $started = eventPost($this->page, [], now()->subHour()->format('Y-m-d H:i:s'));
        $this->actingAs($u, 'member')->post(route('social.events.register', $started->id))->assertSessionHas('error', 'Cet événement a déjà commencé.');

        $text = app(PostService::class)->create(['body' => 'Simple actualité', 'type' => 'annonce'], [], null, $this->page);
        $this->actingAs($u, 'member')->post(route('social.events.register', $text->id))->assertNotFound();
        $this->actingAs($u, 'member')->post(route('social.events.cancel', $late->id))->assertSessionHas('error');   // pas inscrite
        $this->post(route('social.events.register', $late->id))->assertSessionHas('error');   // la session de test reste celle de Dora
        expect(EventRegistration::count())->toBe(0);
    });
});

describe('mutuelle', function () {
    afterEach(function () {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    });

    it('ouvre les inscriptions depuis le back-office et montre la liste des inscrits', function () {
        provisionTestMutual();
        tenancy()->end();
        \App\Models\Social\MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
        staffUser('auditeur@equipe.test', ['auditor']);
        tenancy()->end();
        $h = $this->host;
        $form = ['type' => 'evenement', 'body' => "Assemblée générale annuelle\nOrdre du jour en ligne.", 'event_starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'event_location' => 'Siège', 'visibility' => 'public', 'status' => 'published', 'medical_ack' => '1',
            'event_format' => 'online', 'event_online_url' => 'https://visio.exemple.cm/ag', 'event_registration' => '1', 'event_capacity' => '50'];
        // Clôture après le début → refus ; lien en ligne manquant → refus.
        asAdmin()->post($h . '/reseau-social/publications', ['event_closes_at' => now()->addDays(11)->format('Y-m-d\TH:i')] + $form)->assertSessionHasErrors('event_closes_at');
        asAdmin()->post($h . '/reseau-social/publications', ['event_online_url' => ''] + $form)->assertSessionHasErrors('event_closes_at');
        asAdmin()->post($h . '/reseau-social/publications', $form)->assertRedirect();
        $post = Post::where('mutual_id', $this->mutual->id)->where('type', 'evenement')->firstOrFail();
        expect(EventSetting::where('post_id', $post->id)->first())->registration_open->toBeTrue()->capacity->toBe(50)->format->toBe('online');

        $m = account('Ngono');
        EventRegistration::create(['post_id' => $post->id, 'public_account_id' => $m->id, 'status' => 'registered', 'registered_at' => now()]);
        asAdmin()->get($h . '/reseau-social/publications/' . $post->id . '/inscrits')->assertOk()->assertSee('Assemblée générale annuelle')->assertSee('Ngono Test')
            ->assertDontSee($m->email)->assertDontSee($m->phone);
        $csv = asAdmin()->get($h . '/reseau-social/publications/' . $post->id . '/inscrits?format=csv');
        expect($csv->getContent())->toContain('Ngono Test')->not->toContain($m->email);
        as_('auditeur@equipe.test')->get($h . '/reseau-social/publications/' . $post->id . '/inscrits')->assertForbidden();

        // Fermer les inscriptions en modifiant la publication.
        asAdmin()->put($h . '/reseau-social/publications/' . $post->id, ['event_registration' => '0'] + $form)->assertRedirect();
        expect(EventSetting::where('post_id', $post->id)->value('registration_open'))->toBeFalsy();
    });
});
