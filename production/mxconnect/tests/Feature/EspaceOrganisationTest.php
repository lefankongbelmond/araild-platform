<?php

/*
 * Écosystème, phase 4, lot F1 (2026-12-16) : espace organisation (fédérations et entreprises).
 * Comptes propres (garde « org »), premier accès par le super-admin, mot de passe provisoire,
 * double authentification obligatoire, rôles par type d'organisation, équipe gérée par l'organisation.
 */

use App\Models\Central\Mutual;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Support\OrganizationAccess;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;

function orgSpaceNet(): NetworkUser
{
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('araild_admin', 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole('araild_admin');

    return $u;
}

function orgPerson(Organization $org, string $email, string $role = 'admin'): OrganizationAccount
{
    $a = OrganizationAccount::firstOrCreate(['email' => $email], ['first_name' => ucfirst(strtok($email, '@')), 'last_name' => 'Org',
        'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a;
}

function asOrg(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($a->fresh(), 'org')->withSession(['org_mfa_passed' => true]);
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
    $this->fed = Organization::create(['type' => 'federation', 'name' => 'Fédération du Centre', 'short_name' => 'FMC', 'status' => 'active']);
    $this->emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie du Centre', 'status' => 'active']);
});

it('ouvre le premier accès depuis le super-admin : mot de passe provisoire, puis double authentification obligatoire', function () {
    $c = $this->c;
    $net = orgSpaceNet();
    test()->actingAs($net, 'network')->withSession(['mfa_passed' => true])
        ->post($c . '/reseau/organisations/' . $this->fed->id . '/acces', ['first_name' => 'Awa', 'last_name' => 'Ngono', 'email' => 'Awa@FMC.test', 'role' => 'admin'])
        ->assertSessionHas('success');
    $tp = session('temp_password');
    expect($tp['email'])->toBe('awa@fmc.test');
    $acc = OrganizationAccount::where('email', 'awa@fmc.test')->firstOrFail();
    expect($acc->must_change_password)->toBeTrue()->and($acc->mfa_enabled)->toBeFalse()
        ->and($this->fed->fresh()->history[0]['event'] ?? null)->toBe('access_added');

    // Connexion → mot de passe personnel → double authentification → tableau de bord.
    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->post($c . '/espace-organisation/connexion', ['email' => 'awa@fmc.test', 'password' => $tp['password']])->assertRedirect($c . '/espace-organisation');
    $this->get($c . '/espace-organisation')->assertRedirect($c . '/espace-organisation/mot-de-passe');
    $this->post($c . '/espace-organisation/mot-de-passe', ['current_password' => $tp['password'], 'password' => 'Nouveau-Mot-2026', 'password_confirmation' => 'Nouveau-Mot-2026'])->assertRedirect();
    $this->get($c . '/espace-organisation')->assertRedirect($c . '/espace-organisation/double-authentification');
    $this->get($c . '/espace-organisation/double-authentification')->assertOk();
    $secret = $acc->fresh()->mfa_secret;
    $this->post($c . '/espace-organisation/double-authentification', ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertRedirect($c . '/espace-organisation');
    $this->get($c . '/espace-organisation')->assertOk()->assertSee('Fédération du Centre')->assertSee('Mutuelles affiliées');

    // Une autre session (nouvelle connexion) redemande le code.
    expect($acc->fresh()->mfa_enabled)->toBeTrue();
});

it('montre à la fédération ses seules mutuelles affiliées et applique les rôles par type d’organisation', function () {
    $c = $this->c;
    $mA = Mutual::query()->first() ?? null;
    $admin = orgPerson($this->fed, 'admin@fmc.test');
    $analyst = orgPerson($this->fed, 'analyste@fmc.test', 'analyst');
    $hr = orgPerson($this->emp, 'rh@brasserie.test', 'hr');

    if ($mA) {
        OrganizationMutualLink::create(['organization_id' => $this->fed->id, 'mutual_id' => $mA->id, 'status' => 'active', 'decided_at' => now()]);
        asOrg($admin)->get($c . '/espace-organisation/mutuelles')->assertOk()->assertSee($mA->name)->assertSee('Affiliation en vigueur');
    } else {
        asOrg($admin)->get($c . '/espace-organisation/mutuelles')->assertOk()->assertSee('Aucune mutuelle affiliée');
    }

    // Analyste : tableau de bord et mutuelles, pas l'équipe.
    asOrg($analyst)->get($c . '/espace-organisation')->assertOk();
    asOrg($analyst)->get($c . '/espace-organisation/equipe')->assertForbidden();
    asOrg($analyst)->post($c . '/espace-organisation/equipe', ['first_name' => 'X', 'last_name' => 'Y', 'email' => 'x@y.test', 'role' => 'admin'])->assertForbidden();

    // Entreprise : pas de liste de mutuelles affiliées ; RH sans gestion d'équipe.
    asOrg($hr)->get($c . '/espace-organisation')->assertOk()->assertSee('Brasserie du Centre')->assertDontSee('Mutuelles affiliées');
    asOrg($hr)->get($c . '/espace-organisation/mutuelles')->assertForbidden();
    asOrg($hr)->get($c . '/espace-organisation/equipe')->assertForbidden();

    // Organisation suspendue : plus aucun accès.
    $this->fed->forceFill(['status' => 'suspended'])->save();
    asOrg($admin)->get($c . '/espace-organisation')->assertForbidden()->assertSee('Aucune organisation active');

    // Sans double authentification passée dans la session : vérification demandée.
    $this->fed->forceFill(['status' => 'active'])->save();
    $this->flushSession();
    test()->actingAs($admin->fresh(), 'org')->get($c . '/espace-organisation')->assertRedirect($c . '/espace-organisation/verification');
});

it('laisse l’administrateur gérer son équipe, protège le dernier administrateur et les comptes d’autres organisations', function () {
    $c = $this->c;
    $admin = orgPerson($this->fed, 'admin@fmc.test');

    asOrg($admin)->post($c . '/espace-organisation/equipe', ['first_name' => 'Paul', 'last_name' => 'Essomba', 'email' => 'paul@fmc.test', 'role' => 'supervisor'])
        ->assertSessionHas('success')->assertSessionHas('temp_password');
    $paul = OrganizationMembership::whereHas('account', fn ($q) => $q->where('email', 'paul@fmc.test'))->firstOrFail();
    expect($paul->role)->toBe('supervisor')->and($paul->account->must_change_password)->toBeTrue();

    // Rôle inconnu pour une fédération.
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $paul->id . '/role', ['role' => 'hr'])->assertSessionHas('error');

    // Le dernier administrateur ne peut pas être rétrogradé.
    $self = OrganizationMembership::where('organization_account_id', $admin->id)->firstOrFail();
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $self->id . '/role', ['role' => 'analyst'])->assertSessionHas('error');
    expect($self->fresh()->role)->toBe('admin');
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $self->id . '/acces')->assertForbidden();

    // Désactiver puis rétablir Paul.
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $paul->id . '/acces')->assertSessionHas('success');
    expect($paul->fresh()->active)->toBeFalse();
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $paul->id . '/acces')->assertSessionHas('success');

    // Un compte qui appartient aussi à une autre organisation n'est pas réinitialisable par cette organisation.
    $shared = orgPerson($this->emp, 'partage@test.test', 'admin');
    asOrg($admin)->post($c . '/espace-organisation/equipe', ['first_name' => 'P', 'last_name' => 'Q', 'email' => 'partage@test.test', 'role' => 'analyst'])
        ->assertSessionHas('success')->assertSessionMissing('temp_password.password');
    $sm = OrganizationMembership::where('organization_account_id', $shared->id)->where('organization_id', $this->fed->id)->firstOrFail();
    $hash = $shared->fresh()->password;
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $sm->id . '/mot-de-passe')->assertSessionHas('error');
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $sm->id . '/double-authentification')->assertSessionHas('error');
    expect($shared->fresh()->password)->toBe($hash)->and($shared->fresh()->mfa_enabled)->toBeTrue();

    // Un rattachement d'une autre organisation n'est pas visible (404).
    $other = OrganizationMembership::where('organization_account_id', $shared->id)->where('organization_id', $this->emp->id)->firstOrFail();
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $other->id . '/acces')->assertNotFound();

    // Paul (compte propre à la fédération) : réinitialisation possible.
    asOrg($admin)->post($c . '/espace-organisation/equipe/' . $paul->id . '/mot-de-passe')->assertSessionHas('temp_password');
});

it('classe chaque route protégée de l’espace organisation dans OrganizationAccess', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array(\App\Http\Middleware\OrganizationSpaceGuard::class, $r->gatherMiddleware(), true))
        ->map(fn ($r) => (string) $r->getName())->values()->all();
    expect($routes)->not->toBeEmpty();
    expect(array_diff($routes, array_keys(OrganizationAccess::ROUTES)))->toBe([]);
    expect(array_diff(array_keys(OrganizationAccess::ROUTES), $routes))->toBe([]);
});
