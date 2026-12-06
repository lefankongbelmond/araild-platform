<?php

/*
 * Écosystème, phase 2, lot S2 (2026-12-07) : organisations du réseau (fédération, employeur, partenaire)
 * et affiliation d'une mutuelle à une fédération, effective seulement avec l'accord de la mutuelle.
 * VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Services\OrganizationRefusal;
use App\Services\OrganizationService;
use App\Support\TenantAccess;
use Spatie\Permission\Models\Role;

function orgNetUser(string $role): NetworkUser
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

function asOrgNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

beforeEach(function () {
    provisionTestMutual();
    staffUser('controle@equipe.test', ['controller_validator']);
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('crée une fédération et demande l’affiliation d’une mutuelle, sans la rendre effective', function () {
    $c = $this->c;
    $admin = orgNetUser('araild_admin');
    asOrgNet($admin)->post($c . '/reseau/organisations', ['type' => 'federation', 'name' => 'Fédération du Centre', 'short_name' => 'FMC', 'level' => 'regional'])
        ->assertRedirect();
    $org = Organization::where('name', 'Fédération du Centre')->firstOrFail();
    expect($org->type)->toBe('federation')->and($org->status)->toBe('active')->and($org->history[0]['event'])->toBe('created');

    asOrgNet($admin)->get($c . '/reseau/organisations')->assertOk()->assertSee('Fédération du Centre');
    asOrgNet($admin)->post($c . '/reseau/organisations/' . $org->id . '/affiliations', ['mutual_id' => $this->mutual->id, 'note' => 'Bienvenue'])
        ->assertSessionHas('success');
    $link = OrganizationMutualLink::firstOrFail();
    expect($link->status)->toBe('requested')->and($link->request_note)->toBe('Bienvenue');

    // Pas de doublon tant que la demande est en cours.
    asOrgNet($admin)->post($c . '/reseau/organisations/' . $org->id . '/affiliations', ['mutual_id' => $this->mutual->id])->assertSessionHas('error');
    expect(OrganizationMutualLink::count())->toBe(1);
    asOrgNet($admin)->get($c . '/reseau/organisations/' . $org->id)->assertOk()->assertSee('En attente de l’accord de la mutuelle');

    // Le type est fixé à la création : une modification ne le change pas.
    asOrgNet($admin)->post($c . '/reseau/organisations/' . $org->id, ['name' => 'Fédération du Centre', 'type' => 'partner', 'city' => 'Yaoundé'])->assertSessionHas('success');
    expect($org->fresh()->type)->toBe('federation')->and($org->fresh()->city)->toBe('Yaoundé');
});

it('refuse l’affiliation pour un employeur, une organisation suspendue ou une mutuelle non agréée', function () {
    $svc = app(OrganizationService::class);
    // Depuis le lot E1 (2026-12-19), une entreprise peut proposer un partenariat (contrat collectif) ;
    // un partenaire commercial, non.
    $emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie', 'status' => 'active']);
    expect($svc->requestAffiliation($emp, $this->mutual, 'x')->kind)->toBe('employer_client');
    $partner = Organization::create(['type' => 'partner', 'name' => 'Intégrateur', 'status' => 'active']);
    expect(fn () => $svc->requestAffiliation($partner, $this->mutual, 'x'))->toThrow(OrganizationRefusal::class);

    $fed = Organization::create(['type' => 'federation', 'name' => 'Réseau Sud', 'status' => 'active']);
    $svc->setStatus($fed, 'suspended', 'x', 'Dossier incomplet');
    expect(fn () => $svc->requestAffiliation($fed->fresh(), $this->mutual, 'x'))->toThrow(OrganizationRefusal::class);
    expect(fn () => $svc->setStatus($fed->fresh(), 'suspended', 'x', ''))->toThrow(OrganizationRefusal::class);

    $svc->setStatus($fed, 'active', 'x');
    $this->mutual->forceFill(['status' => 'pending'])->save();
    expect(fn () => $svc->requestAffiliation($fed->fresh(), $this->mutual->fresh(), 'x'))->toThrow(OrganizationRefusal::class);
    expect(OrganizationMutualLink::where('kind', 'federation_member')->count())->toBe(0);
});

it('laisse la mutuelle accepter, refuser avec motif ou mettre fin, et seulement son administrateur', function () {
    $h = $this->host;
    $svc = app(OrganizationService::class);
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération Ouest', 'status' => 'active']);
    $link = $svc->requestAffiliation($fed, $this->mutual, 'Équipe réseau');

    // Lecture : administrateur, contrôleur ; le trésorier n'y a pas accès.
    asAdmin()->get($h . '/parametres/affiliations')->assertOk()->assertSee('Fédération Ouest')->assertSee('Accepter l’affiliation');
    as_('controle@equipe.test')->get($h . '/parametres/affiliations')->assertOk()->assertSee('Fédération Ouest')->assertDontSee('Accepter l’affiliation');
    as_('tresor@equipe.test')->get($h . '/parametres/affiliations')->assertForbidden();
    // Décision : administrateur seul.
    as_('controle@equipe.test')->post($h . '/parametres/affiliations/' . $link->id . '/decision', ['decision' => 'approve'])->assertForbidden();
    // Refus sans motif : refusé.
    asAdmin()->post($h . '/parametres/affiliations/' . $link->id . '/decision', ['decision' => 'reject'])->assertSessionHas('error');
    expect($link->fresh()->status)->toBe('requested');

    asAdmin()->post($h . '/parametres/affiliations/' . $link->id . '/decision', ['decision' => 'approve'])->assertSessionHas('success');
    tenancy()->end();
    $l = $link->fresh();
    expect($l->status)->toBe('active')->and($l->decided_by_name)->toContain('Mutuelle Équipe')->and($l->decided_at)->not->toBeNull();
    // Une décision ne se prend qu'une fois.
    expect(fn () => $svc->decide($l, false, 'x', 'Trop tard'))->toThrow(OrganizationRefusal::class);

    // Fin de l'affiliation par la mutuelle, motif obligatoire.
    asAdmin()->post($h . '/parametres/affiliations/' . $link->id . '/fin', ['note' => 'no'])->assertSessionHasErrors('note');
    asAdmin()->post($h . '/parametres/affiliations/' . $link->id . '/fin', ['note' => 'Changement de réseau'])->assertSessionHas('success');
    tenancy()->end();
    expect($link->fresh()->status)->toBe('ended');

    // Après la fin, une nouvelle demande redevient possible ; puis un refus motivé.
    $again = $svc->requestAffiliation($fed, $this->mutual, 'Équipe réseau');
    asAdmin()->post($h . '/parametres/affiliations/' . $again->id . '/decision', ['decision' => 'reject', 'note' => 'Pas maintenant'])->assertSessionHas('success');
    tenancy()->end();
    expect($again->fresh()->status)->toBe('rejected')->and($again->fresh()->decision_note)->toBe('Pas maintenant');
});

it('cloisonne : une mutuelle ne voit ni ne décide les demandes d’une autre', function () {
    $h = $this->host;
    $fed = Organization::create(['type' => 'federation', 'name' => 'Autre fédération', 'status' => 'active']);
    $m2 = $this->mutual->replicate();
    $m2->id = 'autre' . random_int(1000, 9999);
    $m2->slug = $m2->id;
    $m2->saveQuietly();
    $other = OrganizationMutualLink::create(['organization_id' => $fed->id, 'mutual_id' => $m2->id, 'status' => 'requested']);
    asAdmin()->get($h . '/parametres/affiliations')->assertOk()->assertDontSee('Autre fédération');
    asAdmin()->post($h . '/parametres/affiliations/' . $other->id . '/decision', ['decision' => 'approve'])->assertNotFound();
    asAdmin()->post($h . '/parametres/affiliations/' . $other->id . '/fin', ['note' => 'Tentative'])->assertNotFound();
    tenancy()->end();
    expect($other->fresh()->status)->toBe('requested');
    $other->delete();
    $m2->deleteQuietly();
});

it('applique les droits du réseau : consultation pour l’analyste, écriture pour S et A seulement', function () {
    $c = $this->c;
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération Est', 'status' => 'active']);
    $an = orgNetUser('analyst');
    asOrgNet($an)->get($c . '/reseau/organisations')->assertOk()->assertSee('Fédération Est')->assertDontSee('Ajouter une organisation');
    asOrgNet($an)->get($c . '/reseau/organisations/' . $fed->id)->assertOk()->assertDontSee('Demander l’affiliation');
    asOrgNet($an)->post($c . '/reseau/organisations', ['type' => 'partner', 'name' => 'X'])->assertForbidden();
    asOrgNet($an)->post($c . '/reseau/organisations/' . $fed->id . '/affiliations', ['mutual_id' => $this->mutual->id])->assertForbidden();
    $mod = orgNetUser('moderator');
    asOrgNet($mod)->get($c . '/reseau/organisations')->assertForbidden();
    $com = orgNetUser('commercial_admin');
    asOrgNet($com)->get($c . '/reseau/organisations')->assertForbidden();

    // Côté mutuelle : lecture A/C/U, décision A seul.
    expect(TenantAccess::rolesFor('affiliations.index'))->toEqual([TenantAccess::A, TenantAccess::C, TenantAccess::U])
        ->and(TenantAccess::rolesFor('affiliations.decide'))->toEqual([TenantAccess::A]);
});
