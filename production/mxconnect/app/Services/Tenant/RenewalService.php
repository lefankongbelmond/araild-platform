<?php

namespace App\Services\Tenant;

use App\Models\Central\Currency;
use App\Models\Central\MemberLink;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\Dependent;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\GuaranteeVersion;
use App\Models\Tenant\Member;
use App\Models\Tenant\RenewalReminder;
use App\Models\Tenant\Subscription;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use App\Support\ArrearsPolicy;
use App\Support\MemberNotifier;
use App\Support\Msg;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renouvellements à venir (écosystème, phase 3, lot P3, 2026-12-12).
 *
 * Dans MX-CONNECT une souscription est CONTINUE : l'échéancier est glissant (12 mois d'avance) et
 * l'adhésion se renouvelle en réglant les échéances suivantes. Il n'existe donc pas de « date de fin
 * d'adhésion » inventée ici : tout ce qui est affiché est DÉRIVÉ des données réelles de la mutuelle :
 *
 *  - dues()       : adhérents actifs dont une échéance non réglée tombe dans la fenêtre (30/60/90 jours),
 *                   avec la date à partir de laquelle leurs droits seraient suspendus (ArrearsPolicy) ;
 *  - endings()    : souscriptions validées qui se TERMINENT dans la fenêtre (changement de formule…) ;
 *  - ageChanges() : bénéficiaires qui changent de catégorie d'âge (6 ans, 18 ans, âge senior de la
 *                   version) — seulement pour les formules à garanties (moteur de prise en charge) ;
 *  - salesEnding(): formules dont la commercialisation s'arrête dans la fenêtre, avec leurs souscripteurs.
 *
 * Rappels : notification dans l'application (adhérent relié à un compte MX-CONNECT), UNE fois par
 * échéance (table renewal_reminders, unique schedule+canal), jamais de donnée médicale. Les adhérents
 * sans compte relié sont comptés et peuvent être relancés via l'export CSV (SMS, appel).
 */
class RenewalService
{
    public const WINDOWS = [30, 60, 90];
    public const MAX_REMIND = 500;

    public static function ready(): bool
    {
        return Schema::hasTable('renewal_reminders');
    }

    public static function window(mixed $days): int
    {
        return in_array((int) $days, self::WINDOWS, true) ? (int) $days : 30;
    }

