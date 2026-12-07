<?php

/*
 * Phase 7, lot I1 (VERSION 2027.01.02) : API des organisations par jetons. Émission par l'administrateur,
 * jeton affiché une fois et stocké en empreinte, portées par type, révocation, expiration, organisation
 * suspendue, limite de 60 requêtes par minute, description OpenAPI cohérente avec les routes.
 */

use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationApiToken;
use App\Models\Organization\OrganizationMembership;
use App\Support\OrganizationApi;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

function apiPerson(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['email' => $email, 'first_name' => 'Api', 'last_name' => 'Test', 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a;
}

function apiAs(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($a->fresh(), 'org')->withSession(['org_mfa_passed' => true]);
}

function apiCall(string $path, ?string $token): \Illuminate\Testing\TestResponse
{
    app('auth')->forgetGuards();

    return test()->withHeaders($token ? ['Authorization' => 'Bearer ' . $token] : [])->getJson(rtrim((string) config('app.url'), '/') . '/api/org/v1' . $path);
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
    $this->fed = Organization::create(['type' => 'federation', 'name' => 'Fédération API', 'status' => 'active']);
    $this->partner = Organization::create(['type' => 'partner', 'name' => 'Partenaire API', 'status' => 'active']);
    app(\App\Services\Partner\PartnerProgramService::class)->enable($this->partner, 'Essai');
});

it('émet un jeton par l’administrateur, affiché une fois, limité aux portées du type d’organisation', function () {
    $c = $this->c;
    $admin = apiPerson($this->fed, 'admin@fed-api.test', 'admin');
    $analyst = apiPerson($this->fed, 'analyste@fed-api.test', 'analyst');
    apiAs($analyst)->get($c . '/espace-organisation/api')->assertForbidden();
    apiAs($admin)->post($c . '/espace-organisation/api', ['name' => 'Tableur', 'scopes' => ['employer.contracts'], 'days' => 90])->assertSessionHas('error');
    apiAs($admin)->post($c . '/espace-organisation/api', ['name' => 'Tableur', 'scopes' => ['federation.indicators', 'partner.commissions'], 'days' => 7])->assertSessionHas('error');
    apiAs($admin)->post($c . '/espace-organisation/api', ['name' => 'Tableur', 'scopes' => ['federation.indicators', 'partner.commissions'], 'days' => 90])->assertSessionHas('api_token');
    $plain = session('api_token');
    $t = OrganizationApiToken::firstOrFail();
    expect($plain)->toStartWith('mxo_')->and($t->scopes)->toBe(['federation.indicators'])
        ->and($t->token_hash)->toBe(hash('sha256', $plain))
        ->and(DB::connection('central')->table('organization_api_tokens')->where('token_hash', 'like', '%' . substr($plain, 4, 20) . '%')->exists())->toBeFalse();
    apiAs($admin)->get($c . '/espace-organisation/api')->assertOk()->assertSee($plain);                  // affiché une fois…
    apiAs($admin)->get($c . '/espace-organisation/api')->assertOk()->assertSee($t->prefix)->assertDontSee($plain);   // …puis plus jamais

    // Appels.
    apiCall('/organisation', null)->assertStatus(401)->assertJson(['error' => 'unauthenticated']);
    apiCall('/organisation', 'mxo_inconnu')->assertStatus(401);
    apiCall('/organisation', $plain)->assertOk()->assertJson(['organization' => ['name' => 'Fédération API', 'type' => 'federation']]);
    expect($t->fresh()->last_used_at)->not->toBeNull();
    apiCall('/federation/indicators', $plain)->assertOk()->assertJsonStructure(['year', 'totals', 'mutuals', 'threshold']);
    apiCall('/partner/commissions', $plain)->assertStatus(403)->assertJson(['error' => 'insufficient_scope']);

    // Organisation suspendue, jeton expiré, jeton révoqué.
    $this->fed->update(['status' => 'suspended']);
    apiCall('/organisation', $plain)->assertStatus(401);
    $this->fed->update(['status' => 'active']);
    $t->update(['expires_at' => now()->subMinute()]);
    apiCall('/organisation', $plain)->assertStatus(401);
    $t->update(['expires_at' => now()->addDay()]);
    apiAs($admin)->post($c . '/espace-organisation/api/' . $t->id . '/revoquer')->assertSessionHas('success');
    apiCall('/organisation', $plain)->assertStatus(401);
    expect($t->fresh()->revoked_at)->not->toBeNull();
});

it('donne au partenaire ses données sans identité, applique la limite de débit et laisse l’équipe révoquer', function () {
    $c = $this->c;
    [$t, $plain] = app(\App\Services\Organization\OrganizationApiService::class)->issue($this->partner, 'Outil', ['partner.summary', 'partner.commissions'], 30, null, 'Essai');
    $s = apiCall('/partner/summary', $plain)->assertOk();
    expect($s->json('code'))->toStartWith('MX')->and($s->json('stats.visits_all'))->toBe(0);
    apiCall('/partner/commissions', $plain)->assertOk()->assertJsonStructure(['wallet', 'commissions', 'payments']);
    apiCall('/federation/indicators', $plain)->assertStatus(403);

    // Hors domaine principal : inconnu.
    $this->withHeaders(['Authorization' => 'Bearer ' . $plain])->getJson('http://autre-domaine.test/api/org/v1/organisation')->assertNotFound();

    // 60 requêtes par minute et par jeton.
    for ($i = 0; $i < 58; $i++) {
        apiCall('/organisation', $plain);
    }
    apiCall('/organisation', $plain)->assertStatus(429)->assertJson(['error' => 'too_many_requests']);

    // L'équipe révoque (super-admin / admin ARAILD) ; le modérateur ne peut pas.
    $net = function (string $role) {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate($role, 'network');
        $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
        $u->assignRole($role);

        return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
    };
    $net('moderator')->post($c . '/reseau/organisations/jetons/' . $t->id . '/revoquer')->assertForbidden();
    $net('araild_admin')->get($c . '/reseau/organisations/' . $this->partner->id)->assertOk()->assertSee($t->prefix);
    $net('araild_admin')->post($c . '/reseau/organisations/jetons/' . $t->id . '/revoquer')->assertSessionHas('success');
    expect($t->fresh()->revoked_at)->not->toBeNull();
});

it('publie une description OpenAPI cohérente avec les routes protégées et une page développeurs', function () {
    $spec = $this->getJson($this->c . '/api/org/v1/openapi.json')->assertOk()->json();
    expect($spec['openapi'])->toBe('3.1.0')->and(count($spec['paths']))->toBe(count(OrganizationApi::ROUTES));
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'orgapi.'));
    $protected = $routes->filter(fn ($r) => in_array(\App\Http\Middleware\OrganizationApiAuth::class, $r->gatherMiddleware(), true))->map(fn ($r) => $r->getName())->values()->all();
    expect(array_diff($protected, array_keys(OrganizationApi::ROUTES)))->toBe([])->and(array_diff(array_keys(OrganizationApi::ROUTES), $protected))->toBe([]);
    foreach (OrganizationApi::ROUTES as $name => $scope) {
        expect($routes->first(fn ($r) => $r->getName() === $name)->methods())->toBe(['GET', 'HEAD']);   // lecture seule
    }
    $this->get($this->c . '/developpeurs/api')->assertOk()->assertSee('/federation/indicators')->assertSee('Authorization: Bearer', false);
});
