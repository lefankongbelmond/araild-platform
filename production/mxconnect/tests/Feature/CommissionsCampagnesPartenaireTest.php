<?php

/*
 * Phase 6, lots PA3-PA4 (VERSION 2027.01.01) : grille de commissions (aucun taux par défaut), calcul sur les
 * factures PAYÉES des mutuelles rattachées (une fois par facture, dans la durée de récurrence), validation et
 * paiement par deux personnes différentes, facture annulée, bonus de campagne sur ventes payées, relevé mensuel.
 */

use App\Models\Central\BillingInvoice;
use App\Models\Central\BillingPlan;
use App\Models\Central\Country;
use App\Models\Central\Currency;
use App\Models\Central\Mutual;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Partner\PartnerCampaign;
use App\Models\Partner\PartnerCommission;
use App\Services\Partner\PartnerCommissionService;
use App\Services\Partner\PartnerRelationsService;
use Spatie\Permission\Models\Role;

function pa3Net(string $role): NetworkUser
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

function pa3AsNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

function pa3Mutual(string $id, string $name): Mutual
{
    $c = test()->country;

    return Mutual::withoutEvents(fn () => Mutual::create(['id' => $id, 'name' => $name, 'slug' => $id . '-slug', 'country_id' => $c->id,
        'currency_id' => $c->default_currency_id, 'locale_id' => $c->default_locale_id, 'status' => 'approved']));
}

function pa3Invoice(Mutual $m, string $no, string $periodStart, string $status, ?string $paidOn, int $amount = 25000): BillingInvoice
{
    return BillingInvoice::create(['number' => $no, 'mutual_id' => $m->id, 'billing_subscription_id' => test()->subs[$m->id]->id, 'amount_minor' => $amount,
        'currency_id' => test()->xaf->id, 'status' => $status, 'period_start' => $periodStart, 'period_end' => \Illuminate\Support\Carbon::parse($periodStart)->addMonth()->subDay(),
        'issued_on' => $periodStart, 'due_on' => \Illuminate\Support\Carbon::parse($periodStart)->addDays(15), 'paid_on' => $paidOn]);
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
    $this->seed(\Database\Seeders\ConfigReferenceSeeder::class);
    $this->country = Country::where('active', true)->firstOrFail();
    $this->xaf = Currency::where('code', 'XAF')->firstOrFail();
    $this->plan = BillingPlan::create(['code' => 'PA3', 'name' => 'Offre Essentiel', 'price_minor' => 25000, 'currency_id' => $this->xaf->id, 'interval' => 'monthly', 'active' => true]);
    $this->m1 = pa3Mutual('mut_pa3a', 'Mutuelle Alpha');
    $this->m2 = pa3Mutual('mut_pa3b', 'Mutuelle Beta');
    $this->subs = [];
    foreach ([$this->m1, $this->m2] as $m) {
        $this->subs[$m->id] = app(\App\Services\BillingService::class)->subscribe($m, $this->plan, '2026-11-01');
    }
    $this->partner = Organization::create(['type' => 'partner', 'name' => 'Relais Ouest', 'status' => 'active']);
    app(\App\Services\Partner\PartnerProgramService::class)->enable($this->partner, 'Essai');
    app(PartnerRelationsService::class)->attach($this->partner, $this->m1->id, '2026-11-01', 'manual', null, 'Essai');
});

