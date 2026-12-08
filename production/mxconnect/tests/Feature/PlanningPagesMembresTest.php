<?php

/*
 * Lot N4 (2027-01-07) : planning éditorial des PAGES CRÉÉES PAR LES MEMBRES (associations…), avec jetons pour
 * Claude / ChatGPT. Même service que le planning des mutuelles (lot N3) ; responsable = compte gestionnaire ;
 * anti-spam des pages de membres.
 */

use App\Models\Central\Country;
use App\Models\Social\PageAdmin;
use App\Models\Social\PageApiToken;
use App\Models\Social\Post;
use App\Models\Social\ScheduledPost;
use App\Models\Social\SocialNotification;
use App\Models\Social\SocialSetting;
use App\Services\Social\EditorialService;

beforeEach(function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
});

function n4Api(string $path = ''): string
{
    return rtrim((string) config('app.url'), '/') . '/api/page/v1' . $path;
}

/** Compte créé il y a 30 jours (les liens sont permis). */
function n4Older(string $name)
{
    $a = account($name);
    $a->forceFill(['created_at' => now()->subDays(30)])->save();

    return $a->fresh();
}

it('programme, fait valider et publie au nom d’une page de membre ; jetons réservés aux administrateurs', function () {
    $owner = n4Older('Proprio');
    $editor = n4Older('Editrice');
    $stranger = n4Older('Passant');
    $page = memberPage($owner);
    PageAdmin::create(['mutual_id' => $page->id, 'public_account_id' => $editor->id, 'role' => 'editor']);
    $url = route('social.manage.planning', $page->slug);

    // Accès : un passant est refusé ; une mutuelle gérée sur MX-CONNECT garde son planning dans le back-office.
    $this->actingAs($stranger, 'member')->get($url)->assertForbidden();
    $mutual = mutualPage();
    PageAdmin::create(['mutual_id' => $mutual->id, 'public_account_id' => $editor->id, 'role' => 'admin']);
    $this->actingAs($editor, 'member')->get(route('social.manage.planning', $mutual->slug))->assertNotFound();

    // L'éditeur voit le planning, pas les jetons ; il ne peut pas en créer.
    $this->actingAs($editor, 'member')->get($url)->assertOk()->assertSee('Planning éditorial')->assertDontSee('Assistants autorisés (jetons)');
    $this->actingAs($editor, 'member')->post(route('social.manage.planning.tokens.store', $page->slug), ['name' => 'Essai', 'days' => 30, 'requires_review' => '1'])->assertForbidden();

    // Le propriétaire crée un jeton (affiché une fois, empreinte seule en base, créateur noté).
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.tokens.store', $page->slug), ['name' => 'Claude association', 'days' => 90, 'requires_review' => '1'])
        ->assertRedirect($url)->assertSessionHas('page_token');
    $plain = session('page_token');
    $tok = PageApiToken::sole();
    expect($tok->token_hash)->toBe(hash('sha256', $plain))->and($tok->created_by_account_id)->toBe($owner->id);
    $this->actingAs($owner, 'member')->get($url)->assertOk()->assertSee($plain)->assertSee('/api/page/v1/mcp/' . $plain);
    $this->actingAs($owner, 'member')->get($url)->assertOk()->assertDontSee($plain);

    // L'assistant (REST) : page de membre, proposition « À valider », gestionnaires prévenus.
    $auth = ['Authorization' => 'Bearer ' . $plain];
    $this->withHeaders($auth)->getJson(n4Api('/page'))->assertOk()->assertJsonPath('page.kind', 'member_page')->assertJsonPath('page.name', $page->name);
    $at = now()->addDays(2)->setTime(9, 0);
    $r = $this->withHeaders($auth)->postJson(n4Api('/scheduled-posts'), ['body' => 'Collecte de vêtements samedi au quartier. Venez nombreux !', 'publish_at' => $at->toIso8601String()])
        ->assertCreated()->assertJsonPath('status', 'proposed');
    $sp = ScheduledPost::findOrFail($r->json('id'));
    expect($sp->account_id)->toBe($owner->id)
        ->and(SocialNotification::where('public_account_id', $editor->id)->where('url', parse_url($url, PHP_URL_PATH))->count())->toBe(1);

    // Rien avant validation ; validation par l'éditeur avec la confirmation « aucune donnée médicale ».
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(0);
    $this->actingAs($editor, 'member')->get($url)->assertOk()->assertSee('Collecte de vêtements samedi')->assertSee('Rédigé avec l’aide de l’IA');
    $this->actingAs($editor, 'member')->post(route('social.manage.planning.approve', [$page->slug, $sp->id]), [])->assertSessionHasErrors('medical_ack');
    $this->actingAs($editor, 'member')->post(route('social.manage.planning.approve', [$page->slug, $sp->id]), ['medical_ack' => '1'])->assertRedirect($url);
    expect($sp->fresh()->status)->toBe('approved')->and($sp->fresh()->decided_by_account_id)->toBe($editor->id);

    // Publication à l'heure, au nom de la page, sous la responsabilité de l'éditrice, avec la mention IA.
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(1);
    $post = Post::findOrFail($sp->fresh()->post_id);
    expect($post->mutual_id)->toBe($page->id)->and($post->posted_by_account_id)->toBe($editor->id)
        ->and((bool) $post->ai_assisted)->toBeTrue()->and($post->public_account_id)->toBeNull();
    $this->get(route('social.post', $post->id))->assertOk()->assertSee('Rédigé avec l’aide de l’IA');

    // Saisie directe par l'éditrice, puis l'éditrice quitte la page : la publication ne part pas.
    $at2 = now()->addDays(3)->setTime(10, 0);
    $this->actingAs($editor, 'member')->post(route('social.manage.planning.store', $page->slug),
        ['body' => 'Réunion des bénévoles mardi.', 'publish_at' => $at2->format('Y-m-d\TH:i'), 'visibility' => 'public', 'medical_ack' => '1'])->assertRedirect($url);
    $manual = ScheduledPost::where('source', 'manual')->sole();
    expect($manual->status)->toBe('approved')->and($manual->account_id)->toBe($editor->id)->and($manual->ai_assisted)->toBeFalse();
    PageAdmin::where('mutual_id', $page->id)->where('public_account_id', $editor->id)->delete();
    expect(app(EditorialService::class)->publishDue(20, $at2->copy()->addMinute()))->toBe(0)
        ->and($manual->fresh()->status)->toBe('failed')->and($manual->fresh()->error)->toContain('ne gère plus la page');
    $this->actingAs($editor, 'member')->get($url)->assertForbidden();

    // Un jeton cesse de fonctionner quand son créateur n'administre plus la page.
    $admin2 = n4Older('Admin');
    PageAdmin::create(['mutual_id' => $page->id, 'public_account_id' => $admin2->id, 'role' => 'admin']);
    $this->actingAs($admin2, 'member')->post(route('social.manage.planning.tokens.store', $page->slug), ['name' => 'ChatGPT', 'days' => 30, 'requires_review' => '1'])->assertSessionHas('page_token');
    $plain2 = session('page_token');
    $this->withHeaders(['Authorization' => 'Bearer ' . $plain2])->getJson(n4Api('/page'))->assertOk();
    PageAdmin::where('mutual_id', $page->id)->where('public_account_id', $admin2->id)->delete();
    $this->withHeaders(['Authorization' => 'Bearer ' . $plain2])->getJson(n4Api('/page'))->assertUnauthorized();

    // Révocation par le propriétaire.
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.tokens.revoke', [$page->slug, $tok->id]))->assertRedirect();
    $this->withHeaders($auth)->getJson(n4Api('/page'))->assertUnauthorized();
    // « Mes pages » propose l'accès au planning.
    $this->actingAs($owner, 'member')->get(route('social.pages.mine'))->assertOk()->assertSee($url, false);
});

