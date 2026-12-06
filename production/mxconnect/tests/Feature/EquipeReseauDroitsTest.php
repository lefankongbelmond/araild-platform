<?php

/*
 * Écosystème, phase 2, lot S1 (2026-12-06) : matrice des droits de l'espace super-admin
 * (App\Support\NetworkAccess), équipe du réseau, mot de passe provisoire, page d'arrivée par rôle.
 */

use App\Models\Central\NetworkUser;
use App\Support\NetworkAccess;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

function netUser(string $role, array $attrs = []): NetworkUser
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate($role, 'network');
    $u = NetworkUser::factory()->create(array_merge(['mfa_enabled' => true], $attrs));
    $u->assignRole($role);

    return $u;
}

function asNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
});

it('classe chaque route de l’espace réseau dans la matrice des droits', function () {
    $missing = [];
    foreach (Route::getRoutes() as $r) {
        $name = (string) $r->getName();
        // Connexion et déconnexion : hors de l'espace protégé, volontairement.
        if (str_starts_with($name, 'network.') && ! in_array($name, ['network.login', 'network.logout'], true) && ! NetworkAccess::classified($name)) {
            $missing[] = $name;
        }
    }
    expect($missing)->toBe([]);
    // Toutes les routes « network.* » passent par le middleware de la matrice.
    foreach (Route::getRoutes() as $r) {
        if (str_starts_with((string) $r->getName(), 'network.') && ! in_array($r->getName(), ['network.login', 'network.logout'], true)) {
            expect($r->gatherMiddleware())->toContain(\App\Http\Middleware\NetworkRouteAccess::class);
        }
    }
});

it('applique les droits de chaque rôle à l’adresse, pas seulement au menu', function () {
    $c = $this->c;
    $mod = netUser('moderator');
    asNet($mod)->get($c . '/reseau/moderation')->assertOk();
    asNet($mod)->get($c . '/reseau/mutuelles')->assertForbidden();
    asNet($mod)->get($c . '/reseau/facturation')->assertForbidden();
    asNet($mod)->get($c . '/reseau/equipe')->assertForbidden();

    $com = netUser('commercial_admin');
    asNet($com)->get($c . '/reseau/facturation')->assertOk();
    asNet($com)->get($c . '/reseau/demandes-demo')->assertOk();
    asNet($com)->get($c . '/reseau/mutuelles')->assertForbidden();
    asNet($com)->post($c . '/reseau/configuration/devises', ['code' => 'ZZZ', 'name' => 'Test', 'symbol' => 'Z', 'decimals' => 0])->assertForbidden();

    $an = netUser('analyst');
    asNet($an)->get($c . '/reseau/consolidation')->assertOk();
    asNet($an)->get($c . '/reseau/mutuelles')->assertOk()->assertDontSee('Nouvelle mutuelle');
    asNet($an)->get($c . '/reseau/mutuelles/creer')->assertForbidden();

    $ar = netUser('araild_admin');
    asNet($ar)->get($c . '/reseau/mutuelles/creer')->assertOk();
    asNet($ar)->get($c . '/reseau/moderation')->assertOk();
    asNet($ar)->get($c . '/reseau/configuration/devises')->assertForbidden();

    // Le menu ne montre que les rubriques ouvertes.
    asNet($mod)->get($c . '/reseau/moderation')->assertSee('Signalements')->assertDontSee('Plans et tarifs')->assertDontSee('Équipe du réseau');
});

it('envoie chaque rôle sur une page qui lui est ouverte après la connexion', function () {
    $mod = netUser('moderator');
    $com = netUser('commercial_admin');
    expect(NetworkAccess::home($mod))->toEndWith('/reseau/moderation')
        ->and(NetworkAccess::home($com))->toEndWith('/reseau/facturation')
        ->and(NetworkAccess::home(netUser('super_admin')))->toEndWith('/reseau/mutuelles');
});

