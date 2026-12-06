<?php

/*
 * Écosystème, phase 3, lot P5 (2026-12-14) : ruptures de stock déclarées par les établissements
 * (portail), vue de la mutuelle par médicament, signal « délivré pendant une rupture déclarée ».
 * VRAIE base de mutuelle.
 */

use App\Models\Tenant\ActType;
use App\Models\Tenant\Alert;
use App\Models\Tenant\CoverageRule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\Member;
use App\Models\Tenant\ProviderConvention;
use App\Models\Tenant\ServiceCategory;
use App\Models\Tenant\StockOutage;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\User;
use App\Services\Tenant\PharmacyService;

beforeEach(function () {
    provisionTestMutual();
    $this->ids = $this->mutual->run(function () {
        $cat = ServiceCategory::where('code', 'pharmacy')->value('id');
        $g = Guarantee::create(['code' => 'PH', 'name' => 'Pharmacie', 'status' => 'active']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => now()->subYear()->toDateString(),
            'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 0, 'copay_rate' => 0, 'observation_days' => 0]);
        CoverageRule::create(['guarantee_version_id' => $v->id, 'service_category_id' => $cat, 'label' => 'Pharmacie', 'beneficiary_category' => 'all', 'coverage_rate' => 70]);
        $m = Member::create(['member_code' => 'MUT-STOCK-1', 'first_name' => 'Awa', 'last_name' => 'Ngono', 'birth_date' => '1990-04-02',
            'sex' => 'F', 'status' => 'active', 'joined_at' => now()->subYear()->toDateString()]);
        Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000,
            'effective_date' => now()->subYear()->toDateString(), 'status' => 'validated', 'captured_by' => 1]);

        return ['pha' => ActType::create(['code' => 'PHA', 'label' => 'Médicaments', 'category' => 'Pharmacie', 'service_category_id' => $cat])->id,
            'amox' => Medicine::create(['code' => 'AMOX', 'label' => 'Amoxicilline 500 mg', 'reference_price_minor' => 250])->id,
            'para' => Medicine::create(['code' => 'PARA', 'label' => 'Paracétamol 500 mg', 'reference_price_minor' => 100])->id];
    });
    foreach ([['Pharmacie du Centre', 'pharmacy', 'officine@centre.test'], ['CSI Akono', 'health_center', 'accueil@akono.test']] as [$name, $type, $email]) {
        asAdmin()->post($this->host . '/parametres/prestataires', ['mode' => 'new', 'name' => $name, 'type' => $type])->assertRedirect();
        $conv = $this->mutual->run(fn () => ProviderConvention::latest('id')->firstOrFail());
        staffUser($email, ['provider'], ['care_provider_id' => $conv->care_provider_id]);
        $this->pids[$email] = $conv->care_provider_id;
    }
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('déclare, met à jour et termine une rupture depuis le portail ; la mutuelle la voit par médicament', function () {
    $h = $this->host;
    $u = 'officine@centre.test';
    as_($u)->get("$h/prestataire/ruptures")->assertOk()->assertSee('Déclarer une rupture de stock')->assertSee('Aucune rupture en cours.');
    as_($u)->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->addDay()->toDateString()])->assertSessionHas('error');
    as_($u)->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->subDays(31)->toDateString()])->assertSessionHas('error');
    as_($u)->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->subDays(3)->toDateString(), 'expected_on' => now()->subDays(5)->toDateString()])->assertSessionHas('error');
    as_($u)->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->subDays(3)->toDateString(),
        'expected_on' => now()->subDay()->toDateString(), 'note' => 'En attente du fournisseur'])->assertSessionHas('success');
    as_($u)->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->toDateString()])
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'déjà en cours'));
    as_('accueil@akono.test')->post("$h/prestataire/ruptures", ['medicine_id' => $this->ids['amox'], 'started_on' => now()->toDateString()])->assertSessionHas('success');
    $o = $this->mutual->run(fn () => StockOutage::where('care_provider_id', $this->pids[$u])->firstOrFail());
    as_($u)->get("$h/prestataire/ruptures")->assertSee('Amoxicilline 500 mg')->assertSee('retour prévu dépassé')->assertSee('En attente du fournisseur');

    // La mutuelle : un médicament en rupture dans 2 établissements (1 pharmacie conventionnée active).
    asAdmin()->get("$h/ruptures-de-stock")->assertOk()->assertSee('Amoxicilline 500 mg')->assertSee('en rupture dans 2 établissements')
        ->assertSee('(sur 1 pharmacie)')->assertSee('Pharmacie du Centre')->assertSee('CSI Akono');

    // Un autre établissement ne touche pas à cette rupture.
    as_('accueil@akono.test')->post("$h/prestataire/ruptures/{$o->id}/fin", ['ended_on' => now()->toDateString()])->assertNotFound();
    as_($u)->post("$h/prestataire/ruptures/{$o->id}/retour-prevu", ['expected_on' => now()->addWeek()->toDateString()])->assertSessionHas('success');
    as_($u)->post("$h/prestataire/ruptures/{$o->id}/fin", ['ended_on' => now()->subDays(4)->toDateString()])->assertSessionHas('error');
    as_($u)->post("$h/prestataire/ruptures/{$o->id}/fin", ['ended_on' => now()->toDateString()])->assertSessionHas('success');
    as_($u)->post("$h/prestataire/ruptures/{$o->id}/fin", ['ended_on' => now()->toDateString()])->assertSessionHas('error');
    as_($u)->get("$h/prestataire/ruptures")->assertSee('Ruptures terminées')->assertSee('4 jours');
    asAdmin()->get("$h/ruptures-de-stock")->assertSee('en rupture dans 1 établissement');
    asAdmin()->get("$h/ruptures-de-stock?vue=historique")->assertSee('Pharmacie du Centre')->assertSee('Terminées (1)');

    // Droits : l'auditeur consulte, le trésorier non.
    staffUser('audit@equipe.test', ['auditor']);
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    as_('audit@equipe.test')->get("$h/ruptures-de-stock")->assertOk();
    as_('tresor@equipe.test')->get("$h/ruptures-de-stock")->assertForbidden();
});

