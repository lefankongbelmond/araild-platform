<?php

/*
 * Écosystème, phase 6, lot PA1 (2026-12-30) : programme partenaire. Candidature publique, acceptation par
 * l'équipe MX-CONNECT (organisation partenaire + premier accès + code), refus motivé, lien de recommandation
 * (?ref=CODE : cookie 90 jours, une visite par jour et par navigateur), attribution des demandes de démo,
 * espace partenaire sans identité des demandeurs, matrice des droits.
 */

use App\Models\Central\DemoRequest;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Partner\PartnerApplication;
use App\Models\Partner\PartnerProfile;
use App\Services\Partner\PartnerProgramService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

function paNet(string $role): NetworkUser
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate($role, 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole($role);

    return $u;
}

function paAsNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

function paApply(string $email = 'kofi@conseil.test'): PartnerApplication
{
    test()->post(rtrim((string) config('app.url'), '/') . '/partenaires/candidature', [
        'contact_name' => 'Kofi Mensah', 'organisation' => 'Mensah Conseil', 'kind' => 'company', 'email' => $email,
        'phone' => '+237 600 00 00 00', 'country' => 'Cameroun', 'city' => 'Douala', 'message' => 'Accompagnement de 12 mutuelles.',
        'consent' => '1', 'website' => '',
    ])->assertRedirect()->assertSessionHas('partner_ok');

    return PartnerApplication::where('email', $email)->firstOrFail();
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
});