it('applique l’anti-spam des pages de membres : liens des comptes récents, publications par jour', function () {
    $recent = account('Nouveau');            // compte créé aujourd'hui
    $page = memberPage($recent);
    $store = route('social.manage.planning.store', $page->slug);
    $day = now()->addDays(4)->setTime(8, 0);
    $data = fn (string $body, $at) => ['body' => $body, 'publish_at' => $at->format('Y-m-d\TH:i'), 'visibility' => 'public', 'medical_ack' => '1'];

    $this->actingAs($recent, 'member')->post($store, $data('Notre site : https://exemple.org/agenda', $day))->assertSessionHas('error');
    expect(ScheduledPost::count())->toBe(0);
    $this->actingAs($recent, 'member')->post($store, $data('Assemblée générale samedi.', $day))->assertSessionHas('ok');

    // Au plus N publications programmées par page et par jour de publication.
    SocialSetting::put('spam_posts_per_day', 2);
    $this->actingAs($recent, 'member')->post($store, $data('Deuxième annonce du jour.', $day->copy()->addHour()))->assertSessionHas('ok');
    $this->actingAs($recent, 'member')->post($store, $data('Troisième annonce du jour.', $day->copy()->addHours(2)))->assertSessionHas('error');
    $this->actingAs($recent, 'member')->post($store, $data('Annonce du lendemain.', $day->copy()->addDay()))->assertSessionHas('ok');
    expect(ScheduledPost::where('mutual_id', $page->id)->count())->toBe(3);
    $this->actingAs($recent, 'member')->get(route('social.manage.planning', $page->slug))->assertOk()->assertSee('Au plus 2 publications programmées par jour pour une page.');

    // Page suspendue par la modération : le jeton ne fonctionne plus et rien n'est publié.
    $this->actingAs($recent, 'member')->post(route('social.manage.planning.tokens.store', $page->slug), ['name' => 'Claude', 'days' => 30, 'requires_review' => '1'])->assertSessionHas('page_token');
    $plain = session('page_token');
    $page->forceFill(['status' => 'suspended'])->save();
    $this->withHeaders(['Authorization' => 'Bearer ' . $plain])->getJson(n4Api('/page'))->assertUnauthorized();
    expect(app(EditorialService::class)->publishDue(20, $day->copy()->addDays(2)))->toBe(0)
        ->and(ScheduledPost::where('status', 'failed')->count())->toBe(3);
    SocialSetting::put('spam_posts_per_day', 0);
});
