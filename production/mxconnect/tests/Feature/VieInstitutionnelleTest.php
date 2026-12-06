<?php

/*
 * Écosystème, phase 3, lot P2 (2026-12-11) : vie institutionnelle (organes, mandats, réunions, procès-verbaux)
 * et documents officiels versionnés. VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Tenant\BodyMandate;
use App\Models\Tenant\GovernanceBody;
use App\Models\Tenant\GovernanceMeeting;
use App\Models\Tenant\Member;
use App\Models\Tenant\OfficialDocument;
use Illuminate\Http\UploadedFile;

function pdfFile(string $name = 'doc.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
}

beforeEach(function () {
    provisionTestMutual();
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    staffUser('agent@equipe.test', ['enrollment_agent']);
    staffUser('audit@equipe.test', ['auditor']);
    $this->mutual->run(fn () => Member::create(['member_code' => 'MUT-GOV-01', 'first_name' => 'Paul', 'last_name' => 'Etoa', 'birth_date' => '1970-01-01', 'sex' => 'M', 'status' => 'active', 'joined_at' => '2020-01-01']));
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('tient les organes et les mandats, avec les mandats échus signalés', function () {
    $h = $this->host;
    asAdmin()->post($h . '/vie-institutionnelle/organes', ['kind' => 'board', 'name' => 'Conseil d’administration'])->assertRedirect();
    $b = $this->mutual->run(fn () => GovernanceBody::firstOrFail());
    $url = $h . "/vie-institutionnelle/organes/{$b->id}/mandats";
    asAdmin()->post($url, ['person_name' => 'Paul Etoa', 'role' => 'president', 'started_on' => '2024-01-01', 'ends_on' => '2023-12-31'])->assertSessionHas('error');
    asAdmin()->post($url, ['person_name' => 'Paul Etoa', 'role' => 'president', 'started_on' => '2024-01-01', 'member_code' => 'INCONNU'])->assertSessionHas('error');
    asAdmin()->post($url, ['person_name' => 'Paul Etoa', 'role' => 'president', 'started_on' => '2023-01-01', 'ends_on' => now()->subMonth()->toDateString(), 'member_code' => 'MUT-GOV-01'])->assertSessionHas('success');
    asAdmin()->post($url, ['person_name' => 'Marie Ngo', 'role' => 'treasurer', 'started_on' => '2025-01-01'])->assertSessionHas('success');
    $m = $this->mutual->run(fn () => BodyMandate::where('person_name', 'Paul Etoa')->firstOrFail());
    expect($m->member_id)->not->toBeNull()->and($m->isOverdue())->toBeTrue();

    asAdmin()->get($h . '/vie-institutionnelle')->assertOk()->assertSee('Mandats à renouveler')->assertSee('Paul Etoa')->assertSee('2 membres en fonction');
    // Fin d'un mandat : pas dans le futur, jamais supprimé.
    asAdmin()->post($h . "/vie-institutionnelle/mandats/{$m->id}/fin", ['ended_on' => now()->addDay()->toDateString()])->assertSessionHasErrors('ended_on');
    asAdmin()->post($h . "/vie-institutionnelle/mandats/{$m->id}/fin", ['ended_on' => now()->toDateString(), 'end_note' => 'Fin de mandat, élection'])->assertSessionHas('success');
    asAdmin()->post($h . "/vie-institutionnelle/mandats/{$m->id}/fin", ['ended_on' => now()->toDateString()])->assertSessionHas('error');
    asAdmin()->get($h . "/vie-institutionnelle/organes/{$b->id}")->assertOk()->assertSee('Anciens mandats')->assertSee('Fin de mandat, élection');
    expect($this->mutual->run(fn () => BodyMandate::count()))->toBe(2);
});

it('prévoit, tient ou annule une réunion, avec procès-verbal PDF servi en téléchargement isolé', function () {
    $h = $this->host;
    $b = $this->mutual->run(fn () => GovernanceBody::create(['kind' => 'general_assembly', 'name' => 'Assemblée générale', 'active' => true]));
    tenancy()->end();
    asAdmin()->post($h . "/vie-institutionnelle/organes/{$b->id}/reunions", ['kind' => 'ordinary', 'scheduled_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'agenda' => "1. Rapport moral\n2. Comptes"])->assertRedirect();
    $future = $this->mutual->run(fn () => GovernanceMeeting::firstOrFail());
    expect($future->reference)->toStartWith('REU-');
    asAdmin()->post($h . "/vie-institutionnelle/reunions/{$future->id}/tenue", ['attendees_count' => 40])->assertSessionHas('error');   // pas avant sa date
    asAdmin()->post($h . "/vie-institutionnelle/reunions/{$future->id}/annulation", ['note' => 'non'])->assertSessionHas('error');
    asAdmin()->post($h . "/vie-institutionnelle/reunions/{$future->id}/annulation", ['note' => 'Report pour cause de fêtes'])->assertSessionHas('success');
    expect($this->mutual->run(fn () => GovernanceMeeting::find($future->id)->status))->toBe('cancelled');

    $past = $this->mutual->run(fn () => app(\App\Services\Tenant\GovernanceService::class)->planMeeting($b, ['kind' => 'ordinary', 'scheduled_at' => now()->subDay(), 'agenda' => 'Comptes 2025'], \App\Models\Tenant\User::first()));
    tenancy()->end();
    asAdmin()->post($h . "/vie-institutionnelle/reunions/{$past->id}/tenue", ['attendees_count' => 30, 'minutes' => UploadedFile::fake()->createWithContent('pv.pdf', 'pas un pdf')])->assertSessionHas('error');   // contenu contrôlé (%PDF-)
    asAdmin()->post($h . "/vie-institutionnelle/reunions/{$past->id}/tenue", ['attendees_count' => 30, 'quorum_required' => 25, 'decisions' => 'Comptes approuvés à l’unanimité.', 'minutes' => pdfFile('pv.pdf')])->assertSessionHas('success');
    $past = $this->mutual->run(fn () => GovernanceMeeting::find($past->id));
    expect($past->status)->toBe('held')->and($past->quorumReached())->toBeTrue()->and($past->minutes_path)->not->toBeNull();
    asAdmin()->get($h . "/vie-institutionnelle/reunions/{$past->id}")->assertOk()->assertSee('quorum atteint')->assertSee('Comptes approuvés');
    $dl = as_('tresor@equipe.test')->get($h . "/vie-institutionnelle/reunions/{$past->id}/proces-verbal");
    $dl->assertOk()->assertHeader('Content-Security-Policy', 'sandbox');
    expect((string) $dl->headers->get('Cache-Control'))->toContain('no-store');
});

it('versionne les documents officiels et applique les droits de chacun', function () {
    $h = $this->host;
    asAdmin()->post($h . '/documents-officiels', ['category' => 'statutes', 'title' => 'Statuts', 'version_label' => '2020', 'file' => UploadedFile::fake()->createWithContent('s.pdf', 'texte')])->assertSessionHas('error');
    asAdmin()->post($h . '/documents-officiels', ['category' => 'statutes', 'title' => 'Statuts', 'version_label' => '2020', 'file' => pdfFile('statuts.pdf')])->assertRedirect();
    $v1 = $this->mutual->run(fn () => OfficialDocument::firstOrFail());
    asAdmin()->post($h . '/documents-officiels', ['replaces_id' => $v1->id, 'version_label' => '2026', 'effective_on' => '2026-06-01', 'file' => pdfFile('statuts-2026.pdf')])->assertRedirect();
    [$a, $c] = $this->mutual->run(fn () => [OfficialDocument::find($v1->id), OfficialDocument::where('status', 'current')->firstOrFail()]);
    expect($a->status)->toBe('archived')->and($c->replaces_id)->toBe($v1->id)->and($c->title)->toBe('Statuts')->and($c->sha256)->toHaveLength(64);
    // Une version archivée ne se remplace pas.
    asAdmin()->post($h . '/documents-officiels', ['replaces_id' => $v1->id, 'file' => pdfFile()])->assertSessionHas('error');

    // Tout le personnel lit et télécharge les documents ; seul l'administrateur dépose.
    as_('agent@equipe.test')->get($h . '/documents-officiels')->assertOk()->assertSee('Statuts')->assertDontSee('Déposer un document');
    as_('agent@equipe.test')->get($h . "/documents-officiels/{$c->id}")->assertOk();
    as_('audit@equipe.test')->post($h . '/documents-officiels', ['category' => 'other', 'title' => 'X', 'file' => pdfFile()])->assertForbidden();
    // Vie institutionnelle : le trésorier lit, ne modifie pas ; l'agent d'adhésion n'y a pas accès.
    as_('tresor@equipe.test')->get($h . '/vie-institutionnelle')->assertOk();
    as_('tresor@equipe.test')->post($h . '/vie-institutionnelle/organes', ['kind' => 'board', 'name' => 'X'])->assertForbidden();
    as_('agent@equipe.test')->get($h . '/vie-institutionnelle')->assertForbidden();
});