it('accepte une candidature : organisation partenaire, premier accès, code ; refus motivé une seule fois', function () {
    $c = $this->c;
    $this->get($c . '/partenaires')->assertOk()->assertSee('Devenir partenaire')->assertDontSee('% de commission');
    // Piège à robots : rien n'est enregistré.
    $this->post($c . '/partenaires/candidature', ['contact_name' => 'Robot', 'organisation' => 'X', 'kind' => 'other', 'email' => 'r@x.test', 'consent' => '1', 'website' => 'spam'])
        ->assertSessionHasErrors('website');
    $app = paApply();
    expect($app->status)->toBe('new')->and(PartnerApplication::count())->toBe(1);

    $com = paNet('commercial_admin');
    paAsNet($com)->get($c . '/reseau/partenaires')->assertOk()->assertSee('Mensah Conseil')->assertSee('kofi@conseil.test');
    paAsNet($com)->post($c . '/reseau/partenaires/candidatures/' . $app->id . '/accepter', ['first_name' => 'Kofi', 'last_name' => 'Mensah', 'email' => 'kofi@conseil.test'])
        ->assertRedirect()->assertSessionHas('success');
    $tp = session('temp_password');
    expect($tp['email'])->toBe('kofi@conseil.test')->and(strlen($tp['password']))->toBeGreaterThan(9);

    $app->refresh();
    $org = Organization::findOrFail($app->organization_id);
    $profile = PartnerProfile::where('organization_id', $org->id)->firstOrFail();
    expect($app->status)->toBe('approved')->and($org->type)->toBe('partner')
        ->and($profile->code)->toMatch('/^MX[A-Z0-9]{6}$/')->and($profile->status)->toBe('active')
        ->and(OrganizationAccount::where('email', 'kofi@conseil.test')->first()?->must_change_password)->toBeTrue();
    // Une seule décision.
    paAsNet($com)->post($c . '/reseau/partenaires/candidatures/' . $app->id . '/refuser', ['note' => 'Trop tard pour refuser'])->assertSessionHas('error');

    $other = paApply('autre@conseil.test');
    paAsNet($com)->post($c . '/reseau/partenaires/candidatures/' . $other->id . '/refuser', ['note' => 'ok'])->assertSessionHasErrors('note');
    paAsNet($com)->post($c . '/reseau/partenaires/candidatures/' . $other->id . '/refuser', ['note' => 'Hors de notre zone pour le moment'])->assertSessionHas('success');
    expect($other->fresh()->status)->toBe('rejected')->and($other->fresh()->decision_note)->toBe('Hors de notre zone pour le moment');

    // Droits : un modérateur n'a pas accès au programme partenaire.
    $mod = paNet('moderator');
    paAsNet($mod)->get($c . '/reseau/partenaires')->assertForbidden();
    paAsNet($mod)->post($c . '/reseau/partenaires/candidatures/' . $other->id . '/accepter', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@b.test'])->assertForbidden();
});

it('compte les visites du lien, attribue la demande de démo et ne montre au partenaire aucune identité', function () {
    $c = $this->c;
    $org = Organization::create(['type' => 'partner', 'name' => 'Relais Santé Ouest', 'status' => 'active']);
    $svc = app(PartnerProgramService::class);
    $profile = $svc->enable($org, 'Test');
    expect($svc->enable($org, 'Test')->code)->toBe($profile->code);   // idempotent

    // Code inconnu : rien.
    $this->get($c . '/?ref=MXZZZZZZ')->assertOk()->assertCookieMissing(PartnerProgramService::COOKIE);
    // Code valide : cookie posé + une visite ; même navigateur le même jour : pas de nouvelle visite.
    $r = $this->get($c . '/?ref=' . $profile->code)->assertOk()->assertCookie(PartnerProgramService::COOKIE, $profile->code);
    $day = $r->getCookie(PartnerProgramService::COOKIE_DAY, false);
    $this->withCookie(PartnerProgramService::COOKIE, $profile->code)->withCookie(PartnerProgramService::COOKIE_DAY, $profile->code . '|' . now()->toDateString())
        ->get($c . '/?ref=' . $profile->code)->assertOk();
    expect($day)->not->toBeNull()->and((int) DB::connection('central')->table('partner_visits')->where('organization_id', $org->id)->sum('visits'))->toBe(1);
    // Un autre navigateur (aucun cookie) compte une visite de plus.
    $this->defaultCookies = [];
    $this->get($c . '/?ref=' . $profile->code)->assertOk();
    expect((int) DB::connection('central')->table('partner_visits')->where('organization_id', $org->id)->sum('visits'))->toBe(2);

    // Demande de démonstration envoyée avec le cookie → attribuée au partenaire.
    $this->withCookie(PartnerProgramService::COOKIE, $profile->code)->post($c . '/demande-demo', [
        'name' => 'Marie Secrète', 'organisation' => 'Mutuelle Secrète de Bafoussam', 'email' => 'marie@secret.test', 'members_range' => '1000-5000', 'consent' => '1', 'website' => '',
    ])->assertRedirect();
    $demo = DemoRequest::where('email', 'marie@secret.test')->firstOrFail();
    expect(DB::connection('central')->table('partner_leads')->where('demo_request_id', $demo->id)->value('organization_id'))->toBe($org->id);
    // Sans cookie : non attribuée.
    $this->defaultCookies = [];
    $this->post($c . '/demande-demo', ['name' => 'Paul', 'organisation' => 'Autre', 'email' => 'paul@x.test', 'consent' => '1', 'website' => ''])->assertRedirect();
    expect(DB::connection('central')->table('partner_leads')->count())->toBe(1);

    // Code suspendu : le lien ne compte plus.
    $svc->setStatus($profile, 'paused', 'Test');
    $this->get($c . '/?ref=' . $profile->code)->assertOk()->assertCookieMissing(PartnerProgramService::COOKIE);
    $svc->setStatus($profile->fresh(), 'active', 'Test');

    // Espace partenaire : code, lien, chiffres, mais jamais le nom ni l'e-mail du demandeur.
    $acc = OrganizationAccount::create(['email' => 'agent@relais.test', 'first_name' => 'Agent', 'last_name' => 'Relais', 'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    \App\Models\Organization\OrganizationMembership::create(['organization_account_id' => $acc->id, 'organization_id' => $org->id, 'role' => 'agent', 'active' => true]);
    $as = fn () => test()->actingAs($acc->fresh(), 'org')->withSession(['org_mfa_passed' => true]);
    $as()->get($c . '/espace-organisation/programme')->assertOk()->assertSee($profile->code)->assertSee($profile->link(), false)
        ->assertSee('1 000 à 5 000')->assertDontSee('Marie Secrète')->assertDontSee('marie@secret.test')->assertDontSee('Mutuelle Secrète');
    $as()->get($c . '/espace-organisation')->assertOk()->assertSee('Voir mon code et mon lien');
    // Un agent ne gère pas l'équipe ; les écrans fédération/entreprise lui sont fermés.
    $as()->get($c . '/espace-organisation/equipe')->assertForbidden();
    $as()->get($c . '/espace-organisation/indicateurs')->assertForbidden();

    // Super-admin : demande marquée « apportée par le partenaire ».
    paAsNet(paNet('commercial_admin'))->get($c . '/reseau/demandes-demo')->assertOk()->assertSee('Apportée par le partenaire Relais Santé Ouest');
});
