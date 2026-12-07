<?php

/*
 * Passerelle CamPay (VERSION 2026.12.31) : réglages chiffrés, facture d'abonnement d'une mutuelle, booster du
 * réseau social, versement à un partenaire (4 yeux). L'API CamPay est SIMULÉE (Http::fake) : aucun appel réel.
 * VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Central\BillingInvoice;
use App\Models\Central\BillingPlan;
use App\Models\Central\CamPayTransaction;
use App\Models\Central\Currency;
use App\Models\Central\NetworkUser;
use App\Models\Central\Organization;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Partner\PartnerPayout;
use App\Models\Social\Advertiser;
use App\Models\Social\Post;
use App\Models\Social\Sponsorship;
use App\Payments\CamPay\CamPayService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

function cpNet(string $role): NetworkUser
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

function cpAsNet(NetworkUser $u): \Illuminate\Foundation\Testing\TestCase
{
    return test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);
}

function cpXaf(): Currency
{
    return Currency::firstOrCreate(['code' => 'XAF'], ['name' => 'Franc CFA (CEMAC)', 'symbol' => 'FCFA', 'minor_unit' => 0]);
}

function cpConfigure(array $flags = ['billing_enabled' => true, 'boosters_enabled' => true, 'payouts_enabled' => true]): void
{
    PaymentGatewaySetting::updateOrCreate(['gateway' => 'campay'], ['mode' => 'demo', 'app_username' => 'app-essai', 'app_password' => 'secret-essai'] + $flags);
    Cache::flush();
}

/** Faux CamPay : la transaction renvoie l'état et le montant indiqués (modifiables d'un appel à l'autre). */
function cpFake(string $status = 'SUCCESSFUL', ?int $amount = null): void
{
    $GLOBALS['cp_fake'] = ['status' => $status, 'amount' => $amount];
    if (! empty($GLOBALS['cp_faked'])) {
        return;   // Http::fake empile les réponses : on n'enregistre qu'une fois par test
    }
    $GLOBALS['cp_faked'] = true;
    Http::fake([
        '*/api/token/' => Http::response(['token' => 'jeton-essai', 'expires_in' => 3600]),
        '*/api/collect/' => fn () => Http::response(['reference' => 'ref-' . \Illuminate\Support\Str::random(8), 'ussd_code' => '*126#', 'operator' => 'MTN']),
        '*/api/withdraw/' => fn () => Http::response(['reference' => 'wd-' . \Illuminate\Support\Str::random(8)]),
        '*/api/transaction/*' => function ($request) {
            $ref = basename(rtrim(parse_url($request->url(), PHP_URL_PATH), '/'));
            $tx = CamPayTransaction::where('reference', $ref)->first();

            return Http::response(['reference' => $ref, 'external_reference' => $tx?->external_reference, 'status' => $GLOBALS['cp_fake']['status'],
                'amount' => $GLOBALS['cp_fake']['amount'] ?? $tx?->amount_minor, 'currency' => 'XAF', 'operator' => 'MTN', 'code' => 'CP-ESSAI-1', 'operator_reference' => '188']);
        },
        '*/api/balance/' => Http::response(['total_balance' => 1500, 'mtn_balance' => 1000, 'orange_balance' => 500, 'currency' => 'XAF']),
    ]);
}

