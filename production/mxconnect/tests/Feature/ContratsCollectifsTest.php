<?php

/*
 * Écosystème, phase 4, lot E1 (2026-12-19) : contrats collectifs des entreprises dans la mutuelle.
 * Partenariat entreprise ↔ mutuelle (accord de la mutuelle), part patronale en %, salariés = adhérents
 * existants avec matricule. VRAIE base de mutuelle.
 */

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveContractMember;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    provisionTestMutual();
    staffUser('agent@equipe.test', ['enrollment_agent']);
    staffUser('audit@equipe.test', ['auditor']);
    $this->ids = $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'ENT', 'name' => 'Formule Entreprise', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        $other = Guarantee::create(['code' => 'AUT', 'name' => 'Autre formule', 'status' => 'active']);
        $vo = GuaranteeVersion::create(['guarantee_id' => $other->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 3000, 'periodicity' => 'monthly', 'coverage_rate' => 70, 'copay_rate' => 30, 'observation_days' => 0]);
        $mk = function ($code, $ver) {
            $m = Member::create(['member_code' => $code, 'first_name' => $code, 'last_name' => 'Salarie', 'birth_date' => '1990-01-01', 'sex' => 'F',
                'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
            if ($ver) {
                Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $ver->id, 'contribution_minor' => 5000,
                    'effective_date' => now()->subMonths(6)->toDateString(), 'status' => 'validated', 'captured_by' => 1]);
            }

            return $m;
        };
        $mk('SAL-1', $v); $mk('SAL-2', $v); $mk('SAL-3', $v); $mk('SAL-4', $vo); $mk('SAL-5', null);

        return ['g' => $g->id];
    });
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    $this->emp = Organization::create(['type' => 'employer', 'name' => 'Brasserie du Littoral', 'status' => 'active']);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('enregistre un contrat collectif après l’accord de la mutuelle et rattache les salariés avec leur matricule', function () {
    $h = $this->host;
    $svc = app(\App\Services\OrganizationService::class);
    $link = $svc->requestAffiliation($this->emp, $this->mutual, 'Réseau', 'Contrat collectif des salariés');
    expect($link->kind)->toBe('employer_client')->and($link->status)->toBe('requested');

    // Pas de contrat tant que la mutuelle n'a pas accepté.
    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $this->emp->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 60,
        'starts_on' => now()->subMonth()->toDateString()])->assertSessionHas('error');
    asAdmin()->get($h . '/parametres/affiliations')->assertOk()->assertSee('Entreprise partenaire (contrat collectif)');
    asAdmin()->post($h . '/parametres/affiliations/' . $link->id . '/decision', ['decision' => 'approve'])->assertSessionHas('success');
    expect($link->fresh()->status)->toBe('active');

    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $this->emp->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 60,
        'starts_on' => now()->subMonth()->toDateString(), 'contact_name' => 'Mme RH'])->assertRedirect();
    $c = $this->mutual->run(fn () => CollectiveContract::firstOrFail());
    expect($c->reference)->toStartWith('CC-')->and((float) $c->employer_share_percent)->toBe(60.0);
    $url = $h . '/contrats-collectifs/' . $c->id;

    // Rattachements : réussi, matricule en double, sans souscription, autre formule, inconnu.
    as_('agent@equipe.test')->post($url . '/salaries', ['member_code' => 'SAL-1', 'employee_number' => 'M001'])->assertSessionHas('success');
    as_('agent@equipe.test')->post($url . '/salaries', ['member_code' => 'SAL-2', 'employee_number' => 'M001'])->assertSessionHas('error');
    as_('agent@equipe.test')->post($url . '/salaries', ['member_code' => 'SAL-5', 'employee_number' => 'M005'])->assertSessionHas('error');
    as_('agent@equipe.test')->post($url . '/salaries', ['member_code' => 'SAL-4', 'employee_number' => 'M004'])->assertSessionHas('error');
    as_('agent@equipe.test')->post($url . '/salaries', ['member_code' => 'INCONNU', 'employee_number' => 'M009'])->assertSessionHas('error');

    // Import CSV : en-tête, une ligne valide, une ligne déjà rattachée, une ligne sans souscription.
    $csv = UploadedFile::fake()->createWithContent('salaries.csv', "matricule;code\nM002;SAL-2\nM010;SAL-1\nM005;SAL-5\n");
    as_('agent@equipe.test')->post($url . '/import', ['file' => $csv])->assertSessionHas('success')->assertSessionHas('import_errors', fn ($e) => count($e) === 2);

    // Répartition : 5 000 par salarié, 60 % à l'employeur.
    $split = $this->mutual->run(fn () => app(\App\Services\Tenant\CollectiveContractService::class)->split($c->fresh()));
    expect($split['totals'])->toBe(['contribution' => 10000, 'employer' => 6000, 'worker' => 4000]);
    asAdmin()->get($url)->assertOk()->assertSee('M001')->assertSee('M002');
    expect(asAdmin()->get($url . '/export')->assertOk()->getContent())->toContain('M001')->toContain('SAL-2');
    $m1 = $this->mutual->run(fn () => Member::where('member_code', 'SAL-1')->value('id'));
    asAdmin()->get($h . '/adherents/' . $m1)->assertOk()->assertSee('Brasserie du Littoral');

    // Un adhérent ne peut pas être dans deux contrats en vigueur.
    $emp2 = Organization::create(['type' => 'employer', 'name' => 'Cimenterie', 'status' => 'active']);
    OrganizationMutualLink::create(['organization_id' => $emp2->id, 'mutual_id' => $this->mutual->id, 'kind' => 'employer_client', 'status' => 'active', 'decided_at' => now()]);
    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $emp2->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 50, 'starts_on' => now()->toDateString()])->assertRedirect();
    $c2 = $this->mutual->run(fn () => CollectiveContract::where('employer_name', 'Cimenterie')->firstOrFail());
    asAdmin()->post($h . '/contrats-collectifs/' . $c2->id . '/salaries', ['member_code' => 'SAL-1', 'employee_number' => 'C1'])->assertSessionHas('error');

    // Sortie, puis fin du contrat : plus aucun salarié actif, aucun nouveau rattachement.
    $w = $this->mutual->run(fn () => CollectiveContractMember::where('employee_number', 'M002')->firstOrFail());
    as_('agent@equipe.test')->post($h . '/contrats-collectifs/salaries/' . $w->id . '/sortie', ['note' => 'Départ de l’entreprise'])->assertSessionHas('success');
    asAdmin()->post($url . '/statut', ['status' => 'ended', 'note' => 'Fin du marché'])->assertSessionHas('success');
    expect($this->mutual->run(fn () => CollectiveContractMember::where('collective_contract_id', $c->id)->where('status', 'active')->count()))->toBe(0);
    asAdmin()->post($url . '/salaries', ['member_code' => 'SAL-3', 'employee_number' => 'M003'])->assertSessionHas('error');
});

