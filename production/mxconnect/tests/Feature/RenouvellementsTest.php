<?php

/*
 * Écosystème, phase 3, lot P3 (2026-12-12) : renouvellements à venir — échéances de la période par
 * adhérent, date de suspension selon le délai de grâce, rappels tracés (une fois par échéance), export,
 * souscriptions qui se terminent, changements de catégorie d'âge, formules en fin de commercialisation.
 * VRAIE base de mutuelle (ou tables préfixées).
 */

use App\Models\Central\MemberLink;
use App\Models\Social\SocialNotification;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\CoverageRule;
use App\Models\Tenant\Dependent;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\MutualSetting;
use App\Models\Tenant\RenewalReminder;
use App\Models\Tenant\ServiceCategory;
use App\Models\Tenant\Subscription;
use App\Support\ArrearsPolicy;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-12 09:00:00'));
    provisionTestMutual();
    staffUser('tresor@equipe.test', ['treasurer_accountant']);
    staffUser('agent@equipe.test', ['enrollment_agent']);
    staffUser('audit@equipe.test', ['auditor']);
    $this->ids = $this->mutual->run(function () {
        $cat = ServiceCategory::where('code', 'consultation')->value('id');
        $g = Guarantee::create(['code' => 'FAM', 'name' => 'Famille', 'status' => 'active', 'catalog_status' => 'active', 'sale_to' => '2027-01-20']);
        $v = GuaranteeVersion::create(['guarantee_id' => $g->id, 'version_no' => 1, 'valid_from' => '2025-01-01', 'base_contribution_minor' => 3000,
            'periodicity' => 'monthly', 'coverage_rate' => 0, 'copay_rate' => 0, 'observation_days' => 0, 'senior_age' => 60]);
        CoverageRule::create(['guarantee_version_id' => $v->id, 'service_category_id' => $cat, 'label' => 'Consultations', 'beneficiary_category' => 'all', 'coverage_rate' => 80]);
        $mk = function (string $code, string $last, string $birth) use ($v) {
            $m = Member::create(['member_code' => $code, 'first_name' => 'Awa', 'last_name' => $last, 'birth_date' => $birth, 'sex' => 'F',
                'phone' => '690000001', 'status' => 'active', 'joined_at' => '2025-01-01']);
            $s = Subscription::create(['member_id' => $m->id, 'guarantee_version_id' => $v->id, 'contribution_minor' => 3000,
                'effective_date' => '2025-01-01', 'observation_ends_on' => '2025-01-01', 'status' => 'validated', 'captured_by' => 1]);

            return [$m, $s];
        };
        [$a, $sa] = $mk('MUT-REN-A', 'Alpha', '1966-12-30');   // 60 ans le 30/12/2026 → senior
        [$b, $sb] = $mk('MUT-REN-B', 'Bravo', '1980-05-05');
        [$c, $sc] = $mk('MUT-REN-C', 'Charlie', '1985-05-05');
        $sch = fn ($s, $date, $status = 'to_pay') => ContributionSchedule::create(['subscription_id' => $s->id, 'period' => substr($date, 0, 7),
            'year' => (int) substr($date, 0, 4), 'due_minor' => 3000, 'due_date' => $date, 'status' => $status]);
        $a1 = $sch($sa, '2026-12-20');
        $sch($sa, '2027-01-05');
        $sch($sa, '2027-02-25');                 // hors 30 et 60 jours ; dans 90 jours
        $sch($sb, '2026-12-01', 'overdue');     // déjà en retard
        $sch($sb, '2027-01-01');
        $sch($sc, '2026-12-15', 'paid');         // réglée : jamais listée
        Dependent::create(['member_id' => $b->id, 'first_name' => 'Junior', 'last_name' => 'Bravo', 'birth_date' => '2008-12-25', 'sex' => 'M',
            'relationship' => 'child', 'status' => 'active', 'joined_on' => '2025-01-01']);   // 18 ans le 25/12/2026
        if (\Illuminate\Support\Facades\Schema::hasColumn('subscriptions', 'ends_on')) {
            $sc->update(['ends_on' => '2026-12-31']);
        }

        return ['a' => $a->id, 'b' => $b->id, 'c' => $c->id, 'a1' => $a1->id];
    });
    tenancy()->end();
    $this->acc = account('Awa');
    MemberLink::create(['public_account_id' => $this->acc->id, 'mutual_id' => $this->mutual->id, 'member_id' => $this->ids['a'], 'member_code' => 'MUT-REN-A']);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('liste les échéances de la période par adhérent, avec la date de suspension selon le délai de grâce', function () {
    $h = $this->host;
    $r = asAdmin()->get($h . '/renouvellements')->assertOk();
    $r->assertSee('Alpha')->assertSee('Bravo')->assertSee('aucune souscription ne lui succède')
        ->assertSee('2 échéances dans la période')->assertSee('droits suspendus à partir du 21/12/2026 sans règlement')
        ->assertSee('déjà en retard')->assertSee('sans compte MX-CONNECT')
        ->assertSee('Junior Bravo')->assertSee('18 ans le 25/12/2026')->assertSee('Alpha')
        ->assertDontSee('fin de commercialisation le')->assertSee('1 échéance est déjà en retard');
    // Délai de grâce de 10 jours : la date de suspension recule d'autant.
    $this->mutual->run(fn () => MutualSetting::put(ArrearsPolicy::KEY, '10'));
    tenancy()->end();
    asAdmin()->get($h . '/renouvellements')->assertSee('droits suspendus à partir du 31/12/2026 sans règlement');
    // Fenêtre de 90 jours : l'échéance du 25/02 compte ; 60 ans le 30/12 → senior.
    asAdmin()->get($h . '/renouvellements?jours=90')->assertSee('3 échéances dans la période')->assertSee('60 ans le 30/12/2026')
        ->assertSee('fin de commercialisation le 20/01/2027')->assertSee('3 adhérents couverts');
    // Recherche.
    expect(asAdmin()->get($h . '/renouvellements/export.csv?q=Bravo')->getContent())->toContain('MUT-REN-B')->not->toContain('MUT-REN-A');
    // Export CSV.
    $csv = asAdmin()->get($h . '/renouvellements/export.csv')->assertOk();
    expect($csv->headers->get('Content-Type'))->toContain('text/csv');
    expect($csv->getContent())->toContain('MUT-REN-A')->toContain('20/12/2026')->not->toContain('MUT-REN-C');
});

