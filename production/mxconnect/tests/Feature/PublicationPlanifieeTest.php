<?php

/*
 * Lot N3 (2027-01-05) : planning éditorial des pages et publication par un assistant (ChatGPT par l'API REST,
 * Claude par le serveur MCP). Jeton limité à une page, validation humaine par défaut, publication à l'heure prévue.
 */

use App\Models\Central\Country;
use App\Models\Social\PageApiToken;
use App\Models\Social\Post;
use App\Models\Social\ScheduledPost;
use App\Models\Social\MutualProfile;
use App\Services\Social\EditorialService;
use App\Support\PageApi;
use Illuminate\Support\Facades\Route;

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function papiUrl(string $path = ''): string
{
    return rtrim((string) config('app.url'), '/') . '/api/page/v1' . $path;
}

it('programme, fait valider et publie à l’heure ; jeton limité à sa page, révocable', function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    staffUser('auditeur@equipe.test', ['auditor']);
    tenancy()->end();
    $h = $this->host . '/reseau-social/planning';

    as_('auditeur@equipe.test')->get($h)->assertForbidden();
    // Jeton : sans relecture seulement avec l'engagement ; avec relecture par défaut.
    asAdmin()->post($h . '/jetons', ['name' => 'Claude direct', 'days' => 90, 'requires_review' => '0'])->assertSessionHas('error');
    asAdmin()->post($h . '/jetons', ['name' => 'Claude communication', 'days' => 90, 'requires_review' => '1'])->assertRedirect()->assertSessionHas('page_token');
    $plain = session('page_token');
    expect($plain)->toStartWith('mxp_')->and(PageApiToken::sole()->token_hash)->toBe(hash('sha256', $plain));
    asAdmin()->get($h)->assertOk()->assertSee($plain)->assertSee('/api/page/v1/openapi.json');   // affiché une fois, avec le mode d'emploi
    asAdmin()->get($h)->assertOk()->assertDontSee($plain);   // puis plus jamais

    // ChatGPT (REST) : sans jeton 401 ; date passée refusée ; proposition « À valider ».
    $this->getJson(papiUrl('/page'))->assertUnauthorized();
    $auth = ['Authorization' => 'Bearer ' . $plain];
    $this->withHeaders($auth)->getJson(papiUrl('/page'))->assertOk()->assertJsonPath('page.name', $this->mutual->name);
    $this->withHeaders($auth)->postJson(papiUrl('/scheduled-posts'), ['body' => 'Trop tard', 'publish_at' => now()->subHour()->toIso8601String()])->assertStatus(422);
    $at = now()->addDays(2)->setTime(9, 0);
    $r = $this->withHeaders($auth)->postJson(papiUrl('/scheduled-posts'), ['body' => "Journée de sensibilisation samedi.\nVenez nombreux !", 'publish_at' => $at->toIso8601String()])
        ->assertCreated()->assertJsonPath('status', 'proposed')->assertJsonPath('ai_assisted', true);
    $sp = ScheduledPost::findOrFail($r->json('id'));

    // Rien n'est publié tant que la mutuelle n'a pas validé.
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(0);
    asAdmin()->get($h)->assertOk()->assertSee('Journée de sensibilisation samedi.')->assertSee('Rédigé avec l’aide de l’IA');
    asAdmin()->post($h . '/' . $sp->id . '/valider', [])->assertSessionHasErrors('medical_ack');
    asAdmin()->post($h . '/' . $sp->id . '/valider', ['medical_ack' => '1'])->assertRedirect();
    expect($sp->fresh()->status)->toBe('approved');
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->subMinute()))->toBe(0);   // pas encore l'heure
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addMinute()))->toBe(1);
    $sp->refresh();
    $post = Post::findOrFail($sp->post_id);
    expect($sp->status)->toBe('published')->and($post->mutual_id)->toBe($this->mutual->id)->and($post->status)->toBe('published')
        ->and((bool) $post->ai_assisted)->toBeTrue()->and($post->body)->toContain('Venez nombreux');
    expect(app(EditorialService::class)->publishDue(20, $at->copy()->addHour()))->toBe(0);   // une seule fois
    $this->get(rtrim((string) config('app.url'), '/') . '/publications/' . $post->id)->assertOk()->assertSee('Rédigé avec l’aide de l’IA');

    // Refus motivé, annulation, page étrangère introuvable.
    $p2 = $this->withHeaders($auth)->postJson(papiUrl('/scheduled-posts'), ['body' => 'Brouillon à revoir', 'publish_at' => now()->addDay()->toIso8601String()])->json('id');
    asAdmin()->post($h . '/' . $p2 . '/refuser', ['note' => 'non'])->assertSessionHas('error');
    asAdmin()->post($h . '/' . $p2 . '/refuser', ['note' => 'Ton à revoir'])->assertRedirect();
    $this->withHeaders($auth)->getJson(papiUrl('/scheduled-posts?status=rejected'))->assertOk()->assertJsonPath('data.0.decision_note', 'Ton à revoir');
    $this->country = Country::where('active', true)->firstOrFail();
    $foreign = ScheduledPost::create(['mutual_id' => mutualPage()->id, 'source' => 'manual', 'body' => 'Autre page', 'publish_at' => now()->addDay(), 'status' => 'approved']);
    $this->withHeaders($auth)->deleteJson(papiUrl('/scheduled-posts/' . $foreign->id))->assertNotFound();
    asAdmin()->post($h . '/' . $foreign->id . '/annuler')->assertNotFound();
    expect($foreign->fresh()->status)->toBe('approved');

    // Saisie humaine directe : « Programmée », sans mention IA.
    asAdmin()->post($h, ['body' => 'Assemblée générale le 30.', 'publish_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'visibility' => 'public', 'medical_ack' => '1'])->assertRedirect();
    $manual = ScheduledPost::where('source', 'manual')->where('mutual_id', $this->mutual->id)->sole();
    expect($manual->status)->toBe('approved')->and($manual->ai_assisted)->toBeFalse();

    // Révocation : l'assistant n'a plus accès.
    asAdmin()->post($h . '/jetons/' . PageApiToken::sole()->id . '/revoquer')->assertRedirect();
    $this->withHeaders($auth)->getJson(papiUrl('/page'))->assertUnauthorized();
});

