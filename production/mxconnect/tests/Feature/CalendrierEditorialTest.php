<?php

/*
 * Lot N6 (2027-01-09) : calendrier éditorial mensuel (pages de membres et back-office des mutuelles).
 * Publications programmées par jour (à valider, programmées, publiées, en échec), publications parues hors
 * planning, jour sélectionné avec « Programmer ce jour » (date pré-remplie), bornes du mois.
 */

use App\Models\Central\Country;
use App\Models\Social\MutualProfile;
use App\Models\Social\Post;
use App\Models\Social\ScheduledPost;
use App\Services\Social\EditorialService;

beforeEach(function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('range les publications du mois par jour, avec le détail d’un jour et « Programmer ce jour »', function () {
    $owner = account('Calendrier');
    $owner->forceFill(['created_at' => now()->subDays(30)])->save();
    $owner = $owner->fresh();
    $page = memberPage($owner);
    $otherOwner = account('Autre');
    $other = memberPage($otherOwner);
    $svc = app(EditorialService::class);
    $m = now()->addMonth()->startOfMonth();
    $d10 = $m->copy()->day(10)->setTime(9, 0);
    $d12 = $m->copy()->day(12)->setTime(18, 30);

    // Programmée, à valider, publiée, en échec, refusée (absente du calendrier) ; une autre page (jamais visible).
    $svc->schedule($page, ['body' => 'Atelier couture mardi', 'publish_at' => $d10], 'manual', null, $owner->name, $owner);
    $p2 = $svc->schedule($page, ['body' => 'Proposition assistant', 'publish_at' => $d10->copy()->addHours(2)], 'manual', null, $owner->name, $owner);
    ScheduledPost::whereKey($p2->id)->update(['status' => 'proposed']);
    $p3 = $svc->schedule($page, ['body' => 'Collecte de dons réussie', 'publish_at' => $d12], 'manual', null, $owner->name, $owner);
    expect($svc->publishDue(20, $d12->copy()->addMinute()))->toBe(2);   // le 10 à 9 h et le 12 partent ; la proposition reste à valider
    $p4 = $svc->schedule($page, ['body' => 'Envoi raté', 'publish_at' => $m->copy()->day(20)->setTime(8, 0)], 'manual', null, $owner->name, $owner);
    ScheduledPost::whereKey($p4->id)->update(['status' => 'failed', 'error' => 'Essai']);
    $p5 = $svc->schedule($page, ['body' => 'Texte refusé', 'publish_at' => $m->copy()->day(21)->setTime(8, 0)], 'manual', null, $owner->name, $owner);
    ScheduledPost::whereKey($p5->id)->update(['status' => 'rejected']);
    $svc->schedule($other, ['body' => 'Publication d’une autre page', 'publish_at' => $d10], 'manual', null, 'x', $otherOwner);
    // Publication parue hors planning le 15.
    $direct = app(\App\Services\Social\PostService::class)->create(['type' => 'texte', 'body' => 'Message publié directement', 'status' => 'published'], [], $owner, $page);
    Post::whereKey($direct->id)->update(['published_at' => $m->copy()->day(15)->setTime(11, 0)]);

    $cal = $svc->calendar($page, $m);
    expect($cal['counts'])->toBe(['proposed' => 1, 'approved' => 0, 'published' => 2, 'failed' => 1, 'outside' => 1])
        ->and(array_keys($cal['days']))->toBe([$d10->toDateString(), $d12->toDateString(), $m->copy()->day(15)->toDateString(), $m->copy()->day(20)->toDateString()])
        ->and(array_column($cal['days'][$d10->toDateString()], 'time'))->toBe(['09:00', '11:00']);

    // Écran : mois demandé, légende chiffrée, jour sélectionné, liens de modification et de publication.
    $url = route('social.manage.planning', ['slug' => $page->slug, 'mois' => $m->format('Y-m'), 'jour' => $d10->toDateString()]);
    $this->actingAs($owner, 'member')->get($url)->assertOk()
        ->assertSee($m->translatedFormat('F Y'))->assertSee('Publiée hors planning (1)')->assertSee('Échec (1)')
        ->assertSee('Proposition assistant')->assertSee('Atelier couture mardi')->assertDontSee('Publication d’une autre page')
        ->assertSee('modifier=' . $p2->id, false)->assertSee('/publications/', false)->assertSee('+ Programmer ce jour');
    // Jour passé : pas de « Programmer ce jour ».
    $this->actingAs($owner, 'member')->get(route('social.manage.planning', ['slug' => $page->slug, 'jour' => now()->subDay()->toDateString(), 'mois' => now()->subDay()->format('Y-m')]))
        ->assertOk()->assertDontSee('+ Programmer ce jour');
    // « Programmer ce jour » : la date du formulaire est pré-remplie à 9 h.
    $this->actingAs($owner, 'member')->get(route('social.manage.planning', ['slug' => $page->slug, 'date' => $m->copy()->day(25)->toDateString()]))
        ->assertOk()->assertSee('value="' . $m->copy()->day(25)->format('Y-m-d') . 'T09:00"', false);
});

it('borne le mois demandé et la date pré-remplie', function () {
    $now = now()->startOfMonth();
    expect(EditorialService::monthFrom('2020-01')->toDateString())->toBe($now->toDateString())
        ->and(EditorialService::monthFrom('n\'importe quoi')->toDateString())->toBe($now->toDateString())
        ->and(EditorialService::monthFrom($now->copy()->addMonths(3)->format('Y-m'))->toDateString())->toBe($now->copy()->addMonths(3)->toDateString())
        ->and(EditorialService::prefillFor(now()->subDays(2)->toDateString()))->toBeNull()
        ->and(EditorialService::prefillFor(now()->addDays(400)->toDateString()))->toBeNull()
        ->and(EditorialService::prefillFor('2027-13-45'))->toBeNull()
        ->and(EditorialService::prefillFor(now()->addDays(3)->toDateString()))->toBe(now()->addDays(3)->format('Y-m-d') . 'T09:00');
});

it('affiche le calendrier dans le planning du back-office d’une mutuelle', function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    $m = now()->addMonth()->startOfMonth();
    app(EditorialService::class)->schedule($this->mutual->fresh(), ['body' => 'Assemblée générale annuelle', 'publish_at' => $m->copy()->day(5)->setTime(10, 0)], 'manual', null, 'Admin');
    $h = $this->host . '/reseau-social/planning?mois=' . $m->format('Y-m') . '&jour=' . $m->copy()->day(5)->toDateString();
    asAdmin()->get($h)->assertOk()->assertSee('Calendrier éditorial')->assertSee('Programmée (1)')->assertSee('Assemblée générale annuelle');
});
