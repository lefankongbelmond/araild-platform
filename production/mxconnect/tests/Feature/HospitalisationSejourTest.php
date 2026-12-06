<?php

/*
 * Écosystème, phase 3, lot P4 (2026-12-13) : hospitalisation et séjour.
 * Séjour ouvert par l'établissement depuis une vérification de droits, soins rattachés, sortie,
 * plafond « par séjour » (ancien calcul : défaut A9 corrigé ; moteur : nouvelle portée « stay »),
 * fiche côté mutuelle (chevauchement, corrections, droits). VRAIE base de mutuelle.
 */

use App\Models\Tenant\ActType;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\Ceiling;
use App\Models\Tenant\CoverageLimit;
use App\Models\Tenant\CoverageRule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\HospitalStay;
use App\Models\Tenant\Member;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\ProviderConvention;
use App\Models\Tenant\RightsCheck;
use App\Models\Tenant\ServiceCategory;
use App\Models\Tenant\Subscription;
use App\Services\ClaimCaptureService;
use App\Services\Tenant\HospitalStayService;

beforeEach(function () {
    provisionTestMutual();
    [$this->version, $this->act] = $this->mutual->run(function () {
        $g = Guarantee::create(['code' => 'HOSP', 'name' => 'Hospitalisation', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 1000,
            'periodicity' => 'monthly', 'coverage_rate' => 80, 'copay_rate' => 20, 'observation_days' => 0]);
        Ceiling::create(['guarantee_version_id' => $v->id, 'act_type_id' => null, 'ceiling_minor' => 20000, 'period' => 'per_stay']);
        $m = Member::create(['member_code' => 'MUT-HOSP-1', 'first_name' => 'Awa', 'last_name' => 'Nkolo', 'birth_date' => '1990-04-02',
            'sex' => 'F', 'status' => 'active', 'joined_at' => '2026-01-01']);
        Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 1000, 'effective_date' => '2026-01-01',
            'observation_ends_on' => '2026-01-01', 'status' => 'validated', 'captured_by' => 1]);

        return [$v, ActType::create(['code' => 'JHOS', 'label' => 'Journée d’hospitalisation', 'category' => 'Hospitalisation'])];
    });
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function stayClinic(string $email, string $name): ProviderConvention
{
    asAdmin()->post(test()->host . '/parametres/prestataires', ['mode' => 'new', 'name' => $name, 'type' => 'hospital'])->assertRedirect();
    $conv = test()->mutual->run(fn () => ProviderConvention::latest('id')->firstOrFail());
    staffUser($email, ['provider'], ['care_provider_id' => $conv->care_provider_id]);

    return $conv;
}

function stayCheck(string $email): int
{
    as_($email)->post(test()->host . '/prestataire/verifier', ['code' => 'MUT-HOSP-1'])->assertSee('Droits ouverts');

    return test()->mutual->run(fn () => RightsCheck::latest('id')->value('id'));
}