it('envoie un rappel une seule fois par échéance, seulement aux adhérents reliés, sans donnée médicale', function () {
    $h = $this->host;
    as_('tresor@equipe.test')->post($h . '/renouvellements/rappels', ['members' => [$this->ids['a'], $this->ids['b']]])
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'Rappels envoyés : 1.') && str_contains($m, 'relancer par SMS ou appel) : 1.'));
    expect($this->mutual->run(fn () => RenewalReminder::where('member_id', $this->ids['a'])->count()))->toBe(2);   // 20/12 et 05/01
    $n = SocialNotification::where('public_account_id', $this->acc->id)->where('title', 'Rappel de cotisation')->firstOrFail();
    expect($n->body)->toContain('20/12/2026');
    // Deuxième envoi : déjà rappelé, aucune nouvelle notification.
    as_('tresor@equipe.test')->post($h . '/renouvellements/rappels', ['members' => [$this->ids['a']]])
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'Déjà rappelés : 1.'));
    expect(SocialNotification::where('public_account_id', $this->acc->id)->where('title', 'Rappel de cotisation')->count())->toBe(1);
    asAdmin()->get($h . '/renouvellements')->assertSee('rappel envoyé le 12/12/2026');
    asAdmin()->post($h . '/renouvellements/rappels', [])->assertSessionHasErrors('members');
});

it('applique les droits : lecture et export pour l’agent et l’auditeur, rappels réservés', function () {
    $h = $this->host;
    as_('agent@equipe.test')->get($h . '/renouvellements')->assertOk()->assertDontSee('Envoyer un rappel aux adhérents cochés');
    as_('audit@equipe.test')->get($h . '/renouvellements/export.csv')->assertOk();
    as_('audit@equipe.test')->post($h . '/renouvellements/rappels', ['members' => [$this->ids['a']]])->assertForbidden();
    as_('agent@equipe.test')->post($h . '/renouvellements/rappels', ['members' => [$this->ids['a']]])->assertForbidden();
    as_('tresor@equipe.test')->get($h . '/renouvellements')->assertOk()->assertSee('Envoyer un rappel aux adhérents cochés');
});
