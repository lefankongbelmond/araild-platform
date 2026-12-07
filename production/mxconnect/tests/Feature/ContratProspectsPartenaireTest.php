<?php

/*
 * Phase 6, lot PA2 (VERSION 2027.01.01) : contrat de partenariat versionné et accepté, prospects (coordonnées
 * seulement avec consentement), rattachement exclusif et daté d'une mutuelle cliente à un partenaire.
 */

use App\Models\Central\Country;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Partner\PartnerContractAcceptance;
use App\Models\Partner\PartnerContractVersion;
use App\Models\Partner\PartnerMutualLink;
use App\Models\Partner\PartnerProspect;
use App\Services\Partner\PartnerRelationsService;
use Spatie\Permission\Models\Role;

function pa2Net(string $role): NetworkUser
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

function pa2AsNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

function pa2Person(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['email' => $email, 'first_name' => ucfirst(strtok($email, '@')), 'last_name' => 'Partenaire',
        'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a;
}

function pa2As(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($a->fresh(), 'org')->withSession(['org_mfa_passed' => true]);
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
    $this->pA = Organization::create(['type' => 'partner', 'name' => 'Relais Ouest', 'status' => 'active']);
    $this->pB = Organization::create(['type' => 'partner', 'name' => 'Conseil Centre', 'status' => 'active']);
    app(\App\Services\Partner\PartnerProgramService::class)->enable($this->pA, 'Essai');
    app(\App\Services\Partner\PartnerProgramService::class)->enable($this->pB, 'Essai');
});

it('publie un contrat seulement complété, le fait accepter par le responsable et redemande l’accord à chaque version', function () {
    $c = $this->c;
    $draft = PartnerContractVersion::where('version', '1.0')->firstOrFail();
    expect($draft->status)->toBe('draft');
    $admin = pa2Net('araild_admin');
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat/' . $draft->id . '/publier')->assertSessionHas('error');   // « À COMPLÉTER »
    $body = str_repeat('Article : conditions convenues entre ARAILD et le partenaire. ', 3);
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat', ['version' => '1.1', 'title' => 'Contrat de partenariat', 'body' => $body])->assertSessionHas('success');
    $v11 = PartnerContractVersion::where('version', '1.1')->firstOrFail();
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat/' . $v11->id . '/publier')->assertSessionHas('success');
    expect($v11->fresh()->status)->toBe('published');
    // Une version publiée ne se modifie plus ; l'admin commercial lit sans écrire.
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat', ['id' => $v11->id, 'version' => '1.1', 'title' => 'Autre', 'body' => $body])->assertSessionHas('error');
    $com = pa2Net('commercial_admin');
    pa2AsNet($com)->get($c . '/reseau/partenaires/contrat')->assertOk()->assertSee('Contrat de partenariat');
    pa2AsNet($com)->post($c . '/reseau/partenaires/contrat', ['version' => '9.9', 'title' => 'X', 'body' => $body])->assertForbidden();

    $boss = pa2Person($this->pA, 'boss@relais.test', 'admin');
    $agent = pa2Person($this->pA, 'agent@relais.test', 'agent');
    pa2As($agent)->get($c . '/espace-organisation/programme')->assertOk()->assertSee('est à accepter');
    pa2As($agent)->post($c . '/espace-organisation/programme/contrat', ['read' => '1'])->assertForbidden();
    pa2As($boss)->post($c . '/espace-organisation/programme/contrat', [])->assertSessionHasErrors('read');
    pa2As($boss)->post($c . '/espace-organisation/programme/contrat', ['read' => '1'])->assertSessionHas('success');
    pa2As($boss)->post($c . '/espace-organisation/programme/contrat', ['read' => '1']);
    expect(PartnerContractAcceptance::where('organization_id', $this->pA->id)->count())->toBe(1)
        ->and(PartnerContractAcceptance::first()->body_sha256)->toBe($v11->fresh()->sha());
    pa2As($agent)->get($c . '/espace-organisation/programme/contrat')->assertOk()->assertSee('Accepté le');

    // Nouvelle version publiée : l'ancienne est remplacée et l'accord est redemandé.
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat', ['version' => '1.2', 'title' => 'Contrat de partenariat', 'body' => $body . ' Avenant.']);
    pa2AsNet($admin)->post($c . '/reseau/partenaires/contrat/' . PartnerContractVersion::where('version', '1.2')->value('id') . '/publier');
    expect($v11->fresh()->status)->toBe('retired')->and(app(PartnerRelationsService::class)->currentAcceptance($this->pA->id))->toBeNull();
});