it('sert un serveur MCP pour Claude et une description OpenAPI cohérente pour ChatGPT', function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
    $page = mutualPage();
    [, $plain] = app(EditorialService::class)->issueToken($page, 'Claude', 30, true, 'Admin');
    $mcp = fn (array $msg, ?string $url = null) => $this->withHeaders(['Authorization' => 'Bearer ' . $plain, 'Accept' => 'application/json, text/event-stream'])
        ->postJson($url ?? papiUrl('/mcp'), $msg);

    $init = $mcp(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => new stdClass(), 'clientInfo' => ['name' => 'test', 'version' => '1']]])
        ->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18')->assertJsonPath('result.serverInfo.name', 'mx-connect-page');
    expect($init->json('result.capabilities.tools'))->toBeArray();
    $mcp(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
    $tools = collect($mcp(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])->assertOk()->json('result.tools'))->pluck('name')->all();
    expect($tools)->toBe(['informations_page', 'lister_planning', 'planifier_publication', 'annuler_publication']);

    $r = $mcp(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'planifier_publication',
        'arguments' => ['texte' => 'Rappel : permanence le mardi.', 'date_heure' => now()->addDay()->toIso8601String()]]])->assertOk();
    expect($r->json('result.isError'))->toBeFalse()->and($r->json('result.structuredContent.status'))->toBe('proposed');
    $err = $mcp(['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'planifier_publication', 'arguments' => ['texte' => '', 'date_heure' => 'demain']]])->assertOk();
    expect($err->json('result.isError'))->toBeTrue();
    $mcp(['jsonrpc' => '2.0', 'id' => 5, 'method' => 'outil/inconnu'])->assertOk()->assertJsonPath('error.code', -32601);
    $this->get(papiUrl('/mcp'), ['Authorization' => 'Bearer ' . $plain])->assertStatus(405);

    // Adresse avec le jeton (connecteur claude.ai sans en-tête) ; jeton inconnu refusé ; jamais sur un sous-domaine.
    $this->postJson(papiUrl('/mcp/' . $plain), ['jsonrpc' => '2.0', 'id' => 6, 'method' => 'ping'])->assertOk()->assertJsonPath('result', []);
    $this->postJson(papiUrl('/mcp/mxp_' . str_repeat('a', 40)), ['jsonrpc' => '2.0', 'id' => 7, 'method' => 'ping'])->assertUnauthorized();

    // Limite quotidienne des propositions d'un assistant.
    for ($i = 1; $i < EditorialService::API_PER_DAY; $i++) {
        $this->withHeaders(['Authorization' => 'Bearer ' . $plain])->postJson(papiUrl('/scheduled-posts'), ['body' => 'Message ' . $i, 'publish_at' => now()->addDays(1 + $i)->toIso8601String()])->assertCreated();
    }
    $this->withHeaders(['Authorization' => 'Bearer ' . $plain])->postJson(papiUrl('/scheduled-posts'), ['body' => 'De trop', 'publish_at' => now()->addDays(30)->toIso8601String()])->assertStatus(422);

    // OpenAPI : exactement les routes REST protégées, chacune avec un operationId ; toutes les routes classées.
    $spec = $this->getJson(papiUrl('/openapi.json'))->assertOk()->json();
    $ops = [];
    foreach ($spec['paths'] as $path => $methods) {
        foreach ($methods as $m => $op) {
            expect($op['operationId'] ?? null)->not->toBeNull();
            $ops[] = strtoupper($m) . ' ' . $path;
        }
    }
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'pageapi.') && ! str_starts_with((string) $r->getName(), 'pageapi.mcp') && $r->getName() !== 'pageapi.openapi');
    $declared = $routes->flatMap(fn ($r) => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->map(fn ($m) => $m . ' /' . preg_replace('#^api/page/v1#', '', $r->uri())))->map(fn ($x) => str_replace('//', '/', $x))->sort()->values()->all();
    expect(collect($ops)->sort()->values()->all())->toBe($declared);
    expect($routes->pluck('action.as')->merge(['pageapi.mcp', 'pageapi.mcp.key'])->sort()->values()->all())->toBe(collect(PageApi::ROUTES)->sort()->values()->all());
});