it('applique les droits : agent sans création de contrat, auditeur en lecture seule', function () {
    $h = $this->host;
    OrganizationMutualLink::create(['organization_id' => $this->emp->id, 'mutual_id' => $this->mutual->id, 'kind' => 'employer_client', 'status' => 'active', 'decided_at' => now()]);
    as_('agent@equipe.test')->post($h . '/contrats-collectifs', ['organization_id' => $this->emp->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 60, 'starts_on' => now()->toDateString()])->assertForbidden();
    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $this->emp->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 120, 'starts_on' => now()->toDateString()])->assertSessionHasErrors('employer_share_percent');
    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $this->emp->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 40, 'starts_on' => now()->toDateString()])->assertRedirect();
    $c = $this->mutual->run(fn () => CollectiveContract::firstOrFail());
    as_('audit@equipe.test')->get($h . '/contrats-collectifs')->assertOk()->assertSee('Brasserie du Littoral');
    as_('audit@equipe.test')->get($h . '/contrats-collectifs/' . $c->id)->assertOk();
    as_('audit@equipe.test')->post($h . '/contrats-collectifs/' . $c->id . '/salaries', ['member_code' => 'SAL-1', 'employee_number' => 'X'])->assertForbidden();

    // Un lien de FÉDÉRATION ne permet pas de contrat collectif.
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération', 'status' => 'active']);
    OrganizationMutualLink::create(['organization_id' => $fed->id, 'mutual_id' => $this->mutual->id, 'kind' => 'federation_member', 'status' => 'active', 'decided_at' => now()]);
    asAdmin()->post($h . '/contrats-collectifs', ['organization_id' => $fed->id, 'guarantee_id' => $this->ids['g'], 'employer_share_percent' => 40, 'starts_on' => now()->toDateString()])->assertSessionHas('error');
});
