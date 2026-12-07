<?php

/*
 * Écosystème, phase 5, lot A3 (2026-12-29) : rapports mensuels par e-mail.
 * Abonnement personnel, aucun envoi sans e-mail configuré, un seul envoi par mois, droits revérifiés.
 */

use App\Mail\SocialMail;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Central\ReportSubscription;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\User;
use App\Services\MonthlyReportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

function rmMailOn(): void
{
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.exemple.test', 'mail.from.address' => 'no-reply@exemple.test']);
    Mail::fake();
}

function rmOrgPerson(Organization $org, string $email, string $role): OrganizationAccount
{
    $a = OrganizationAccount::create(['first_name' => 'Rapport', 'last_name' => 'Mensuel', 'email' => $email, 'password' => 'MotDePasse-Org-2026',
        'active' => true, 'mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
    OrganizationMembership::create(['organization_account_id' => $a->id, 'organization_id' => $org->id, 'role' => $role, 'active' => true]);

    return $a->fresh();
}

beforeEach(function () {
    provisionTestMutual();
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    staffUser('agent@equipe.test', ['enrollment_agent']);
    $this->mutual->run(function () {
        $v = GuaranteeVersion::create(['guarantee_id' => Guarantee::create(['code' => 'FAM', 'name' => 'Famille', 'status' => 'active'])->id,
            'version_no' => 1, 'valid_from' => '2026-01-01', 'base_contribution_minor' => 5000, 'periodicity' => 'monthly', 'coverage_rate' => 70, 'copay_rate' => 30, 'observation_days' => 0]);
        $m = Member::create(['member_code' => 'MUT-RM1', 'first_name' => 'Awa', 'last_name' => 'Rapport', 'birth_date' => '1990-01-01', 'sex' => 'F', 'status' => 'active', 'joined_at' => '2026-01-01']);
        $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 5000, 'effective_date' => '2026-01-01', 'status' => 'validated', 'captured_by' => 1]);
        $sc = ContributionSchedule::create(['subscription_id' => $s->id, 'period' => '2026-06', 'year' => 2026, 'due_minor' => 5000, 'due_date' => '2026-06-05', 'status' => 'paid']);
        ContributionPayment::create(['schedule_id' => $sc->id, 'amount_minor' => 5000, 'paid_on' => '2026-06-10', 'mode' => 'cash']);
    });
    tenancy()->end();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('envoie au personnel abonné le rapport du mois écoulé, une seule fois, et jamais sans e-mail configuré', function () {
    $h = $this->host . '/pilotage/rapport-mensuel';
    as_('agent@equipe.test')->post($h, ['active' => 1])->assertForbidden();           // pas d'accès au pilotage
    as_('tresor@equipe.test')->post($h, ['active' => 1])->assertSessionHas('success');
    tenancy()->end();
    $uid = $this->mutual->run(fn () => User::where('email', 'tresor@equipe.test')->value('id'));
    $sub = ReportSubscription::where(['scope' => 'mutual', 'owner_id' => $this->mutual->id, 'subscriber_id' => $uid])->firstOrFail();
    expect($sub->active)->toBeTrue();

    // E-mail non configuré : rien n'est envoyé ni marqué.
    config(['mail.default' => 'log']);
    Mail::fake();
    $r = app(MonthlyReportService::class)->runDue(Carbon::parse('2026-07-15'));
    expect($r['configured'])->toBeFalse()->and($sub->fresh()->last_period)->toBeNull();
    Mail::assertNothingSent();

    rmMailOn();
    $r = app(MonthlyReportService::class)->runDue(Carbon::parse('2026-07-15'));
    expect($r)->toMatchArray(['sent' => 1, 'failed' => 0, 'revoked' => 0]);
    Mail::assertSent(SocialMail::class, fn (SocialMail $m) => $m->hasTo('tresor@equipe.test')
        && str_contains($m->heading, 'Juin 2026') && str_contains(implode(' ', $m->lines), 'Cotisations encaissées sur le mois')
        && str_contains((string) $m->actionUrl, '/pilotage?periode=libre&du=2026-06-01&au=2026-06-30'));
    expect($sub->fresh())->last_period->toBe('2026-06')->last_status->toBe('sent');

    // Même mois : aucun second envoi.
    expect(app(MonthlyReportService::class)->runDue(Carbon::parse('2026-07-20'))['sent'])->toBe(0);
    Mail::assertSentCount(1);

    // Compte désactivé : le mois suivant, l'abonnement s'arrête sans envoi.
    $this->mutual->run(fn () => User::whereKey($uid)->update(['active' => false]));
    tenancy()->end();
    $r = app(MonthlyReportService::class)->runDue(Carbon::parse('2026-08-02'));
    expect($r['revoked'])->toBe(1)->and($sub->fresh())->active->toBeFalse()->last_status->toBe('revoked');
    Mail::assertSentCount(1);
});

it('envoie un essai réel sur demande et le résumé d’une fédération à ses membres abonnés', function () {
    rmMailOn();
    as_('tresor@equipe.test')->post($this->host . '/pilotage/rapport-mensuel/essai')->assertSessionHas('success');
    tenancy()->end();
    Mail::assertSent(SocialMail::class, fn (SocialMail $m) => $m->hasTo('tresor@equipe.test'));
    expect(ReportSubscription::where('scope', 'mutual')->value('last_period'))->toBeNull();   // l'essai ne consomme pas le mois

    $this->mutual->forceFill(['status' => 'approved'])->save();
    $fed = Organization::create(['type' => 'federation', 'name' => 'Fédération du Rapport', 'status' => 'active']);
    OrganizationMutualLink::create(['organization_id' => $fed->id, 'mutual_id' => $this->mutual->id, 'status' => 'active', 'decided_at' => now()]);
    $a = rmOrgPerson($fed, 'analyste@federation.test', 'analyst');
    $c = rtrim((string) config('app.url'), '/');
    $this->actingAs($a, 'org')->withSession(['org_mfa_passed' => true])->get($c . '/espace-organisation')->assertOk()->assertSee('Rapport mensuel par e-mail');
    $this->actingAs($a, 'org')->withSession(['org_mfa_passed' => true])->post($c . '/espace-organisation/rapport-mensuel', ['active' => 1])->assertSessionHas('success');
    $r = app(MonthlyReportService::class)->runDue(Carbon::parse('2026-07-15'));
    expect($r['sent'])->toBe(1);   // la fédération (le personnel de la mutuelle n'est pas abonné)
    Mail::assertSent(SocialMail::class, fn (SocialMail $m) => $m->hasTo('analyste@federation.test')
        && str_contains($m->heading, 'Fédération du Rapport') && str_contains(implode(' ', $m->lines), 'aucune donnée de santé'));

    // Organisation suspendue : l'abonnement s'arrête.
    $fed->forceFill(['status' => 'suspended'])->save();
    expect(app(MonthlyReportService::class)->runDue(Carbon::parse('2026-08-03'))['revoked'])->toBe(1);
});