it('calcule une commission par facture payée selon la grille, la fait valider puis payer par deux personnes', function () {
    $c = $this->c;
    $svc = app(PartnerCommissionService::class);
    $i1 = pa3Invoice($this->m1, 'F-1', '2026-11-01', 'paid', '2026-11-05');
    pa3Invoice($this->m1, 'F-2', '2027-12-01', 'paid', '2027-12-03');      // hors des 12 mois après le rattachement
    pa3Invoice($this->m1, 'F-3', '2026-12-01', 'issued', null);            // pas payée
    pa3Invoice($this->m2, 'F-4', '2026-11-01', 'paid', '2026-11-06');      // mutuelle non rattachée

    // Sans grille : aucune commission.
    expect($svc->computeDue()['created'])->toBe(0);
    $admin = pa3Net('araild_admin');
    pa3AsNet(pa3Net('commercial_admin'))->post($c . '/reseau/partenaires/commissions/grille', ['rate' => '10', 'recurrence_months' => 12, 'valid_from' => '2026-01-01'])->assertForbidden();
    pa3AsNet($admin)->post($c . '/reseau/partenaires/commissions/grille', ['rate' => '60', 'recurrence_months' => 12, 'valid_from' => '2026-01-01'])->assertSessionHas('error');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/commissions/grille', ['rate' => '10', 'recurrence_months' => 12, 'valid_from' => '2026-01-01'])->assertSessionHas('success');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/commissions/grille', ['billing_plan_id' => $this->plan->id, 'rate' => '15', 'recurrence_months' => 12, 'valid_from' => '2026-06-01']);

    pa3AsNet($admin)->post($c . '/reseau/partenaires/commissions/calculer')->assertSessionHas('success');
    $svc->computeDue();   // idempotent
    $all = PartnerCommission::all();
    expect($all)->toHaveCount(1)->and($all[0]->billing_invoice_id)->toBe($i1->id)->and($all[0]->rate_bp)->toBe(1500)
        ->and($all[0]->amount_minor)->toBe(3750)->and($all[0]->status)->toBe('pending');

    // Validation par une personne, paiement par une autre (référence obligatoire).
    pa3AsNet($admin)->post($c . '/reseau/partenaires/commissions/valider', ['ids' => [$all[0]->id]])->assertSessionHas('success');
    expect($all[0]->fresh()->status)->toBe('validated');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/' . $this->partner->id . '/commissions/paiement', ['ids' => [$all[0]->id], 'method' => 'mtn', 'reference' => 'MTN-123', 'paid_on' => now()->toDateString()])
        ->assertSessionHas('error');
    $payer = pa3Net('commercial_admin');
    pa3AsNet($payer)->post($c . '/reseau/partenaires/' . $this->partner->id . '/commissions/paiement', ['ids' => [$all[0]->id], 'method' => 'mtn', 'reference' => 'x', 'paid_on' => now()->toDateString()])
        ->assertSessionHas('error');
    pa3AsNet($payer)->post($c . '/reseau/partenaires/' . $this->partner->id . '/commissions/paiement', ['ids' => [$all[0]->id], 'method' => 'campay', 'reference' => 'CP-1', 'paid_on' => now()->toDateString()])
        ->assertSessionHas('error');   // pas de versement CamPay correspondant
    pa3AsNet($payer)->post($c . '/reseau/partenaires/' . $this->partner->id . '/commissions/paiement', ['ids' => [$all[0]->id], 'method' => 'mtn', 'reference' => 'MTN-123', 'paid_on' => now()->toDateString()])
        ->assertSessionHas('success');
    expect($all[0]->fresh()->status)->toBe('paid')->and($svc->wallet($this->partner->id)[$this->xaf->id]['paid'])->toBe(3750);

    // Facture annulée après paiement de la commission : « à régulariser » ; une commission non payée est annulée.
    $i5 = pa3Invoice($this->m1, 'F-5', '2027-01-01', 'paid', '2027-01-04');
    $svc->computeDue();
    $i1->update(['status' => 'void']);
    $i5->update(['status' => 'void']);
    $svc->computeDue();
    expect($all[0]->fresh()->status)->toBe('to_recover')
        ->and(PartnerCommission::where('billing_invoice_id', $i5->id)->value('status'))->toBe('cancelled');

    // Espace partenaire : le responsable voit ses commissions, l'agent non.
    $boss = OrganizationAccount::create(['email' => 'boss@pa3.test', 'first_name' => 'Boss', 'last_name' => 'P', 'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $boss->id, 'organization_id' => $this->partner->id, 'role' => 'admin', 'active' => true]);
    $agent = OrganizationAccount::create(['email' => 'agent@pa3.test', 'first_name' => 'Agent', 'last_name' => 'P', 'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $agent->id, 'organization_id' => $this->partner->id, 'role' => 'agent', 'active' => true]);
    $as = fn ($a) => test()->actingAs($a->fresh(), 'org')->withSession(['org_mfa_passed' => true]);
    $as($boss)->get($c . '/espace-organisation/programme/commissions')->assertOk()->assertSee('F-1')->assertSee('MTN-123')->assertDontSee('F-4');
    $as($agent)->get($c . '/espace-organisation/programme/commissions')->assertForbidden();
    $as($boss)->get($c . '/espace-organisation/programme/releve?mois=2026-11')->assertOk()->assertSee('F-1');
    $x = $as($boss)->get($c . '/espace-organisation/programme/releve/export?mois=2026-11');
    $x->assertOk();
    expect(substr($x->getContent(), 0, 2))->toBe('PK');
    pa3AsNet(pa3Net('moderator'))->get($c . '/reseau/partenaires/commissions')->assertForbidden();
});

it('crée un bonus de campagne seulement pour des ventes payées pendant la période, une seule fois', function () {
    $c = $this->c;
    $admin = pa3Net('araild_admin');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/campagnes', ['name' => 'Rentrée', 'starts_on' => '2026-10-01', 'ends_on' => '2026-11-30',
        'target_clients' => 1, 'bonus' => '50000', 'currency_id' => $this->xaf->id])->assertSessionHas('success');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/campagnes', ['name' => 'Future', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(),
        'target_clients' => 1, 'bonus' => '1000', 'currency_id' => $this->xaf->id]);
    $camp = PartnerCampaign::where('name', 'Rentrée')->firstOrFail();
    $future = PartnerCampaign::where('name', 'Future')->firstOrFail();
    $svc = app(PartnerCommissionService::class);

    // Mutuelle rattachée pendant la campagne mais facture payée APRÈS : rien.
    pa3Invoice($this->m1, 'F-10', '2026-12-01', 'paid', '2026-12-02');
    expect($svc->campaignProgress($camp, $this->partner->id))->toBe(0);
    pa3Invoice($this->m1, 'F-11', '2026-11-01', 'paid', '2026-11-20');
    expect($svc->campaignProgress($camp, $this->partner->id))->toBe(1);

    pa3AsNet($admin)->post($c . '/reseau/partenaires/campagnes/' . $future->id . '/cloturer')->assertSessionHas('error');   // pas encore finie
    pa3AsNet($admin)->post($c . '/reseau/partenaires/campagnes/' . $camp->id . '/cloturer')->assertSessionHas('success');
    pa3AsNet($admin)->post($c . '/reseau/partenaires/campagnes/' . $camp->id . '/cloturer')->assertSessionHas('error');
    $bonus = PartnerCommission::where('kind', 'bonus')->get();
    expect($bonus)->toHaveCount(1)->and($bonus[0]->amount_minor)->toBe(50000)->and($bonus[0]->status)->toBe('pending')
        ->and($camp->fresh()->status)->toBe('closed');
    pa3AsNet(pa3Net('commercial_admin'))->post($c . '/reseau/partenaires/campagnes', ['name' => 'X', 'starts_on' => '2026-01-01', 'ends_on' => '2026-02-01',
        'target_clients' => 1, 'bonus' => '1', 'currency_id' => $this->xaf->id])->assertForbidden();
    pa3AsNet($admin)->get($c . '/reseau/partenaires/campagnes')->assertOk()->assertSee('Rentrée')->assertSee('Relais Ouest');
    $x = pa3AsNet($admin)->get($c . '/reseau/partenaires/' . $this->partner->id . '/releve?mois=2026-11&format=csv');
    $x->assertOk();
    expect($x->getContent())->toContain('Bonus de campagne')->toContain('Rentrée');
});