it('gère l’équipe : compte avec mot de passe provisoire, rôle, dernier super-administrateur protégé', function () {
    $c = $this->c;
    $sa = netUser('super_admin');
    $res = asNet($sa)->post($c . '/reseau/equipe', ['first_name' => 'Awa', 'last_name' => 'Commerce', 'email' => 'Awa@Reseau.test', 'role' => 'commercial_admin']);
    $res->assertRedirect()->assertSessionHas('temp_access');
    $temp = session('temp_access');
    $u = NetworkUser::where('email', 'awa@reseau.test')->firstOrFail();
    expect($u->hasRole('commercial_admin'))->toBeTrue()->and($u->must_change_password)->toBeTrue()
        ->and(\Illuminate\Support\Facades\Hash::check($temp['password'], $u->password))->toBeTrue()
        ->and($u->history[0]['event'])->toBe('created');

    // 1re connexion : la double authentification d'abord…
    asNet($u)->get($c . '/reseau/facturation')->assertRedirect($c . '/reseau/mfa/activation');
    $u->forceFill(['mfa_enabled' => true])->save();
    // … puis le mot de passe provisoire : toute page renvoie vers « Mon mot de passe ».
    asNet($u)->get($c . '/reseau/facturation')->assertRedirect($c . '/reseau/mon-mot-de-passe');
    asNet($u)->post($c . '/reseau/mon-mot-de-passe', ['current_password' => $temp['password'], 'password' => 'NouveauMot2026', 'password_confirmation' => 'NouveauMot2026'])
        ->assertRedirect($c . '/reseau/facturation');
    expect($u->fresh()->must_change_password)->toBeFalse();
    asNet($u)->get($c . '/reseau/facturation')->assertOk();

    // Le seul super-administrateur ne peut pas perdre ce rôle ni être désactivé.
    NetworkUser::role('super_admin', 'network')->where('id', '!=', $sa->id)->update(['active' => false]);
    asNet($sa)->post($c . "/reseau/equipe/{$sa->id}/role", ['role' => 'analyst'])->assertSessionHas('error');
    expect($sa->fresh()->hasRole('super_admin'))->toBeTrue();
    asNet($sa)->post($c . "/reseau/equipe/{$sa->id}/statut")->assertSessionHas('error');

    // Changement de rôle d'un autre compte, désactivation : l'accès se ferme.
    asNet($sa)->post($c . "/reseau/equipe/{$u->id}/role", ['role' => 'moderator'])->assertSessionHas('success');
    asNet($u)->get($c . '/reseau/facturation')->assertForbidden();
    asNet($sa)->post($c . "/reseau/equipe/{$u->id}/statut")->assertSessionHas('success');
    expect($u->fresh()->active)->toBeFalse();
    asNet($u)->get($c . '/reseau/moderation')->assertForbidden();

    // Réinitialisation : nouveau mot de passe provisoire, double authentification à refaire.
    asNet($sa)->post($c . "/reseau/equipe/{$u->id}/statut");
    asNet($sa)->post($c . "/reseau/equipe/{$u->id}/reinitialiser")->assertSessionHas('temp_access');
    expect($u->fresh()->mfa_enabled)->toBeFalse()->and($u->fresh()->must_change_password)->toBeTrue();
});

it('réserve l’équipe du réseau au super-administrateur', function () {
    $c = $this->c;
    foreach (['araild_admin', 'security_admin', 'moderator', 'commercial_admin', 'analyst'] as $role) {
        $u = netUser($role);
        asNet($u)->get($c . '/reseau/equipe')->assertForbidden();
        asNet($u)->post($c . '/reseau/equipe', ['first_name' => 'X', 'last_name' => 'Y', 'email' => "x{$role}@r.test", 'role' => 'super_admin'])->assertForbidden();
        asNet($u)->get($c . '/reseau/mon-mot-de-passe')->assertOk();
    }
    expect(NetworkUser::where('email', 'like', 'x%@r.test')->count())->toBe(0);
});