it('signale une délivrance d’un médicament que la pharmacie a déclaré en rupture, jamais après la fin', function () {
    $pid = $this->pids['officine@centre.test'];
    $codes = $this->mutual->run(function () use ($pid) {
        $user = User::where('email', 'officine@centre.test')->firstOrFail();
        StockOutage::create(['care_provider_id' => $pid, 'medicine_id' => $this->ids['amox'], 'started_on' => now()->subDays(2)->toDateString(), 'status' => 'open']);
        $ph = app(PharmacyService::class);
        $m = Member::first();
        $rx = fn ($ref) => ['reference' => $ref, 'prescriber' => 'Dr Mbarga', 'prescribed_on' => now()->subDay()->toDateString(), 'renewals_allowed' => 0];
        $line = fn ($id) => [['medicine_id' => $id, 'quantity_prescribed' => 2, 'quantity_dispensed' => 2, 'unit_price_minor' => 100]];
        $a = $ph->dispense($m, null, $pid, $this->ids['pha'], $rx('ORD-1'), $line($this->ids['amox']), $user);
        $b = $ph->dispense($m, null, $pid, $this->ids['pha'], $rx('ORD-2'), $line($this->ids['para']), $user);
        StockOutage::query()->update(['status' => 'resolved', 'ended_on' => now()->toDateString()]);
        $c = $ph->dispense($m, null, $pid, $this->ids['pha'], $rx('ORD-3'), $line($this->ids['amox']), $user);
        $code = fn ($r) => Alert::where('object_id', $r['prestation']->id)->get()->pluck('details.code')->all();

        return [$code($a), $code($b), $code($c)];
    });
    expect($codes[0])->toContain('dispensed_during_stockout')
        ->and($codes[1])->not->toContain('dispensed_during_stockout')
        ->and($codes[2])->not->toContain('dispensed_during_stockout');
});