it('ouvre un séjour depuis le portail, y rattache les soins et applique le plafond « par séjour »', function () {
    $h = $this->host;
    stayClinic('accueil@hopital-a.test', 'Hôpital A');
    $check = stayCheck('accueil@hopital-a.test');
    as_('accueil@hopital-a.test')->get("$h/prestataire/sejours/ouvrir/$check")->assertOk()->assertSee('Personne hospitalisée');
    as_('accueil@hopital-a.test')->post("$h/prestataire/sejours/ouvrir/$check", ['beneficiary' => 'member', 'kind' => 'full', 'admitted_on' => now()->addDay()->toDateString()])
        ->assertSessionHas('error');
    as_('accueil@hopital-a.test')->post("$h/prestataire/sejours/ouvrir/$check", ['beneficiary' => 'member', 'kind' => 'full', 'admitted_on' => now()->subDays(2)->toDateString(), 'emergency' => '1'])
        ->assertRedirect();
    $stay = $this->mutual->run(fn () => HospitalStay::firstOrFail());
    expect($stay->reference)->toStartWith('SEJ-')->and($stay->emergency)->toBeTrue();
    // Un seul séjour en cours par personne et par établissement.
    as_('accueil@hopital-a.test')->post("$h/prestataire/sejours/ouvrir/$check", ['beneficiary' => 'member', 'kind' => 'full', 'admitted_on' => now()->toDateString()])
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'déjà en cours'));

    $url = "$h/prestataire/sejours/{$stay->id}";
    as_('accueil@hopital-a.test')->get($url)->assertOk()->assertSee('Déclarer des soins pour ce séjour')->assertSee('Enregistrer la sortie');
    // Date avant l'entrée : refusée.
    as_('accueil@hopital-a.test')->post("$url/soins", ['act_type_id' => $this->act->id, 'care_date' => now()->subDays(3)->toDateString(), 'total' => '15000'])
        ->assertSessionHas('error');
    // Deux soins du séjour : 80 % de 15 000 = 12 000, puis le reste du plafond de séjour (20 000) = 8 000.
    as_('accueil@hopital-a.test')->post("$url/soins", ['act_type_id' => $this->act->id, 'care_date' => now()->subDays(2)->toDateString(), 'total' => '15000'])->assertRedirect($url);
    as_('accueil@hopital-a.test')->post("$url/soins", ['act_type_id' => $this->act->id, 'care_date' => now()->subDay()->toDateString(), 'total' => '15000'])->assertRedirect($url);
    $parts = $this->mutual->run(fn () => Prestation::where('hospital_stay_id', $stay->id)->orderBy('id')->pluck('mutual_part_minor')->all());
    expect($parts)->toBe([12000, 8000]);
    // Hors séjour : comportement d'origine (plafond entier à chaque fois).
    as_('accueil@hopital-a.test')->post("$h/prestataire/declarer/$check", ['beneficiary' => 'member', 'act_type_id' => $this->act->id,
        'care_date' => now()->toDateString(), 'total' => '15000'])->assertRedirect();
    expect($this->mutual->run(fn () => Prestation::whereNull('hospital_stay_id')->value('mutual_part_minor')))->toBe(12000);

    // Sortie : pas avant l'entrée, pas avant les soins déjà déclarés ; ensuite plus d'annulation possible.
    as_('accueil@hopital-a.test')->post("$url/sortie", ['discharged_on' => now()->subDays(3)->toDateString()])->assertSessionHas('error');
    as_('accueil@hopital-a.test')->post("$url/sortie", ['discharged_on' => now()->subDays(2)->toDateString()])->assertSessionHas('error');
    as_('accueil@hopital-a.test')->post("$url/sortie", ['discharged_on' => now()->toDateString()])->assertSessionHas('success');
    expect($this->mutual->run(fn () => HospitalStay::find($stay->id)->status))->toBe('discharged');
    as_('accueil@hopital-a.test')->get($url)->assertSee('Sortie enregistrée')->assertSee('2 journées')->assertDontSee('Annuler le séjour');

    // Un autre établissement ne voit pas ce séjour.
    stayClinic('accueil@clinique-b.test', 'Clinique B');
    as_('accueil@clinique-b.test')->get($url)->assertNotFound();
    as_('accueil@clinique-b.test')->get("$h/prestataire/sejours?statut=all")->assertOk()->assertDontSee('Nkolo');
});

