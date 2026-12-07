<?php

namespace App\Services;

use App\Mail\SocialMail;
use App\Models\Central\Currency;
use App\Models\Central\Mutual;
use App\Models\Central\ReportSubscription;
use App\Models\Organization\OrganizationMembership;
use App\Models\Tenant\User;
use App\Services\Organization\EmployerIndicatorsService;
use App\Services\Organization\FederationIndicatorsService;
use App\Services\Social\MailService;
use App\Services\Tenant\PilotageService;
use App\Support\Locales;
use App\Support\MailStatus;
use App\Support\TenantAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Rapports mensuels par e-mail (écosystème, phase 5, lot A3 — 2026-12-29).
 *
 * Chaque personne s'abonne ELLE-MÊME (jamais d'abonnement imposé) :
 *  - personnel d'une mutuelle ayant accès au pilotage : chiffres du mois écoulé (PilotageService) ;
 *  - membre d'une fédération : indicateurs du réseau de l'année à date (FederationIndicatorsService) ;
 *  - membre d'une entreprise : tableau de bord RH de l'année à date (EmployerIndicatorsService).
 * Uniquement des totaux, jamais de donnée de santé ni de nom d'adhérent ; le détail reste derrière la
 * connexion (lien dans l'e-mail). Rien n'est envoyé si l'e-mail n'est pas configuré (MailStatus) : aucun
 * envoi simulé. Les droits sont revérifiés à chaque envoi (droit retiré → abonnement arrêté).
 * Idempotent : un seul envoi par abonnement et par mois (réservation atomique de last_period).
 */
class MonthlyReportService
{
    public const MAX_PER_RUN = 300;

    public function __construct(private MailService $mail) {}

    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('report_subscriptions');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function find(string $scope, string $owner, int $subscriber): ?ReportSubscription
    {
        return self::ready() ? ReportSubscription::where(['scope' => $scope, 'owner_id' => $owner, 'subscriber_id' => $subscriber])->first() : null;
    }

    public static function setActive(string $scope, string $owner, int $subscriber, bool $active): ReportSubscription
    {
        $s = ReportSubscription::firstOrNew(['scope' => $scope, 'owner_id' => $owner, 'subscriber_id' => $subscriber]);
        $s->active = $active;
        if ($active && $s->last_status === 'revoked') {
            $s->last_status = null;
        }
        $s->save();

        return $s;
    }

    /** Mois rapporté : le mois civil précédent. */
    public static function period(Carbon $today): Carbon
    {
        return $today->copy()->startOfMonth()->subMonthNoOverflow();
    }

    /** Tâche planifiée : envoie le rapport du mois écoulé aux abonnés qui ne l'ont pas encore reçu. */
    public function runDue(?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        if (! self::ready() || ! MailStatus::configured()) {
            return ['configured' => MailStatus::configured(), 'sent' => 0, 'failed' => 0, 'revoked' => 0];
        }
        $month = self::period($today);
        $key = $month->format('Y-m');
        $out = ['configured' => true, 'sent' => 0, 'failed' => 0, 'revoked' => 0];
        $subs = ReportSubscription::where('active', true)->where(fn ($q) => $q->whereNull('last_period')->orWhere('last_period', '!=', $key))
            ->orderBy('id')->limit(self::MAX_PER_RUN)->get();
        foreach ($subs as $s) {
            // Réservation atomique : deux tâches simultanées n'envoient jamais deux fois.
            $claimed = ReportSubscription::whereKey($s->id)->where('active', true)
                ->where(fn ($q) => $q->whereNull('last_period')->orWhere('last_period', '!=', $key))->update(['last_period' => $key]);
            if (! $claimed) {
                continue;
            }
            $out[$this->deliver($s, $month, $today)]++;
        }

        return $out;
    }

    /** Envoi immédiat (bouton « M'envoyer le rapport maintenant ») : envoi RÉEL, sans toucher à last_period. */
    public function sendNow(ReportSubscription $s, ?Carbon $today = null): string
    {
        if (! MailStatus::configured()) {
            return 'not_configured';
        }
        $today = ($today ?? now())->copy()->startOfDay();
        [$to, $mail] = $this->compose($s, self::period($today), $today) ?? [null, null];

        return $mail && $this->mail->send($to, $mail) ? 'sent' : ($mail ? 'failed' : 'revoked');
    }

    private function deliver(ReportSubscription $s, Carbon $month, Carbon $today): string
    {
        try {
            $composed = $this->compose($s, $month, $today);
        } catch (\Throwable $e) {
            report($e);
            $composed = false;
        }
        if ($composed === null) {
            $s->forceFill(['active' => false, 'last_status' => 'revoked'])->save();

            return 'revoked';
        }
        $ok = $composed !== false && $this->mail->send($composed[0], $composed[1]);
        $s->forceFill(['last_status' => $ok ? 'sent' : 'failed', 'last_sent_at' => $ok ? now() : $s->last_sent_at])->save();

        return $ok ? 'sent' : 'failed';
    }

    /** [adresse, e-mail] ou null si l'abonné n'a plus le droit (ou plus d'adresse). */
    public function compose(ReportSubscription $s, Carbon $month, Carbon $today): ?array
    {
        return $s->scope === 'mutual' ? $this->composeMutual($s, $month) : $this->composeOrganization($s, $today);
    }

    private function composeMutual(ReportSubscription $s, Carbon $month): ?array
    {
        $m = Mutual::find($s->owner_id);
        if (! $m || $m->status === 'suspended') {
            return null;
        }
        $cur = Currency::on('central')->find($m->currency_id);
        $res = $m->run(function () use ($s, $m, $month, $cur) {
            $u = User::find($s->subscriber_id);
            if (! $u || ! ($u->active ?? true) || ! $u->email || ! TenantAccess::can('reports.dashboard', $u)) {
                return null;
            }
            $loc = self::locale($u->getAttributes()['locale'] ?? null);

            return [$u->email, self::inLocale($loc, function () use ($m, $month, $cur, $loc) {
                $p = app(PilotageService::class)->build($month->copy()->startOfDay(), $month->copy()->endOfMonth(), []);
                $money = fn ($v) => $cur ? $cur->format((int) $v) : (string) $v;
                $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', ' ') . ' %';
                $label = ucfirst($month->locale($loc)->translatedFormat('F Y'));
                $from = $month->toDateString();
                $to = $month->copy()->endOfMonth()->toDateString();

                return (new SocialMail(
                    __('[MX-CONNECT] Rapport mensuel :month — :mutual', ['month' => $label, 'mutual' => $m->name]),
                    __('Rapport mensuel de :mutual — :month', ['mutual' => $m->name, 'month' => $label]),
                    [
                        __('Adhérents couverts : :n (dont :s suspendus) · en attente de validation : :p.', ['n' => (int) $p['members']['active'] + (int) $p['members']['suspended'], 's' => (int) $p['members']['suspended'], 'p' => (int) $p['members']['pending']]),
                        __('Cotisations appelées sur le mois : :called · réglées : :paid (recouvrement :rate).', ['called' => $money($p['contributions']['expected']), 'paid' => $money($p['contributions']['paid_on_expected']), 'rate' => $pct($p['contributions']['rate'])]),
                        __('Cotisations encaissées sur le mois : :v · arriérés : :o.', ['v' => $money($p['contributions']['collected']), 'o' => $money($p['contributions']['overdue'])]),
                        __('Prestations validées : :n · prise en charge de la mutuelle : :v · sinistralité : :l.', ['n' => (int) $p['prestations']['validated'], 'v' => $money($p['prestations']['covered']), 'l' => $pct($p['prestations']['loss_ratio'])]),
                        __('Chiffres calculés à l’envoi, avec les mêmes définitions que votre tableau de pilotage. Le détail reste visible seulement après connexion.'),
                    ],
                    __('Ouvrir le tableau de pilotage'),
                    app(MailService::class)->tenantUrl($m, 'pilotage?periode=libre&du=' . $from . '&au=' . $to),
                    __('Vous recevez ce rapport parce que vous l’avez demandé sur le tableau de pilotage. Pour l’arrêter : même page, « Ne plus recevoir ».'),
                ))->locale($loc);
            })];
        });
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        return $res;
    }

    private function composeOrganization(ReportSubscription $s, Carbon $today): ?array
    {
        $mb = OrganizationMembership::with(['organization', 'account'])->find($s->subscriber_id);
        $org = $mb?->organization;
        if (! $mb || ! $mb->active || ! $org || (string) $org->id !== (string) $s->owner_id || $org->status !== 'active'
            || ! in_array($org->type, ['federation', 'employer'], true) || ! $mb->account || ! ($mb->account->active ?? true) || ! $mb->account->email) {
            return null;
        }
        $loc = self::locale($mb->account->getAttributes()['locale'] ?? null);
        $base = rtrim((string) config('app.url'), '/');

        return [$mb->account->email, self::inLocale($loc, function () use ($org, $today, $loc, $base) {
            $year = (int) $today->year;
            $date = $today->format('d/m/Y');
            $currencies = Currency::on('central')->get()->keyBy('id');
            $money = fn ($cid, $v) => ($c = $currencies[$cid] ?? null) ? $c->format((int) $v) : (string) $v;
            if ($org->type === 'federation') {
                $t = app(FederationIndicatorsService::class)->build($org, $year)['totals'];
                $lines = [
                    __('Mutuelles affiliées : :n (chiffres affichés pour :s, masquées sous le seuil : :m).', ['n' => $t['mutuals'], 's' => $t['shown'], 'm' => $t['masked']]),
                    __('Adhérents couverts : :n · bénéficiaires : :b.', ['n' => $t['members']['covered'], 'b' => $t['members']['beneficiaries']]),
                ];
                foreach ($t['by_currency'] as $cid => $b) {
                    $lines[] = __('En :cur : cotisations encaissées :c · prise en charge des soins :p.', ['cur' => $currencies[$cid]->code ?? '—', 'c' => $money($cid, $b['collected']), 'p' => $money($cid, $b['covered'])]);
                }
                $path = '/espace-organisation/indicateurs';
                $heading = __('Indicateurs du réseau de :org — année :year au :date', ['org' => $org->name, 'year' => $year, 'date' => $date]);
            } else {
                $t = app(EmployerIndicatorsService::class)->build($org, $year)['totals'];
                $lines = [
                    __('Salariés rattachés : :n · couverts : :c · suspendus : :s · non couverts : :x.', ['n' => $t['workers']['active'], 'c' => $t['workers']['covered'], 's' => $t['workers']['suspended'], 'x' => $t['workers']['not_covered']]),
                    __('Demandes en attente auprès des mutuelles : :n · appels de cotisation en retard : :r.', ['n' => $t['requests']['pending'], 'r' => $t['calls_overdue']]),
                ];
                foreach ($t['by_currency'] as $cid => $b) {
                    $lines[] = __('En :cur : appelé :a · réglé :p · reste à régler :r.', ['cur' => $currencies[$cid]->code ?? '—', 'a' => $money($cid, $b['calls']['called']), 'p' => $money($cid, $b['calls']['paid']), 'r' => $money($cid, $b['calls']['rest'])]);
                }
                $path = '/espace-organisation/tableau-rh';
                $heading = __('Tableau de bord RH de :org — année :year au :date', ['org' => $org->name, 'year' => $year, 'date' => $date]);
            }
            $lines[] = __('Uniquement des totaux : aucun nom ni aucune donnée de santé. Le détail reste visible seulement après connexion.');

            return (new SocialMail('[MX-CONNECT] ' . $heading, $heading, $lines, __('Ouvrir mon espace organisation'), $base . $path,
                __('Vous recevez ce résumé parce que vous l’avez demandé dans votre espace organisation (tableau de bord). Pour l’arrêter : même page, « Ne plus recevoir ».')))->locale($loc);
        })];
    }

    private static function locale(?string $code): string
    {
        return $code && Locales::isActive($code) ? $code : 'fr';
    }

    private static function inLocale(string $loc, callable $fn)
    {
        $prev = app()->getLocale();
        app()->setLocale($loc);
        try {
            return $fn();
        } finally {
            app()->setLocale($prev);
        }
    }
}
