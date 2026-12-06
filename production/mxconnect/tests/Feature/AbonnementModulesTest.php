<?php

/*
 * Écosystème, phase 2, lot S3 (2026-12-08) : catalogue des produits et modules, offres, contrôle
 * d'accès par l'abonnement, consultation seule en cas de suspension, plafond d'adhérents.
 * VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Central\BillingPlan;
use App\Models\Central\BillingSubscription;
use App\Models\Central\Currency;
use App\Models\Central\NetworkUser;
use App\Support\Entitlements;
use App\Support\ProductCatalog;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

function aboNetUser(string $role): NetworkUser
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

function aboPlan(array $attrs = []): BillingPlan
{
    return BillingPlan::create($attrs + ['code' => 'P' . random_int(1000, 9999), 'name' => 'Offre essai', 'price_minor' => 1000000,
        'currency_id' => Currency::query()->value('id'), 'interval' => 'monthly', 'active' => true]);
}

function aboSubscribe(BillingPlan $plan, string $status = 'active'): BillingSubscription
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $s = app(\App\Services\BillingService::class)->subscribe(test()->mutual, $plan);
    $s->update(['status' => $status]);
    Entitlements::forget();

    return $s;
}

beforeEach(function () {
    provisionTestMutual();
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    tenancy()->end();
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    Entitlements::forget();
});

it('range chaque route du back-office dans un module, et passe chacune par le contrôle d’abonnement', function () {
    expect(ProductCatalog::moduleOf('claims.index'))->toBe('benefits')
        ->and(ProductCatalog::moduleOf('portal.verify'))->toBe('benefits')
        ->and(ProductCatalog::moduleOf('accounting.balance'))->toBe('finance')
        ->and(ProductCatalog::moduleOf('reports.dashboard'))->toBe('reporting')
        ->and(ProductCatalog::moduleOf('members.portal.code'))->toBe('member_portal')
        ->and(ProductCatalog::moduleOf('members.store'))->toBe('core')
        ->and(ProductCatalog::moduleOf('contributions.collect'))->toBe('core');
    foreach (Route::getRoutes() as $r) {
        $mw = $r->gatherMiddleware();
        if (in_array(\App\Http\Middleware\TenantRouteAccess::class, $mw, true)) {
            expect($mw)->toContain(\App\Http\Middleware\TenantSubscriptionGuard::class);
        }
    }
});

it('laisse tout ouvert sans abonnement ou avec un plan sans liste de modules', function () {
    $h = $this->host;
    asAdmin()->get($h . '/parametres/abonnement')->assertOk()->assertSee('Aucun abonnement n’est enregistré');
    asAdmin()->put($h . '/parametres/identite', ['locale' => 'fr'])->assertSessionHas('success');

    aboSubscribe(aboPlan(['modules' => null]));
    asAdmin()->get($h . '/recours')->assertOk()->assertDontSee('Consultation seule');
    asAdmin()->put($h . '/parametres/identite', ['locale' => 'fr'])->assertSessionHas('success');
});

it('met un module non inclus en consultation seule, sans toucher au socle', function () {
    $h = $this->host;
    aboSubscribe(aboPlan(['modules' => ['finance'], 'name' => 'Offre Finance']));

    // Consultation : la page s'ouvre, avec le bandeau.
    asAdmin()->get($h . '/recours')->assertOk()->assertSee('Consultation seule')->assertSee('Prestations et tiers payant');
    // Écriture dans le module non inclus : refusée avant le contrôleur.
    asAdmin()->from($h . '/parametres/prestataires')->post($h . '/parametres/prestataires', ['name' => 'Clinique'])
        ->assertRedirect($h . '/parametres/prestataires')->assertSessionHas('error');
    // Socle : l'écriture reste permise.
    asAdmin()->put($h . '/parametres/identite', ['locale' => 'fr'])->assertSessionHas('success');
    // Page Abonnement : offre et modules.
    asAdmin()->get($h . '/parametres/abonnement')->assertOk()->assertSee('Offre Finance')->assertSee('Trésorerie et comptabilité');
    as_('tresor@equipe.test')->get($h . '/parametres/abonnement')->assertOk();
});

it('passe tout le back-office en consultation seule quand l’abonnement est suspendu, exports compris', function () {
    $h = $this->host;
    aboSubscribe(aboPlan(), 'suspended');

    asAdmin()->get($h . '/adherents')->assertOk()->assertSee('Consultation seule');
    asAdmin()->get($h . '/cotisations/export.csv')->assertOk();
    asAdmin()->put($h . '/parametres/identite', ['locale' => 'en'])->assertSessionHas('error');
    asAdmin()->post($h . '/adherents', ['first_name' => 'A'])->assertSessionHas('error');

    // Portail prestataire, mot de passe et signalement : toujours ouverts.
    $this->mutual->run(function () {
        expect(Entitlements::readOnly('portal.verify'))->toBeNull()
            ->and(Entitlements::readOnly('account.password.update'))->toBeNull()
            ->and(Entitlements::readOnly('incidents.store'))->toBeNull()
            ->and(Entitlements::readOnly('contributions.collect')['kind'])->toBe('suspended');
    });
});

it('refuse un nouvel adhérent au-delà du plafond de l’offre', function () {
    $h = $this->host;
    aboSubscribe(aboPlan(['max_members' => 0]));
    asAdmin()->post($h . '/adherents', ['first_name' => 'A'])->assertSessionHas('error');
    expect(session('error'))->toContain('plafond de 0 adhérents');
    asAdmin()->get($h . '/parametres/abonnement')->assertOk()->assertSee('Le plafond est atteint');
});

it('gère offres et statuts côté réseau, avec les droits de chaque rôle', function () {
    $c = $this->c;
    $plan = aboPlan();
    $com = aboNetUser('commercial_admin');
    $as = fn ($u) => test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);

    // Abonner une mutuelle (identifiant textuel : corrigé).
    $as($com)->post($c . '/reseau/facturation/abonner', ['mutual_id' => $this->mutual->id, 'billing_plan_id' => $plan->id])->assertSessionHas('success');
    $sub = BillingSubscription::where('mutual_id', $this->mutual->id)->firstOrFail();
    expect($sub->history[0]['event'])->toBe('subscribed');

    // Modules du plan.
    $as($com)->post($c . '/reseau/facturation/plans/' . $plan->id, ['name' => 'Offre B', 'tier' => 'business', 'scope' => 'selected', 'modules' => ['finance', 'reporting'], 'max_members' => 500])
        ->assertSessionHas('success');
    expect($plan->fresh()->modules)->toBe(['finance', 'reporting'])->and($plan->fresh()->tier)->toBe('business')
        ->and($plan->fresh()->moduleList())->toBe(['core', 'finance', 'reporting']);
    $as($com)->post($c . '/reseau/facturation/plans/' . $plan->id, ['name' => 'Offre B', 'scope' => 'all'])->assertSessionHas('success');
    expect($plan->fresh()->modules)->toBeNull();
    $as($com)->post($c . '/reseau/facturation/plans/' . $plan->id, ['name' => 'Offre B', 'scope' => 'selected', 'modules' => ['inconnu']])->assertSessionHasErrors();

    // Suspension : motif obligatoire, puis réactivation.
    $as($com)->post($c . '/reseau/facturation/abonnements/' . $sub->id . '/statut', ['status' => 'suspended'])->assertSessionHas('error');
    $as($com)->post($c . '/reseau/facturation/abonnements/' . $sub->id . '/statut', ['status' => 'suspended', 'note' => 'Facture impayée'])->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('suspended')->and($sub->fresh()->status_reason)->toBe('Facture impayée');
    $as($com)->post($c . '/reseau/facturation/abonnements/' . $sub->id . '/statut', ['status' => 'active'])->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('active')->and($sub->fresh()->status_reason)->toBeNull()
        ->and(collect($sub->fresh()->history)->pluck('event')->all())->toBe(['subscribed', 'suspended', 'active']);

    // Changer d'offre.
    $other = aboPlan(['name' => 'Offre C']);
    $as($com)->post($c . '/reseau/facturation/abonnements/' . $sub->id . '/offre', ['billing_plan_id' => $other->id])->assertSessionHas('success');
    expect($sub->fresh()->billing_plan_id)->toBe($other->id);

    $as($com)->get($c . '/reseau/facturation/plans')->assertOk()->assertSee('Catalogue des produits MX-CONNECT')->assertSee('MX-CONNECT PARTNERS');
    // L'analyste n'a pas accès à la facturation.
    $an = aboNetUser('analyst');
    $as($an)->post($c . '/reseau/facturation/abonnements/' . $sub->id . '/statut', ['status' => 'active'])->assertForbidden();
});