it('garde les coordonnées d’un prospect seulement avec son accord et rattache une mutuelle à un seul partenaire à la fois', function () {
    $c = $this->c;
    $agent = pa2Person($this->pA, 'agent2@relais.test', 'agent');
    // Sans consentement : coordonnées non enregistrées.
    pa2As($agent)->post($c . '/espace-organisation/programme/prospects', ['name' => 'Mutuelle Espoir', 'kind' => 'mutual', 'city' => 'Bafoussam',
        'contact_name' => 'Paul Secret', 'contact_phone' => '699112233', 'stage' => 'contacted'])->assertRedirect();
    $p1 = PartnerProspect::where('name', 'Mutuelle Espoir')->firstOrFail();
    expect($p1->contact_name)->toBeNull()->and($p1->contact_phone)->toBeNull()->and($p1->organization_id)->toBe($this->pA->id);
    // Consentement sans indication de la façon de l'obtenir : refusé.
    pa2As($agent)->post($c . '/espace-organisation/programme/prospects', ['name' => 'Mutuelle Avenir', 'kind' => 'mutual', 'consent' => '1',
        'contact_name' => 'Awa', 'stage' => 'new'])->assertSessionHas('error');
    pa2As($agent)->post($c . '/espace-organisation/programme/prospects', ['name' => 'Mutuelle Avenir', 'kind' => 'mutual', 'consent' => '1',
        'consent_note' => 'Accord oral lors de la réunion du 5 janvier', 'contact_name' => 'Awa Contact', 'contact_phone' => '677445566', 'stage' => 'demo'])->assertRedirect();
    $p2 = PartnerProspect::where('name', 'Mutuelle Avenir')->firstOrFail();
    expect($p2->contact_phone)->toBe('677445566')->and($p2->consent_at)->not->toBeNull();
    pa2As($agent)->post($c . '/espace-organisation/programme/prospects/' . $p2->id, ['name' => 'Mutuelle Avenir', 'kind' => 'mutual', 'stage' => 'lost'])->assertSessionHas('error');   // motif
    // Un autre partenaire ne voit ni ne modifie ce prospect.
    $other = pa2Person($this->pB, 'b@conseil.test', 'admin');
    pa2As($other)->post($c . '/espace-organisation/programme/prospects/' . $p2->id, ['name' => 'Piraté', 'kind' => 'mutual', 'stage' => 'new'])->assertNotFound();
    pa2As($other)->get($c . '/espace-organisation/programme/prospects')->assertOk()->assertDontSee('Mutuelle Avenir');

    // Mutuelle cliente : exclusive et datée.
    $m = \App\Models\Central\Mutual::withoutEvents(fn () => \App\Models\Central\Mutual::create(['id' => 'mut_pa2', 'name' => 'Mutuelle Espoir de l’Ouest', 'slug' => 'espoir-pa2',
        'country_id' => $this->country->id, 'currency_id' => $this->country->default_currency_id, 'locale_id' => $this->country->default_locale_id, 'status' => 'approved']));
    $sa = pa2Net('super_admin');
    pa2AsNet(pa2Net('commercial_admin'))->post($c . '/reseau/partenaires/' . $this->pA->id . '/clients', ['mutual_id' => $m->id, 'started_on' => '2027-01-01', 'source' => 'manual'])->assertForbidden();
    pa2AsNet($sa)->post($c . '/reseau/partenaires/' . $this->pA->id . '/clients', ['mutual_id' => $m->id, 'started_on' => '2026-11-01', 'source' => 'prospect', 'partner_prospect_id' => $p1->id])->assertSessionHas('success');
    expect($p1->fresh()->stage)->toBe('won');
    pa2AsNet($sa)->post($c . '/reseau/partenaires/' . $this->pB->id . '/clients', ['mutual_id' => $m->id, 'started_on' => '2026-12-01', 'source' => 'manual'])->assertSessionHas('error');
    $link = PartnerMutualLink::where('mutual_id', $m->id)->firstOrFail();
    pa2AsNet($sa)->post($c . '/reseau/partenaires/clients/' . $link->id . '/fin', ['ended_on' => '2026-10-01', 'note' => 'Fin de contrat'])->assertSessionHas('error');   // avant le début
    pa2AsNet($sa)->post($c . '/reseau/partenaires/clients/' . $link->id . '/fin', ['ended_on' => '2026-12-15', 'note' => 'Fin du contrat'])->assertSessionHas('success');
    pa2AsNet($sa)->post($c . '/reseau/partenaires/' . $this->pB->id . '/clients', ['mutual_id' => $m->id, 'started_on' => '2026-12-16', 'source' => 'manual'])->assertSessionHas('success');
    expect(PartnerRelationsService::partnerAt($m->id, '2026-11-20')?->organization_id)->toBe($this->pA->id)
        ->and(PartnerRelationsService::partnerAt($m->id, '2026-12-20')?->organization_id)->toBe($this->pB->id)
        ->and(PartnerRelationsService::partnerAt($m->id, '2026-10-01'))->toBeNull();

    // Fiche côté équipe : prospects sans coordonnées ; espace du partenaire : ses mutuelles clientes.
    pa2AsNet($sa)->get($c . '/reseau/partenaires/' . $this->pA->id)->assertOk()->assertSee('Mutuelle Avenir')->assertDontSee('677445566')->assertSee('Fin du contrat');
    pa2As($agent)->get($c . '/espace-organisation/programme')->assertOk()->assertSee('Mutuelle Espoir de l’Ouest', false)->assertSee('Terminé');
    pa2AsNet(pa2Net('moderator'))->get($c . '/reseau/partenaires/' . $this->pA->id)->assertForbidden();
});