it('applique la portée « par séjour » du moteur de prise en charge et la journée d’hospitalisation de jour', function () {
    $ids = $this->mutual->run(function () {
        $cat = ServiceCategory::where('code', 'hospitalization')->value('id');
        $g = Guarantee::create(['code' => 'CAT', 'name' => 'Catalogue', 'status' => 'active', 'catalog_status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 1000,
            'periodicity' => 'monthly', 'coverage_rate' => 0, 'copay_rate' => 0, 'observation_days' => 0]);
        CoverageRule::create(['guarantee_version_id' => $v->id, 'service_category_id' => $cat, 'label' => 'Hospitalisation', 'beneficiary_category' => 'all', 'coverage_rate' => 100]);
        CoverageLimit::create(['guarantee_version_id' => $v->id, 'scope' => 'stay', 'holder' => 'beneficiary', 'amount_minor' => 30000, 'active' => true]);
        $act = ActType::create(['code' => 'HOSJ', 'label' => 'Forfait hospitalisation', 'category' => 'Hospitalisation', 'service_category_id' => $cat]);
        $m = Member::create(['member_code' => 'MUT-HOSP-2', 'first_name' => 'Paul', 'last_name' => 'Ebo', 'birth_date' => '1985-01-01', 'sex' => 'M', 'status' => 'active', 'joined_at' => '2026-01-01']);
        Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 1000, 'effective_date' => '2026-01-01',
            'observation_ends_on' => '2026-01-01', 'status' => 'validated', 'captured_by' => 1]);
        $user = \App\Models\Tenant\User::first();
        $svc = app(HospitalStayService::class);
        $stay = $svc->open($m, null, 77, ['kind' => 'day', 'admitted_on' => now()->toDateString()], $user);
        $cap = function (?int $stayId) use ($m, $act, $user) {
            $c = CareClaim::create(['member_id' => $m->id, 'opened_on' => now()->toDateString(), 'status' => 'open']);

            return app(ClaimCaptureService::class)->capture($c, ['act_type_id' => $act->id, 'provider_id' => 77, 'care_date' => now()->toDateString(),
                'total_minor' => 20000] + ($stayId ? ['hospital_stay_id' => $stayId] : []), $user)['prestation']?->mutual_part_minor;
        };
        $parts = [$cap($stay->id), $cap($stay->id), $cap(null)];
        // Hospitalisation de jour : la sortie a lieu le jour de l'entrée.
        $refused = false;
        try {
            $svc->discharge($stay, now()->addDay()->toDateString(), $user);
        } catch (\App\Services\AccountingRefusal) {
            $refused = true;
        }
        $svc->discharge($stay, now()->toDateString(), $user);

        return ['parts' => $parts, 'refused' => $refused, 'status' => $stay->fresh()->status];
    });
    // 100 % de 20 000, puis le reste du plafond de séjour (30 000 − 20 000) ; hors séjour : plafond entier.
    expect($ids['parts'])->toBe([20000, 10000, 20000])->and($ids['refused'])->toBeTrue()->and($ids['status'])->toBe('discharged');
});

it('montre les séjours à la mutuelle (chevauchement, corrections) selon les droits', function () {
    $h = $this->host;
    $a = stayClinic('accueil@hopital-a.test', 'Hôpital A');
    $b = stayClinic('accueil@clinique-b.test', 'Clinique B');
    as_('accueil@hopital-a.test')->post("$h/prestataire/sejours/ouvrir/" . stayCheck('accueil@hopital-a.test'), ['beneficiary' => 'member', 'kind' => 'full', 'admitted_on' => now()->subDays(3)->toDateString()]);
    as_('accueil@clinique-b.test')->post("$h/prestataire/sejours/ouvrir/" . stayCheck('accueil@clinique-b.test'), ['beneficiary' => 'member', 'kind' => 'full', 'admitted_on' => now()->subDay()->toDateString()]);
    [$sa, $sb] = $this->mutual->run(fn () => HospitalStay::orderBy('id')->get()->all());

    asAdmin()->get("$h/hospitalisations")->assertOk()->assertSee('Hôpital A')->assertSee('Clinique B')->assertSee('Nkolo');
    asAdmin()->get("$h/hospitalisations/{$sa->id}")->assertOk()->assertSee('chevauche un autre séjour')->assertSee($sb->reference);
    // L'établissement ne voit jamais le chevauchement.
    as_('accueil@hopital-a.test')->get("$h/prestataire/sejours/{$sa->id}")->assertDontSee('chevauche');

    staffUser('gest@equipe.test', ['benefits_manager']);
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    staffUser('audit@equipe.test', ['auditor']);
    as_('tresor@equipe.test')->get("$h/hospitalisations")->assertForbidden();
    as_('audit@equipe.test')->get("$h/hospitalisations/{$sa->id}")->assertForbidden();
    as_('gest@equipe.test')->post("$h/hospitalisations/{$sb->id}/annulation", ['note' => 'non'])->assertSessionHas('error');
    as_('gest@equipe.test')->post("$h/hospitalisations/{$sb->id}/annulation", ['note' => 'Ouvert par erreur'])->assertSessionHas('success');
    expect($this->mutual->run(fn () => HospitalStay::find($sb->id)->status))->toBe('cancelled');
    asAdmin()->get("$h/hospitalisations/{$sa->id}")->assertDontSee('chevauche un autre séjour');
    as_('gest@equipe.test')->post("$h/hospitalisations/{$sa->id}/sortie", ['discharged_on' => now()->toDateString()])->assertSessionHas('success');
});
