<?php

/*
 * Phase 7, lot I2 (2027-01-06) : cloisonnement entre les espaces et garde-fous de sécurité.
 *  - une personne connectée à un espace n'entre dans AUCUN autre (membre, réseau, établissement, organisation) ;
 *  - un jeton d'API d'organisation n'ouvre pas l'API de publication d'une page, et inversement ;
 *  - en-têtes de sécurité présents ; exceptions CSRF limitées à la liste connue ;
 *  - connexions limitées par espace et par adresse e-mail (et non plus un compteur unique par IP).
 */

use App\Models\Central\CareProvider;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Services\Organization\OrganizationApiService;
use App\Services\Social\EditorialService;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

function isoSpaces(): array
{
    return [
        'membre' => ['/compte/parametres', '/compte/connexion'],
        'reseau' => ['/reseau/mutuelles', '/reseau/connexion'],
        'etablissement' => ['/espace-prestataire', '/espace-prestataire/connexion'],
        'organisation' => ['/espace-organisation', '/espace-organisation/connexion'],
    ];
}

it('ne laisse entrer une personne connectée dans aucun autre espace', function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $c = rtrim((string) config('app.url'), '/');
    $member = account('Awa');
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('super_admin', 'network');
    $net = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $net->assignRole('super_admin');
    $country = \App\Models\Central\Country::where('active', true)->firstOrFail();
    $cp = CareProvider::create(['name' => 'CSI Cloison', 'type' => 'pharmacy', 'country_id' => $country->id, 'locality' => 'Yaoundé', 'active' => true, 'registration_status' => 'approved']);
    $pro = proAccount('soignant.iso@test.cm', $cp->id);
    $org = Organization::create(['type' => 'federation', 'name' => 'Fédération Cloison', 'status' => 'active']);
    $oa = OrganizationAccount::create(['first_name' => 'Iso', 'last_name' => 'Org', 'email' => 'iso.org@test.cm', 'password' => 'Essai-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $oa->id, 'organization_id' => $org->id, 'role' => 'admin', 'active' => true]);

    $actors = [
        'membre' => fn () => $this->actingAs($member, 'member'),
        'reseau' => fn () => $this->actingAs($net, 'network')->withSession(['mfa_passed' => true]),
        'etablissement' => fn () => $this->actingAs($pro->fresh(), 'provider')->withSession(['provider_mfa_passed' => true]),
        'organisation' => fn () => $this->actingAs($oa->fresh(), 'org')->withSession(['org_mfa_passed' => true]),
    ];
    $checked = 0;
    foreach ($actors as $who => $as) {
        foreach (isoSpaces() as $space => [$home, $login]) {
            app('auth')->forgetGuards();
            $res = $as()->get($c . $home);
            if ($who === $space) {
                expect($res->status())->toBeLessThan(400, "$who dans son propre espace");
            } else {
                expect($res->isRedirect())->toBeTrue("$who ne doit pas entrer dans l'espace $space")
                    ->and((string) $res->headers->get('Location'))->toContain($login);
                $checked++;
            }
        }
    }
    expect($checked)->toBe(12);
});

it('cloisonne les jetons d’API et pose les en-têtes de sécurité', function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = \App\Models\Central\Country::where('active', true)->firstOrFail();
    $c = rtrim((string) config('app.url'), '/');
    $org = Organization::create(['type' => 'federation', 'name' => 'Fédération API', 'status' => 'active']);
    [, $orgToken] = app(OrganizationApiService::class)->issue($org, 'Essai', ['federation.indicators'], 30, null, 'Essai');
    [, $pageToken] = app(EditorialService::class)->issueToken(mutualPage(), 'Essai', 30, true, 'Admin');

    $this->withHeaders(['Authorization' => 'Bearer ' . $orgToken])->getJson($c . '/api/org/v1/organisation')->assertOk();
    $this->withHeaders(['Authorization' => 'Bearer ' . $orgToken])->getJson($c . '/api/page/v1/page')->assertUnauthorized();
    $this->withHeaders(['Authorization' => 'Bearer ' . $pageToken])->getJson($c . '/api/page/v1/page')->assertOk();
    $this->withHeaders(['Authorization' => 'Bearer ' . $pageToken])->getJson($c . '/api/org/v1/organisation')->assertUnauthorized();

    $h = $this->get($c . '/')->headers;
    expect($h->get('X-Frame-Options'))->toBe('DENY')->and($h->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($h->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')->and((string) $h->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
        ->and((string) $h->get('Permissions-Policy'))->toContain('camera=()');

    // Exceptions CSRF : seulement les points d'entrée sans session connus (notification CamPay, API adhérent, rappels d'agrégateur).
    $prop = new ReflectionProperty(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, 'neverVerify');
    expect(collect($prop->getValue())->sort()->values()->all())->toBe(['api/member/*', 'paiements/campay/notification', 'webhooks/paiement/*']);

    // Toute connexion par mot de passe est limitée (limiteur nommé par espace).
    $logins = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => in_array('POST', $r->methods(), true) && preg_match('#(^|/)connexion$#', $r->uri()));
    expect($logins->count())->toBeGreaterThanOrEqual(5);
    foreach ($logins as $r) {
        expect(collect($r->gatherMiddleware())->first(fn ($m) => str_starts_with((string) $m, 'throttle:')))->not->toBeNull($r->uri());
    }
});

it('limite les connexions par espace et par adresse e-mail, sans bloquer les collègues d’un même bureau', function () {
    $c = rtrim((string) config('app.url'), '/');
    $try = fn (string $path, string $email) => $this->post($c . $path, ['email' => $email, 'password' => 'mauvais-mot-de-passe']);
    for ($i = 0; $i < 5; $i++) {
        expect($try('/espace-organisation/connexion', 'a@bureau.cm')->status())->not->toBe(429);
    }
    expect($try('/espace-organisation/connexion', 'a@bureau.cm')->status())->toBe(429);          // la 6e tentative de la même personne
    expect($try('/espace-organisation/connexion', 'b@bureau.cm')->status())->not->toBe(429);     // une collègue, même IP
    expect($try('/espace-prestataire/connexion', 'a@bureau.cm')->status())->not->toBe(429);      // un autre espace
});
