<?php

/*
 * Écosystème, phase 5, lot C3a (2026-12-25) : annuaire public des établissements de soins
 * (choix de l'établissement, fiche publique, mutuelles conventionnées, page de la mutuelle).
 */

use App\Models\Central\CareProvider;
use App\Models\Central\Country;
use App\Models\Provider\ProviderAffiliation;
use App\Models\Social\MutualProfile;

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('publie un établissement seulement s’il le choisit, avec les mutuelles conventionnées et sans donnée privée', function () {
    provisionTestMutual();
    $c = rtrim((string) config('app.url'), '/');
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    $conv = conventioned('Clinique Sainte-Élise');
    tenancy()->end();
    $pid = $conv->care_provider_id;
    $admin = proAccount('direction@elise.test', $pid, 'admin');
    CareProvider::find($pid)->forceFill(['bank_details' => ['account_number' => 'CM21-SECRET-998877']])->save();

    // Pas encore choisi : invisible.
    $this->get($c . '/etablissements')->assertOk()->assertDontSee('Clinique Sainte-Élise');
    $this->get($c . '/etablissements/' . $pid)->assertNotFound();

    asPro($admin)->post($c . '/espace-prestataire/etablissement', ['name' => 'Clinique Sainte-Élise', 'type' => 'clinic', 'locality' => 'Bafoussam',
        'specialties' => 'Pédiatrie, Échographie', 'phone' => '+237 699 11 22 33', 'public_listing' => '1', 'hours' => ['mon' => '8 h – 17 h']])->assertSessionHas('success');
    expect(CareProvider::find($pid)->public_listing)->toBeTrue()->and(CareProvider::find($pid)->public_listed_at)->not->toBeNull();

    $this->get($c . '/etablissements?q=pédiatrie')->assertOk()->assertSee('Clinique Sainte-Élise')->assertSee('1 mutuelle conventionnée');
    $this->get($c . '/etablissements?q=ECHOGRAPHIE+bafoussam')->assertOk()->assertSee('Clinique Sainte-Élise');   // sans accent ni majuscule
    $this->get($c . '/etablissements?q=radiologie')->assertOk()->assertDontSee('Clinique Sainte-Élise');
    $this->get($c . '/etablissements?q=Échographie&ville=Bafoussam')->assertOk()->assertSee('Clinique Sainte-Élise');
    $this->get($c . '/etablissements?type=pharmacy')->assertOk()->assertDontSee('Clinique Sainte-Élise');
    $this->get($c . '/etablissements/' . $pid)->assertOk()->assertSee('Clinique Sainte-Élise')->assertSee('+237 699 11 22 33')
        ->assertSee('8 h – 17 h')->assertSee($this->mutual->name)->assertDontSee('SECRET')->assertDontSee('direction@elise.test');
    $this->get($c . '/mutuelles/' . $this->mutual->slug . '?onglet=a-propos')->assertOk()->assertSee('Établissements conventionnés')->assertSee('Clinique Sainte-Élise');

    // Mutuelle suspendue : n'apparaît plus comme conventionnée.
    $this->mutual->forceFill(['status' => 'suspended'])->save();
    $this->get($c . '/etablissements/' . $pid)->assertOk()->assertDontSee($this->mutual->name);
    $this->mutual->forceFill(['status' => 'approved'])->save();

    // Case décochée : retiré de l'annuaire.
    asPro($admin)->post($c . '/espace-prestataire/etablissement', ['name' => 'Clinique Sainte-Élise', 'type' => 'clinic'])->assertSessionHas('success');
    $this->get($c . '/etablissements/' . $pid)->assertNotFound();
    $this->get($c . '/mutuelles/' . $this->mutual->slug . '?onglet=a-propos')->assertOk()->assertDontSee('Clinique Sainte-Élise');
});

it('cache les établissements inactifs ou en attente et ne montre que les conventions en place', function () {
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
    $base = ['country_id' => $this->country->id, 'type' => 'pharmacy', 'locality' => 'Douala', 'public_listing' => true];
    $ok = CareProvider::create(['name' => 'Pharmacie du Port', 'active' => true, 'registration_status' => 'approved'] + $base);
    CareProvider::create(['name' => 'Pharmacie Fermée', 'active' => false, 'registration_status' => 'approved'] + $base);
    CareProvider::create(['name' => 'Pharmacie En Attente', 'active' => true, 'registration_status' => 'pending'] + $base);

    $m1 = mutualPage();
    $m2 = mutualPage();
    $m2->update(['name' => 'Mutuelle Demande En Cours']);
    ProviderAffiliation::create(['care_provider_id' => $ok->id, 'mutual_id' => $m1->id, 'status' => 'approved']);
    ProviderAffiliation::create(['care_provider_id' => $ok->id, 'mutual_id' => $m2->id, 'status' => 'requested']);

    $this->get(route('social.providers', ['ville' => 'Douala']))->assertOk()->assertSee('Pharmacie du Port')
        ->assertDontSee('Pharmacie Fermée')->assertDontSee('Pharmacie En Attente');
    $this->get(route('social.provider', $ok->id))->assertOk()->assertSee($m1->name)->assertDontSee('Mutuelle Demande En Cours');
    foreach (CareProvider::where('name', '!=', 'Pharmacie du Port')->pluck('id') as $id) {
        $this->get(route('social.provider', $id))->assertNotFound();
    }
});
