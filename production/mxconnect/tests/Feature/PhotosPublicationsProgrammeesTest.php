<?php

/*
 * Lot N5 (2027-01-08) : photos des publications programmées. Envoi par une personne (planning d'une page de
 * membre ou du back-office), ou adresses https proposées par un assistant (téléchargées avec la protection
 * anti-SSRF). Photos supprimées si la publication est refusée, annulée ou en échec ; reprises telles quelles
 * à la publication.
 */

use App\Models\Central\Country;
use App\Models\Social\MutualProfile;
use App\Models\Social\PostMedia;
use App\Models\Social\ScheduledPost;
use App\Models\Social\ScheduledPostMedia;
use App\Services\Social\EditorialService;
use App\Services\Social\LinkPreviewService;
use App\Services\Social\RemoteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('social');
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function n5Png(): string
{
    $im = imagecreatetruecolor(40, 30);
    imagefill($im, 0, 0, imagecolorallocate($im, 46, 158, 79));
    ob_start();
    imagepng($im);
    imagedestroy($im);

    return (string) ob_get_clean();
}

/** Assistant simulé : seules les adresses connues renvoient une image. */
function n5FakeRemote(array $known): void
{
    app()->instance(RemoteImage::class, new class($known) extends RemoteImage {
        public function __construct(private array $known) {}

        public function fetch(string $url): ?string
        {
            return $this->known[$url] ?? null;
        }
    });
}

function n5Files(): int
{
    return count(Storage::disk('social')->allFiles());
}

it('ajoute, retire et publie les photos d’une publication programmée par une personne', function () {
    $owner = account('Photo');
    $page = memberPage($owner);
    $store = route('social.manage.planning.store', $page->slug);
    $at = now()->addDays(2)->setTime(9, 0);
    $base = ['body' => 'Journée de salubrité dans le quartier.', 'publish_at' => $at->format('Y-m-d\TH:i'), 'visibility' => 'public', 'medical_ack' => '1'];
    $img = fn (string $n) => UploadedFile::fake()->image($n, 800, 600);

    // Plus de 4 photos : refusé, aucun fichier gardé.
    $this->actingAs($owner, 'member')->post($store, $base + ['images' => [$img('1.jpg'), $img('2.jpg'), $img('3.jpg'), $img('4.jpg'), $img('5.jpg')]])->assertSessionHasErrors('images');
    // Un faux fichier image (texte renommé) : refusé, rien n'est gardé.
    $this->actingAs($owner, 'member')->post($store, $base + ['images' => [$img('a.jpg'), UploadedFile::fake()->createWithContent('b.jpg', 'pas une image')]])->assertSessionHas('error');
    expect(ScheduledPost::count())->toBe(0)->and(n5Files())->toBe(0);

    // Deux photos : ré-encodées (miniature comprise), visibles dans le planning.
    $this->actingAs($owner, 'member')->post($store, $base + ['images' => [$img('a.jpg'), $img('b.png')]])->assertSessionHas('ok');
    $sp = ScheduledPost::sole();
    expect($sp->media()->count())->toBe(2)->and(n5Files())->toBe(4);
    $first = $sp->media()->first();
    $this->actingAs($owner, 'member')->get(route('social.manage.planning', $page->slug))->assertOk()->assertSee($first->thumb_path);

    // Correction : retirer une photo, en ajouter une autre.
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.update', [$page->slug, $sp->id]),
        ['body' => $base['body'], 'publish_at' => $base['publish_at'], 'medical_ack' => '1', 'remove_media' => [$first->id], 'images' => [$img('c.webp')]])->assertSessionHas('ok');
    expect($sp->media()->count())->toBe(2)->and($sp->media()->pluck('id')->all())->not->toContain($first->id)
        ->and(Storage::disk('social')->exists($first->path))->toBeFalse()->and(n5Files())->toBe(4);
    // Correction qui dépasserait 4 photos : refusée, rien ne change.
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.update', [$page->slug, $sp->id]),
        ['body' => $base['body'], 'publish_at' => $base['publish_at'], 'medical_ack' => '1', 'images' => [$img('d.jpg'), $img('e.jpg'), $img('f.jpg')]])->assertSessionHas('error');
    expect($sp->media()->count())->toBe(2)->and(n5Files())->toBe(4);

    // Publication : les photos deviennent celles de la publication (mêmes fichiers).
    $paths = $sp->media()->pluck('path')->all();
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(1);
    $post = $sp->fresh()->post_id;
    expect(PostMedia::where('post_id', $post)->orderBy('position')->pluck('path')->all())->toBe($paths)
        ->and(ScheduledPostMedia::count())->toBe(0)->and(n5Files())->toBe(4);
    $this->get(route('social.post', $post))->assertOk()->assertSee($paths[0]);
});