    /**
     * Échéances non réglées dans [aujourd'hui, aujourd'hui + N], regroupées par adhérent ACTIF dont la
     * souscription est validée. Une ligne par adhérent.
     */
    public function dues(int $days, ?string $search = null): Collection
    {
        $today = now()->startOfDay();
        $end = $today->copy()->addDays($days);

        $schedules = ContributionSchedule::query()
            ->where('status', '!=', 'paid')
            ->whereDate('due_date', '>=', $today->toDateString())
            ->whereDate('due_date', '<=', $end->toDateString())
            ->whereHas('subscription', fn ($q) => $q->where('status', 'validated')
                ->whereHas('member', function ($m) use ($search) {
                    $m->where('status', 'active');
                    if ($search) {
                        $m->where(fn ($w) => $w->where('member_code', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%')->orWhere('first_name', 'like', '%' . $search . '%')
                            ->orWhere('phone', 'like', '%' . $search . '%'));
                    }
                }))
            ->with('subscription.member')->withSum('payments', 'amount_minor')
            ->orderBy('due_date')->orderBy('id')->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        $memberIds = $schedules->map(fn ($s) => $s->subscription->member_id)->unique()->values();
        // Échéances déjà dépassées (retard) : l'adhérent est déjà relancé par l'onglet « En retard ».
        $late = Subscription::query()->whereIn('member_id', $memberIds)
            ->whereHas('schedules', fn ($q) => $q->where('status', '!=', 'paid')->whereDate('due_date', '<', $today->toDateString()))
            ->pluck('member_id')->unique()->flip();
        $linked = $this->linkedMembers($memberIds->all());
        $reminded = RenewalReminder::whereIn('member_id', $memberIds)->selectRaw('member_id, max(created_at) as last_at')
            ->groupBy('member_id')->pluck('last_at', 'member_id');
        $remindedSchedules = RenewalReminder::whereIn('schedule_id', $schedules->pluck('id'))->where('channel', 'app')->pluck('schedule_id')->flip();
        $grace = ArrearsPolicy::graceDays();

        return $schedules->groupBy(fn ($s) => $s->subscription->member_id)->map(function (Collection $rows, $memberId) use ($late, $linked, $reminded, $remindedSchedules, $grace) {
            $first = $rows->first();
            $remaining = $rows->sum(fn ($s) => max(0, (int) $s->due_minor - (int) $s->payments_sum_amount_minor));

            return (object) [
                'member'       => $first->subscription->member,
                'first_due'    => $first->due_date,
                'count'        => $rows->count(),
                'remaining'    => $remaining,
                'suspended_from' => $first->due_date->copy()->addDays($grace + 1),
                'late'         => isset($late[$memberId]),
                'linked'       => isset($linked[$memberId]),
                'last_reminder' => isset($reminded[$memberId]) ? Carbon::parse($reminded[$memberId]) : null,
                'to_remind'    => $rows->reject(fn ($s) => isset($remindedSchedules[$s->id]))->values(),
            ];
        })->sortBy(fn ($r) => $r->first_due->format('Ymd') . str_pad((string) $r->member->id, 10, '0', STR_PAD_LEFT))->values();
    }

    /** Souscriptions validées qui se terminent dans la fenêtre ; « remplacée » si une souscription lui succède. */
    public function endings(int $days): Collection
    {
        if (! Schema::hasColumn('subscriptions', 'ends_on')) {
            return collect();
        }
        $today = now()->toDateString();
        $subs = Subscription::with(['member', 'guaranteeVersion.guarantee'])->where('status', 'validated')
            ->whereDate('ends_on', '>=', $today)->whereDate('ends_on', '<=', now()->addDays($days)->toDateString())
            ->orderBy('ends_on')->limit(200)->get();
        $successors = Schema::hasColumn('subscriptions', 'migrated_from_id')
            ? Subscription::whereIn('migrated_from_id', $subs->pluck('id'))->pluck('migrated_from_id')->flip() : collect();

        return $subs->map(fn ($s) => (object) ['subscription' => $s, 'replaced' => isset($successors[$s->id])]);
    }

    /**
     * Bénéficiaires dont la catégorie d'âge change dans la fenêtre (seuils du moteur de prise en charge :
     * 6 ans, 18 ans, âge senior de la version). Seulement les formules à garanties (hasCatalog) : ailleurs
     * l'âge ne change rien à la prise en charge.
     */
    public function ageChanges(int $days): Collection
    {
        $today = now()->startOfDay();
        $end = $today->copy()->addDays($days);
        $current = $this->currentSubscriptions();
        if ($current->isEmpty()) {
            return collect();
        }
        $catalog = [];
        $out = collect();
        $people = Member::query()->where('status', 'active')->whereIn('id', $current->keys())->get(['id', 'member_code', 'first_name', 'last_name', 'birth_date'])
            ->map(fn ($m) => ['member' => $m, 'person' => $m, 'dependent' => false]);
        $deps = Dependent::query()->where('status', 'active')->whereIn('member_id', $current->keys())->with('member:id,member_code,first_name,last_name')->get()
            ->map(fn ($d) => ['member' => $d->member, 'person' => $d, 'dependent' => true]);

        foreach ($people->concat($deps) as $p) {
            $birth = $p['person']->birth_date;
            $sub = $current[$p['member']->id] ?? null;
            if (! $birth || ! $sub || ! $sub->guaranteeVersion) {
                continue;
            }
            $v = $sub->guaranteeVersion;
            $catalog[$v->id] ??= $v->hasCatalog();
            if (! $catalog[$v->id]) {
                continue;
            }
            $thresholds = [6 => ['child_0_5', 'child_6_17'], 18 => ['child_6_17', 'adult']];
            if ($v->senior_age) {
                $thresholds[(int) $v->senior_age] = ['adult', 'senior'];
            }
            foreach ($thresholds as $age => [$from, $to]) {
                $on = Carbon::parse($birth)->addYears($age)->startOfDay();
                if ($on->betweenIncluded($today, $end)) {
                    $out->push((object) ['member' => $p['member'], 'name' => trim($p['person']->first_name . ' ' . $p['person']->last_name),
                        'dependent' => $p['dependent'], 'on' => $on, 'age' => $age, 'from' => $from, 'to' => $to,
                        'formula' => $v->guarantee?->name]);
                }
            }
        }

        return $out->sortBy(fn ($r) => $r->on->format('Ymd'))->values();
    }

    /** Formules (fiche catalogue) dont la commercialisation s'arrête dans la fenêtre. */
    public function salesEnding(int $days): Collection
    {
        if (! Schema::hasColumn('guarantees', 'sale_to')) {
            return collect();
        }
        $today = now()->toDateString();

        return Guarantee::query()->whereNotNull('sale_to')->whereDate('sale_to', '>=', $today)
            ->whereDate('sale_to', '<=', now()->addDays($days)->toDateString())->orderBy('sale_to')->get()
            ->map(function ($g) use ($today) {
                $versions = GuaranteeVersion::where('guarantee_id', $g->id)->pluck('id');
                $q = Subscription::whereIn('guarantee_version_id', $versions)->where('status', 'validated');
                if (Schema::hasColumn('subscriptions', 'ends_on')) {
                    $q->where(fn ($w) => $w->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
                }

                return (object) ['guarantee' => $g, 'subscribers' => $q->distinct()->count('member_id')];
            });
    }

    /**
     * Envoie un rappel de cotisation (application) aux adhérents choisis, pour leurs échéances de la
     * fenêtre jamais rappelées. Renvoie [notifiés, sans compte relié, déjà rappelés].
     */
    public function remind(array $memberIds, int $days, User $by, Currency $currency): array
    {
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        if ($memberIds === []) {
            throw new AccountingRefusal(__('Choisissez au moins un adhérent.'));
        }
        if (count($memberIds) > self::MAX_REMIND) {
            throw new AccountingRefusal(__('Au plus :n adhérents par envoi.', ['n' => self::MAX_REMIND]));
        }
        $rows = $this->dues($days)->filter(fn ($r) => in_array($r->member->id, $memberIds, true));
        $sent = $noAccount = $already = 0;
        foreach ($rows as $r) {
            if (! $r->linked) {
                $noAccount++;
                continue;
            }
            if ($r->to_remind->isEmpty()) {
                $already++;
                continue;
            }
            $created = DB::transaction(function () use ($r, $by) {
                $n = 0;
                foreach ($r->to_remind as $s) {
                    $n += RenewalReminder::query()->insertOrIgnore([
                        'member_id' => $r->member->id, 'schedule_id' => $s->id, 'due_date' => $s->due_date->toDateString(),
                        'channel' => 'app', 'sent_by' => $by->id, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                return $n;
            });
            if ($created === 0) {   // envoyé entre-temps par quelqu'un d'autre
                $already++;
                continue;
            }
            $first = $r->to_remind->first();
            MemberNotifier::notify($r->member->id, Msg::of('Rappel de cotisation'),
                Msg::of('Votre prochaine échéance de cotisation est le :date : :amount restant à régler.', [
                    'date' => $first->due_date->format('d/m/Y'), 'amount' => $currency->format($r->remaining),
                ]), 'cotisations');
            $sent++;
        }

        return [$sent, $noAccount, $already];
    }

    /** Souscription validée en vigueur aujourd'hui, par adhérent (la plus récente si plusieurs). */
    private function currentSubscriptions(): Collection
    {
        $today = now()->toDateString();
        $q = Subscription::with('guaranteeVersion.guarantee')->where('status', 'validated')->whereNotNull('member_id')
            ->whereDate('effective_date', '<=', $today);
        if (Schema::hasColumn('subscriptions', 'ends_on')) {
            $q->where(fn ($w) => $w->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
        }

        return $q->orderBy('effective_date')->orderBy('id')->get()->keyBy('member_id');
    }

    /** Adhérents reliés à un compte MX-CONNECT (portail adhérent) dans cette mutuelle. */
    private function linkedMembers(array $memberIds): Collection
    {
        if ($memberIds === []) {
            return collect();
        }

        return MemberLink::where('mutual_id', (string) tenant('id'))->whereIn('member_id', $memberIds)->pluck('member_id')->flip();
    }
}
