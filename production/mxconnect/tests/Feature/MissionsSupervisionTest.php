<?php

/*
 * Écosystème, phase 4, lot F3 (2026-12-18) : missions de supervision d'une fédération auprès d'une
 * mutuelle affiliée. Tables centrales, lues côté mutuelle filtrées sur la mutuelle courante.
 * VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Central\SupervisionMission;
use App\Models\Central\SupervisionRecommendation;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function misPerson(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['first_name' => ucfirst(strtok($email, '@')), 'last_name' => 'Org', 'email' => $email, 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a->fresh();
}

function asFed(OrganizationAccount $a): \Illuminate\Foundation\Testing\TestCase
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    return test()->actingAs($a, 'org')->withSession(['org_mfa_passed' => true]);
}

function fakePdf(string $name = 'pv.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

beforeEach(function () {
    Storage::fake('org_private');
    provisionTestMutual();
    staffUser('audit@equipe.test', ['auditor']);
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->fed = Organization::create(['type' => 'federation', 'name' => 'Fédération du Centre', 'status' => 'active']);
    $this->link = OrganizationMutualLink::create(['organization_id' => $this->fed->id, 'mutual_id' => $this->mutual->id, 'status' => 'active', 'decided_at' => now()]);
    $this->sup = misPerson($this->fed, 'superviseur@fed.test', 'supervisor');
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('suit une mission de bout en bout : ouverture, échanges, recommandation, réponse, levée, clôture', function () {
    $c = $this->c;
    asFed($this->sup)->post($c . '/espace-organisation/missions', ['mutual_id' => $this->mutual->id, 'theme' => 'finance', 'title' => 'Contrôle des comptes 2026',
        'objective' => 'Vérifier la tenue du journal de caisse et le rapprochement bancaire.'])->assertRedirect();
    $m = SupervisionMission::firstOrFail();
    expect($m->reference)->toStartWith('MIS-' . now()->year . '-')->and($m->status)->toBe('open')->and($m->mutual_unread)->toBe(1);

    // La mutuelle voit la mission et répond avec un PDF.
    asAdmin()->get($this->host . '/missions-federation')->assertOk()->assertSee('Contrôle des comptes 2026');
    asAdmin()->get($this->host . '/missions-federation/' . $m->id)->assertOk()->assertSee('rapprochement bancaire');
    expect($m->fresh()->mutual_unread)->toBe(0);
    asAdmin()->post($this->host . '/missions-federation/' . $m->id . '/messages', ['body' => 'Voici le procès-verbal du comité de contrôle.', 'file' => fakePdf()])
        ->assertSessionHas('success');
    $msg = $m->messages()->where('side', 'mutual')->firstOrFail();
    expect($msg->attachment_path)->not->toBeNull()->and($m->fresh()->federation_unread)->toBe(1);
    Storage::disk('org_private')->assertExists($msg->attachment_path);
    asFed($this->sup)->get($c . '/espace-organisation/missions/' . $m->id . '/pieces/' . $msg->id)->assertOk()
        ->assertHeader('Content-Security-Policy', 'sandbox');

    // Faux PDF refusé.
    asAdmin()->post($this->host . '/missions-federation/' . $m->id . '/messages', ['body' => 'x', 'file' => UploadedFile::fake()->createWithContent('faux.pdf', 'pas un pdf')])
        ->assertSessionHas('error');

    // Recommandation, clôture refusée tant qu'elle est en attente.
    asFed($this->sup)->post($c . '/espace-organisation/missions/' . $m->id . '/recommandations', ['body' => 'Rapprocher la banque chaque mois.', 'priority' => 'high'])->assertSessionHas('success');
    $r = SupervisionRecommendation::firstOrFail();
    expect($r->number)->toBe(1);
    asFed($this->sup)->post($c . '/espace-organisation/missions/' . $m->id . '/cloture', ['report' => 'Conclusions provisoires de la mission de contrôle.'])->assertSessionHas('error');

    // Levée impossible avant la déclaration de la mutuelle ; réponse de la mutuelle ; levée.
    asFed($this->sup)->post($c . '/espace-organisation/missions/recommandations/' . $r->id . '/decision', ['decision' => 'close'])->assertSessionHas('error');
    asAdmin()->post($this->host . '/missions-federation/recommandations/' . $r->id, ['status' => 'done_declared', 'response' => 'Rapprochement mensuel en place depuis novembre.'])->assertSessionHas('success');
    expect($r->fresh()->status)->toBe('done_declared');
    asFed($this->sup)->post($c . '/espace-organisation/missions/recommandations/' . $r->id . '/decision', ['decision' => 'close'])->assertSessionHas('success');
    expect($r->fresh()->status)->toBe('closed');

    asFed($this->sup)->post($c . '/espace-organisation/missions/' . $m->id . '/cloture', ['report' => 'Comptes bien tenus ; recommandation unique levée.'])->assertSessionHas('success');
    expect($m->fresh()->status)->toBe('closed');
    asAdmin()->get($this->host . '/missions-federation/' . $m->id)->assertOk()->assertSee('Comptes bien tenus');
    asAdmin()->post($this->host . '/missions-federation/' . $m->id . '/messages', ['body' => 'Encore un mot.'])->assertSessionHas('error');
});

it('cloisonne les missions et applique les droits des deux côtés', function () {
    $c = $this->c;
    $m = app(\App\Services\SupervisionService::class)->open($this->fed, $this->mutual->id,
        ['title' => 'Visite de gouvernance', 'theme' => 'governance', 'objective' => 'Revue des procès-verbaux des organes.'], $this->sup->id, 'Sup');

    // Mission d'une autre mutuelle : introuvable depuis cette mutuelle.
    \Illuminate\Support\Facades\DB::connection('central')->table('mutuals')->insert(['id' => 'autre-mut', 'name' => 'Autre mutuelle', 'slug' => 'autremut',
        'status' => 'approved', 'data' => '{}', 'country_id' => $this->mutual->country_id, 'currency_id' => $this->mutual->currency_id,
        'locale_id' => $this->mutual->locale_id, 'created_at' => now(), 'updated_at' => now()]);
    $other = SupervisionMission::create(['reference' => 'MIS-TEST-9999', 'organization_id' => $this->fed->id, 'mutual_id' => 'autre-mut',
        'title' => 'Secret', 'theme' => 'other', 'objective' => 'Autre mutuelle', 'status' => 'open']);
    asAdmin()->get($this->host . '/missions-federation')->assertOk()->assertDontSee('Secret');
    asAdmin()->get($this->host . '/missions-federation/' . $other->id)->assertNotFound();

    // Auditeur : lecture seule, ne remet pas les non-lus à zéro.
    as_('audit@equipe.test')->get($this->host . '/missions-federation/' . $m->id)->assertOk();
    expect($m->fresh()->mutual_unread)->toBe(1);
    as_('audit@equipe.test')->post($this->host . '/missions-federation/' . $m->id . '/messages', ['body' => 'test'])->assertForbidden();

    // Analyste : lecture seule ; entreprise : aucun accès ; autre fédération : 404.
    $an = misPerson($this->fed, 'analyste@fed.test', 'analyst');
    asFed($an)->get($c . '/espace-organisation/missions/' . $m->id)->assertOk();
    asFed($an)->post($c . '/espace-organisation/missions/' . $m->id . '/messages', ['body' => 'x'])->assertForbidden();
    $emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie', 'status' => 'active']);
    asFed(misPerson($emp, 'rh@brasserie.test', 'admin'))->get($c . '/espace-organisation/missions')->assertForbidden();
    $fed2 = Organization::create(['type' => 'federation', 'name' => 'Fédération du Sud', 'status' => 'active']);
    asFed(misPerson($fed2, 'admin@sud.test', 'admin'))->get($c . '/espace-organisation/missions/' . $m->id)->assertNotFound();

    // Pas de mission sans affiliation en vigueur ; affiliation terminée = lecture seule (annulation possible).
    asFed(misPerson($fed2, 'sup@sud.test', 'supervisor'))->post($c . '/espace-organisation/missions', ['mutual_id' => $this->mutual->id, 'theme' => 'other',
        'title' => 'Tentative', 'objective' => 'Sans affiliation en vigueur.'])->assertSessionHas('error');
    $this->link->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
    asFed($this->sup)->post($c . '/espace-organisation/missions/' . $m->id . '/messages', ['body' => 'Bonjour'])->assertSessionHas('error');
    asAdmin()->post($this->host . '/missions-federation/' . $m->id . '/messages', ['body' => 'Bonjour'])->assertSessionHas('error');
    asFed($this->sup)->post($c . '/espace-organisation/missions/' . $m->id . '/annulation', ['note' => 'Affiliation terminée'])->assertSessionHas('success');
    expect($m->fresh()->status)->toBe('cancelled');
});