beforeEach(function () {
    $GLOBALS['cp_faked'] = false;
    provisionTestMutual();
    staffUser('tresor@cp.test', ['treasurer_accountant']);
    staffUser('auditeur@cp.test', ['auditor']);
    tenancy()->end();
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('enregistre les identifiants chiffrés, réservés au super-administrateur, et teste la connexion', function () {
    $c = $this->c;
    $sa = cpNet('super_admin');
    cpAsNet($sa)->post($c . '/reseau/paiements/campay', ['mode' => 'demo', 'app_username' => 'mon-app', 'app_password' => 'Tres-Secret-42', 'billing_enabled' => '1'])
        ->assertSessionHas('success');
    $raw = DB::connection('central')->table('payment_gateway_settings')->where('gateway', 'campay')->first();
    expect($raw->app_password)->not->toContain('Tres-Secret-42')->and(PaymentGatewaySetting::find('campay')->app_password)->toBe('Tres-Secret-42')
        ->and(CamPayService::enabledFor('billing_invoice'))->toBeTrue()->and(CamPayService::enabledFor('sponsorship'))->toBeFalse();
    cpAsNet($sa)->get($c . '/reseau/paiements/campay')->assertOk()->assertSee('enregistrés')->assertDontSee('Tres-Secret-42')->assertDontSee('mon-app')
        ->assertSee('/paiements/campay/notification');
    cpFake();
    cpAsNet($sa)->post($c . '/reseau/paiements/campay/essai')->assertSessionHas('success');
    expect(session('success'))->toContain('1');
    // Un admin commercial consulte mais ne modifie pas.
    $com = cpNet('commercial_admin');
    cpAsNet($com)->get($c . '/reseau/paiements/campay')->assertOk();
    cpAsNet($com)->post($c . '/reseau/paiements/campay', ['mode' => 'live'])->assertForbidden();
    cpAsNet(cpNet('moderator'))->get($c . '/reseau/paiements/campay')->assertForbidden();
});

it('règle une facture d’abonnement par Mobile Money, une seule fois, après relecture auprès de CamPay', function () {
    $h = test()->host;
    $xaf = cpXaf();
    $plan = BillingPlan::create(['code' => 'CP' . random_int(100, 999), 'name' => 'Offre essai', 'price_minor' => 25000, 'currency_id' => $xaf->id, 'interval' => 'monthly', 'active' => true]);
    $sub = app(\App\Services\BillingService::class)->subscribe(test()->mutual, $plan);
    $sub->update(['status' => 'past_due']);
    $inv = BillingInvoice::create(['number' => 'F-CP-1', 'mutual_id' => test()->mutual->id, 'billing_subscription_id' => $sub->id, 'amount_minor' => 25000,
        'currency_id' => $xaf->id, 'status' => 'overdue', 'period_start' => now()->subMonth(), 'period_end' => now(), 'issued_on' => now()->subMonth(), 'due_on' => now()->subDays(3)]);

    // CamPay non configuré : pas de bouton.
    asAdmin()->get($h . '/parametres/abonnement')->assertOk()->assertDontSee('Payer par Mobile Money');
    cpConfigure();
    asAdmin()->get($h . '/parametres/abonnement')->assertOk()->assertSee('Payer par Mobile Money');
    as_('auditeur@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv->id . '/payer', ['phone' => '670000000'])->assertForbidden();
    as_('tresor@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv->id . '/payer', ['phone' => '12'])->assertSessionHas('error');

    cpFake('PENDING');
    $res = as_('tresor@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv->id . '/payer', ['phone' => '+237 6 70 00 00 00']);
    $tx = CamPayTransaction::latest('id')->firstOrFail();
    $res->assertRedirect($h . '/parametres/abonnement?paiement=' . $tx->id);
    expect($tx->phone)->toBe('237670000000')->and($tx->amount_minor)->toBe(25000)->and($tx->status)->toBe('pending');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/collect/') && $r['amount'] === '25000' && $r['from'] === '237670000000' && $r['currency'] === 'XAF'
        && $r->header('Authorization')[0] === 'Token jeton-essai');
    // Une 2e demande immédiate est refusée.
    as_('tresor@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv->id . '/payer', ['phone' => '670000000'])->assertSessionHas('error');
    as_('tresor@cp.test')->get($h . '/parametres/abonnement?paiement=' . $tx->id)->assertOk()->assertSee('confirmez le paiement sur votre téléphone');
    expect($inv->fresh()->status)->toBe('overdue');

    // Montant différent renvoyé par CamPay : rien n'est appliqué.
    cpFake('SUCCESSFUL', 100);
    app(CamPayService::class)->refresh($tx->fresh());
    expect($tx->fresh()->status)->toBe('failed')->and($inv->fresh()->status)->toBe('overdue');

    // Nouveau paiement conforme : la notification de CamPay déclenche la relecture → facture payée, abonnement rétabli.
    CamPayTransaction::whereKey($tx->id)->update(['created_at' => now()->subMinutes(5)]);
    cpFake('PENDING');
    as_('tresor@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv->id . '/payer', ['phone' => '690000000']);
    $tx2 = CamPayTransaction::latest('id')->firstOrFail();
    cpFake('SUCCESSFUL');
    $this->get($this->c . '/paiements/campay/notification?reference=' . $tx2->reference . '&status=SUCCESSFUL')->assertOk();
    expect($tx2->fresh()->status)->toBe('successful')->and($tx2->fresh()->applied_at)->not->toBeNull()
        ->and($inv->fresh()->status)->toBe('paid')->and($sub->fresh()->status)->toBe('active');
    $applied = $tx2->fresh()->applied_at;
    app(CamPayService::class)->refresh($tx2->fresh());
    app(CamPayService::class)->apply($tx2->fresh());
    expect($tx2->fresh()->applied_at->equalTo($applied))->toBeTrue();
    as_('tresor@cp.test')->getJson($h . '/parametres/abonnement/paiements/' . $tx2->id)->assertOk()->assertJson(['status' => 'successful']);

    // Une notification forgée (statut « réussi » sans que CamPay le confirme) ne change rien.
    $inv2 = $inv->replicate()->fill(['number' => 'F-CP-2', 'status' => 'issued']);
    $inv2->save();
    cpFake('PENDING');
    as_('tresor@cp.test')->post($h . '/parametres/abonnement/factures/' . $inv2->id . '/payer', ['phone' => '670000000']);
    $tx3 = CamPayTransaction::latest('id')->firstOrFail();
    $this->post($this->c . '/paiements/campay/notification', ['reference' => $tx3->reference, 'status' => 'SUCCESSFUL'])->assertOk();
    expect($inv2->fresh()->status)->toBe('issued')->and($tx3->fresh()->status)->toBe('pending');
});

it('paie un booster par CamPay sans l’activer, puis verse à un partenaire avec validation par une autre personne', function () {
    $c = $this->c;
    $xaf = cpXaf();
    cpConfigure();

    // Booster.
    $acc = account('Annonceur');
    Advertiser::create(['public_account_id' => $acc->id, 'display_name' => 'Boutique Awa', 'phone' => '670000001']);
    $post = Post::create(['mutual_id' => test()->mutual->id, 'type' => 'texte', 'body' => 'Promotion', 'visibility' => 'public', 'status' => 'published', 'published_at' => now()]);
    $sp = Sponsorship::create(['advertiser_id' => Advertiser::where('public_account_id', $acc->id)->value('id'), 'post_id' => $post->id, 'currency_id' => $xaf->id,
        'budget_minor' => 5000, 'cpm_minor' => 500, 'max_impressions' => 10000, 'starts_on' => now(), 'ends_on' => now()->addDays(7), 'status' => 'pending_payment']);
    $this->actingAs($acc, 'member')->get($c . '/annonceur')->assertOk()->assertSee('Payer avec CamPay');
    cpFake('SUCCESSFUL');
    $this->actingAs($acc, 'member')->post($c . '/annonceur/campagnes/' . $sp->id . '/campay', ['phone' => '670000001'])->assertRedirect();
    $tx = CamPayTransaction::where('purpose', 'sponsorship')->firstOrFail();
    $this->actingAs($acc, 'member')->getJson($c . '/annonceur/paiements/' . $tx->id)->assertJson(['status' => 'successful']);
    expect($sp->fresh()->status)->toBe('pending_payment')->and($sp->fresh()->payment_reference)->toBe('CamPay CP-ESSAI-1');
    // Un autre membre ne lit pas ce paiement ; l'annonceur ne peut plus écraser la référence.
    $this->actingAs(account('Autre'), 'member')->getJson($c . '/annonceur/paiements/' . $tx->id)->assertNotFound();
    $this->actingAs($acc, 'member')->post($c . '/annonceur/campagnes/' . $sp->id . '/paiement', ['payment_reference' => 'FAUX-123'])->assertStatus(422);

    // Versement à un partenaire.
    $org = Organization::create(['type' => 'partner', 'name' => 'Relais Ouest', 'status' => 'active']);
    $profile = app(\App\Services\Partner\PartnerProgramService::class)->enable($org, 'Essai');
    $boss = \App\Models\Organization\OrganizationAccount::create(['email' => 'boss@relais.test', 'first_name' => 'Boss', 'last_name' => 'Relais', 'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    \App\Models\Organization\OrganizationMembership::create(['organization_account_id' => $boss->id, 'organization_id' => $org->id, 'role' => 'admin', 'active' => true]);
    $agent = \App\Models\Organization\OrganizationAccount::create(['email' => 'agent@relais.test', 'first_name' => 'Agent', 'last_name' => 'Relais', 'password' => 'MotDePasse-Org-2026', 'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    \App\Models\Organization\OrganizationMembership::create(['organization_account_id' => $agent->id, 'organization_id' => $org->id, 'role' => 'agent', 'active' => true]);
    $com = cpNet('commercial_admin');
    cpAsNet($com)->post($c . '/reseau/partenaires/' . $org->id . '/versements', ['amount' => 20000, 'note' => 'Contrat 2026, décembre'])->assertSessionHas('error');   // pas de numéro
    test()->actingAs($agent->fresh(), 'org')->withSession(['org_mfa_passed' => true])->post($c . '/espace-organisation/programme/numero-de-versement', ['payout_phone' => '699000000'])->assertForbidden();
    test()->actingAs($boss->fresh(), 'org')->withSession(['org_mfa_passed' => true])->post($c . '/espace-organisation/programme/numero-de-versement', ['payout_phone' => '6 99 00 00 00'])->assertSessionHas('success');
    expect($profile->fresh()->payout_phone)->toBe('237699000000');

    cpAsNet($com)->post($c . '/reseau/partenaires/' . $org->id . '/versements', ['amount' => 20000, 'note' => 'Contrat 2026, décembre'])->assertSessionHas('success');
    $po = PartnerPayout::firstOrFail();
    $sa = cpNet('super_admin');
    $sa->assignRole('commercial_admin');
    // Le demandeur ne valide pas (et un admin commercial n'a pas ce droit) ; le refus exige un motif.
    cpAsNet($com)->post($c . '/reseau/partenaires/versements/' . $po->id, ['action' => 'approve'])->assertForbidden();
    cpAsNet($sa)->post($c . '/reseau/partenaires/versements/' . $po->id, ['action' => 'reject', 'note' => 'non'])->assertSessionHas('error');
    cpFake('SUCCESSFUL');
    cpAsNet($sa)->post($c . '/reseau/partenaires/versements/' . $po->id, ['action' => 'approve'])->assertSessionHas('success');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/withdraw/') && $r['to'] === '237699000000' && $r['amount'] === '20000');
    expect($po->fresh()->status)->toBe('paid')->and($po->fresh()->decided_by_name)->toBe($sa->name);
    // Une seule décision : un second clic ne renvoie rien.
    cpAsNet($sa)->post($c . '/reseau/partenaires/versements/' . $po->id, ['action' => 'approve'])->assertSessionHas('error');
    expect(collect(Http::recorded())->filter(fn ($p) => str_ends_with($p[0]->url(), '/api/withdraw/'))->count())->toBe(1);   // envoyé une seule fois
    expect(CamPayTransaction::where('purpose', 'partner_payout')->count())->toBe(1);
    test()->actingAs($agent->fresh(), 'org')->withSession(['org_mfa_passed' => true])->get($c . '/espace-organisation/programme')->assertOk()->assertSee('Versé')->assertSee('20');
});