it('accepte les photos d’un assistant par adresse https et les supprime au refus ou à l’annulation', function () {
    $owner = account('Assist');
    $owner->forceFill(['created_at' => now()->subDays(30)])->save();
    $page = memberPage($owner->fresh());
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.tokens.store', $page->slug), ['name' => 'ChatGPT', 'days' => 30, 'requires_review' => '1'])->assertSessionHas('page_token');
    $auth = ['Authorization' => 'Bearer ' . session('page_token')];
    $api = rtrim((string) config('app.url'), '/') . '/api/page/v1';
    n5FakeRemote(['https://images.exemple.org/affiche.png' => n5Png(), 'https://images.exemple.org/texte.png' => 'pas une image']);
    $at = now()->addDays(3)->setTime(10, 0)->toIso8601String();

    // REST : une adresse valable → photo rangée, rendue dans la réponse.
    $r = $this->withHeaders($auth)->postJson($api . '/scheduled-posts', ['body' => 'Affiche de la journée portes ouvertes.', 'publish_at' => $at,
        'image_urls' => ['https://images.exemple.org/affiche.png']])->assertCreated()->assertJsonPath('status', 'proposed')->assertJsonCount(1, 'images');
    $sp = ScheduledPost::findOrFail($r->json('id'));
    expect($sp->media()->sole()->source)->toBe('url')->and(n5Files())->toBe(2);

    // Une adresse refusée (contenu non image, inconnue, http) : 422 et aucun fichier ajouté, même avec une bonne adresse avant.
    foreach (['https://images.exemple.org/texte.png', 'https://images.exemple.org/absente.png'] as $bad) {
        $this->withHeaders($auth)->postJson($api . '/scheduled-posts', ['body' => 'Essai.', 'publish_at' => $at,
            'image_urls' => ['https://images.exemple.org/affiche.png', $bad]])->assertStatus(422)->assertJsonPath('error', 'refused');
    }
    $this->withHeaders($auth)->postJson($api . '/scheduled-posts', ['body' => 'Essai.', 'publish_at' => $at,
        'image_urls' => array_fill(0, 5, 'https://images.exemple.org/affiche.png')])->assertStatus(422);
    expect(ScheduledPost::count())->toBe(1)->and(n5Files())->toBe(2);

    // MCP (Claude) : paramètre « images ».
    $mcp = $this->withHeaders($auth)->postJson($api . '/mcp', ['jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => ['name' => 'planifier_publication',
        'arguments' => ['texte' => 'Merci aux bénévoles !', 'date_heure' => $at, 'images' => ['https://images.exemple.org/affiche.png']]]])->assertOk();
    expect($mcp->json('result.isError'))->toBeFalse()->and($mcp->json('result.structuredContent.images'))->toHaveCount(1);
    $sp2 = ScheduledPost::findOrFail($mcp->json('result.structuredContent.id'));
    expect(n5Files())->toBe(4);
    $tools = $this->withHeaders($auth)->postJson($api . '/mcp', ['jsonrpc' => '2.0', 'id' => 8, 'method' => 'tools/list'])->json('result.tools');
    expect(collect($tools)->firstWhere('name', 'planifier_publication')['inputSchema']['properties'])->toHaveKey('images');
    $this->getJson($api . '/openapi.json')->assertOk()->assertJsonPath('paths./scheduled-posts.post.requestBody.content.application/json.schema.properties.image_urls.maxItems', 4);

    // Refus et annulation : photos supprimées (fichiers et lignes).
    $this->actingAs($owner, 'member')->post(route('social.manage.planning.reject', [$page->slug, $sp->id]), ['note' => 'Photo floue, merci d’en proposer une autre.'])->assertSessionHas('ok');
    $this->withHeaders($auth)->deleteJson($api . '/scheduled-posts/' . $sp2->id)->assertOk();
    expect(ScheduledPostMedia::count())->toBe(0)->and(n5Files())->toBe(0);
});

it('protège le téléchargement des photos : https et adresses publiques seulement', function () {
    $real = new RemoteImage(app(LinkPreviewService::class));
    expect($real->fetch('http://images.exemple.org/a.png'))->toBeNull()
        ->and($real->fetch('https://127.0.0.1/a.png'))->toBeNull()
        ->and($real->fetch('https://10.0.0.5/a.png'))->toBeNull()
        ->and($real->fetch('https://user:pass@images.exemple.org/a.png'))->toBeNull()
        ->and($real->fetch('file:///etc/passwd'))->toBeNull();
});

it('ajoute des photos depuis le planning du back-office d’une mutuelle', function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    $h = $this->host . '/reseau-social/planning';
    $at = now()->addDays(2)->setTime(8, 30);

    asAdmin()->post($h, ['body' => 'Campagne d’adhésion : venez nous rencontrer.', 'publish_at' => $at->format('Y-m-d\TH:i'), 'visibility' => 'public',
        'medical_ack' => '1', 'images' => [UploadedFile::fake()->image('affiche.jpg', 1200, 800)]])->assertRedirect();
    $sp = ScheduledPost::where('mutual_id', $this->mutual->id)->sole();
    expect($sp->media()->count())->toBe(1);
    asAdmin()->get($h)->assertOk()->assertSee($sp->media()->first()->thumb_path);
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(1)
        ->and(PostMedia::where('post_id', $sp->fresh()->post_id)->count())->toBe(1);
});
