<?php

namespace App\Services\Tenant;

use App\Models\Tenant\CollectiveCall;
use App\Models\Tenant\CollectiveCallLine;
use App\Models\Tenant\CollectiveCallPayment;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\ContributionPayment;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\GuaranteeVersion;
use App\Services\AccountingRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Appel de cotisation groupé à l'employeur et versements de l'employeur (écosystème, phase 4, lot E2b
 * — 2026-12-21), dans la base de la mutuelle.
 *
 * Règles :
 *  - un appel porte sur les échéances NON SOLDÉES (hors droit d'adhésion) des salariés ACTIFS du
 *    contrat, dont la date tombe dans la période choisie (≤ 12 mois) ; aucun montant n'est inventé :
 *    cotisation entière (part salariale précomptée par l'employeur) ou part patronale seule
 *    (pourcentage du contrat, plafonnée au reste dû) ;
 *  - une échéance ne figure que dans UN appel non annulé ; montants figés à l'émission ;
 *  - la plateforme ne détient AUCUN fonds : la mutuelle ENREGISTRE un versement déjà reçu (référence
 *    du virement obligatoire). Il est réparti, échéance la plus ancienne d'abord, en encaissements
 *    ordinaires (ContributionCollectionService::collect : un par salarié et par échéance, reçu ENC-…,
 *    mouvement de trésorerie, mêmes contrôles de date, d'exercice et d'arrêté de caisse) ; tout le
 *    versement est refusé si une seule ligne l'est ;
 *  - le réglé d'un appel est RELU dans les encaissements non annulés : l'annulation « 4 yeux » d'un
 *    encaissement (écran Cotisations) rouvre automatiquement la ligne ;
 *  - annulation d'un appel seulement s'il n'a reçu aucun règlement, avec motif.
 * Refus = AccountingRefusal (message affiché tel quel).
 */
class CollectiveCallService
{
    public const MAX_DAYS = 366;

    public function __construct(private ContributionCollectionService $collection) {}

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('collective_calls');
        } catch (\Throwable) {
            return false;
        }
    }

    public function issue(CollectiveContract $c, string $from, string $to, string $scope, ?string $payBy, ?string $note, int $userId, string $by): CollectiveCall
    {
        $f = Carbon::parse($from)->startOfDay();
        $t = Carbon::parse($to)->startOfDay();
        if ($t->lt($f)) {
            $this->refuse(__('La fin de la période doit suivre son début.'));
        }
        if ($f->diffInDays($t) > self::MAX_DAYS) {
            $this->refuse(__('Un appel couvre au plus 12 mois.'));
        }
        if (! array_key_exists($scope, CollectiveCall::SCOPES)) {
            $this->refuse(__('Choix du montant appelé inconnu.'));
        }
        if ($payBy !== null && $payBy !== '' && Carbon::parse($payBy)->lt(today())) {
            $this->refuse(__('La date limite de règlement ne peut pas être passée.'));
        }

        return DB::transaction(function () use ($c, $f, $t, $scope, $payBy, $note, $userId, $by) {
            $c = CollectiveContract::lockForUpdate()->findOrFail($c->id);   // deux émissions simultanées : l'une attend l'autre
            if ($c->status !== 'active') {
                $this->refuse(__('Ce contrat n’est pas en vigueur : aucun appel possible.'));
            }
            $taken = CollectiveCallLine::whereIn('collective_call_id', CollectiveCall::where('status', 'issued')->select('id'))->pluck('schedule_id')->all();
            $versions = GuaranteeVersion::where('guarantee_id', $c->guarantee_id)->pluck('id');
            $lines = [];
            foreach ($c->workers()->with('member')->where('status', 'active')->orderBy('employee_number')->get() as $w) {
                if (! $w->member) {
                    continue;
                }
                $schedules = ContributionSchedule::query()
                    ->whereHas('subscription', fn ($q) => $q->where('member_id', $w->member_id)->where('status', 'validated')->whereIn('guarantee_version_id', $versions))
                    ->whereBetween('due_date', [$f->toDateString(), $t->toDateString()])
                    ->where('status', '!=', 'paid')->whereNotIn('id', $taken)
                    ->when(Schema::hasColumn('contribution_schedules', 'kind'), fn ($q) => $q->where('kind', '!=', 'membership_fee'))
                    ->withSum('payments', 'amount_minor')->orderBy('due_date')->get();
                foreach ($schedules as $s) {
                    $rest = $s->remainingMinor();
                    $employer = $c->employerShare($s->due_minor);
                    $called = $scope === 'full' ? $rest : min($rest, $employer);
                    if ($called <= 0) {
                        continue;
                    }
                    $lines[] = ['collective_contract_member_id' => $w->id, 'member_id' => $w->member_id, 'schedule_id' => $s->id,
                        'employee_number' => $w->employee_number, 'period' => $s->label(), 'due_date' => $s->due_date->toDateString(),
                        'called_minor' => $called, 'employer_minor' => $employer, 'worker_minor' => $s->due_minor - $employer];
                }
            }
            if ($lines === []) {
                $this->refuse(__('Aucune échéance à appeler sur cette période : pas de salarié actif, échéances déjà réglées ou déjà appelées. Actualisez les échéanciers si la période est à venir.'));
            }
            $call = new CollectiveCall(['reference' => 'APG-TMP-' . bin2hex(random_bytes(6)), 'collective_contract_id' => $c->id,
                'period_from' => $f->toDateString(), 'period_to' => $t->toDateString(), 'scope' => $scope, 'pay_by' => $payBy ?: null,
                'called_minor' => array_sum(array_column($lines, 'called_minor')), 'status' => 'issued', 'note' => $note ?: null, 'created_by' => $userId]);
            $call->log('issued', $by);
            $call->save();
            $call->update(['reference' => 'APG-' . now()->year . '-' . str_pad((string) $call->id, 5, '0', STR_PAD_LEFT)]);
            foreach ($lines as $l) {
                $call->lines()->create($l);
            }

            return $call;
        });
    }

    /**
     * État d'un appel : lignes avec le réglé relu dans les encaissements non annulés, totaux, état.
     *
     * @return array{lines: Collection, called:int, paid:int, rest:int, state:string}
     */
    public function state(CollectiveCall $call): array
    {
        $call->loadMissing('lines.worker.member', 'payments');
        $refs = $call->payments->flatMap(fn ($p) => (array) $p->collection_refs)->filter()->unique()->values()->all();
        $paidBySchedule = $refs === [] ? collect() : ContributionPayment::whereIn('collection_ref', $refs)
            ->selectRaw('schedule_id, sum(amount_minor) as s')->groupBy('schedule_id')->pluck('s', 'schedule_id');
        $lines = $call->lines->sortBy([['due_date', 'asc'], ['employee_number', 'asc']])->values()->map(function (CollectiveCallLine $l) use ($paidBySchedule) {
            $l->paid_minor = min($l->called_minor, (int) ($paidBySchedule[$l->schedule_id] ?? 0));

            return $l;
        });
        $paid = (int) $lines->sum('paid_minor');
        $called = (int) $call->called_minor;
        $state = $call->status === 'cancelled' ? 'cancelled' : ($paid >= $called ? 'paid' : ($paid > 0 ? 'partial' : 'issued'));

        return ['lines' => $lines, 'called' => $called, 'paid' => $paid, 'rest' => max(0, $called - $paid), 'state' => $state];
    }

    /** Versement de l'employeur, réparti en encaissements (échéance la plus ancienne d'abord). */
    public function recordPayment(CollectiveCall $call, int $amountMinor, string $date, string $mode, string $reference, int $userId, string $by): CollectiveCallPayment
    {
        if ($amountMinor <= 0) {
            $this->refuse(__('Le montant doit être supérieur à zéro.'));
        }
        if (! array_key_exists($mode, CollectiveCallPayment::MODES)) {
            $this->refuse(__('Mode d’encaissement inconnu.'));
        }
        if (mb_strlen(trim($reference)) < 2) {
            $this->refuse(__('Indiquez la référence du versement (virement, chèque, transaction).'));
        }

        return DB::transaction(function () use ($call, $amountMinor, $date, $mode, $reference, $userId, $by) {
            $call = CollectiveCall::lockForUpdate()->findOrFail($call->id);
            if ($call->status !== 'issued') {
                $this->refuse(__('Cet appel est annulé : aucun versement possible.'));
            }
            $st = $this->state($call);
            // Reste réellement réglable : ligne restante, plafonnée au reste de l'échéance (réglée entre-temps au guichet ?).
            $plan = [];
            $available = 0;
            foreach ($st['lines'] as $l) {
                $s = ContributionSchedule::withSum('payments', 'amount_minor')->find($l->schedule_id);
                $can = $s ? min($l->called_minor - $l->paid_minor, $s->remainingMinor()) : 0;
                if ($can > 0) {
                    $plan[] = [$l, $can];
                    $available += $can;
                }
            }
            if ($amountMinor > $available) {
                $this->refuse(__('Le montant dépasse ce qui reste à régler sur cet appel (:amount).', ['amount' => $this->currency()->format($available)]));
            }
            $left = $amountMinor;
            $refs = [];
            foreach ($plan as [$l, $can]) {
                if ($left === 0) {
                    break;
                }
                $part = min($left, $can);
                $r = $this->collection->collect(\App\Models\Tenant\Member::findOrFail($l->member_id), $part, $date, $mode, mb_substr($call->reference . ' · ' . trim($reference), 0, 60), $userId, [$l->schedule_id]);
                $refs[] = $r['ref'];
                $left -= $part;
            }
            $p = $call->payments()->create(['amount_minor' => $amountMinor, 'paid_on' => Carbon::parse($date)->toDateString(), 'mode' => $mode,
                'reference' => trim($reference), 'collection_refs' => $refs, 'recorded_by' => $userId]);
            $call->log('payment', $by, $this->currency()->format($amountMinor) . ' · ' . trim($reference));
            $call->save();

            return $p;
        });
    }

    public function cancel(CollectiveCall $call, string $note, string $by): void
    {
        if (mb_strlen(trim($note)) < 5) {
            $this->refuse(__('Indiquez le motif (5 caractères au moins).'));
        }
        DB::transaction(function () use ($call, $note, $by) {
            $call = CollectiveCall::lockForUpdate()->findOrFail($call->id);
            if ($call->status !== 'issued') {
                $this->refuse(__('Cet appel est déjà annulé.'));
            }
            if ($this->state($call)['paid'] > 0) {
                $this->refuse(__('Cet appel a déjà reçu un règlement : il ne peut plus être annulé. Annulez d’abord les encaissements concernés (écran Cotisations).'));
            }
            $call->status = 'cancelled';
            $call->cancel_note = trim($note);
            $call->log('cancelled', $by, trim($note));
            $call->save();
        });
    }

    private function currency(): \App\Models\Central\Currency
    {
        return \App\Models\Central\Currency::on('central')->find(tenant('currency_id')) ?? \App\Models\Central\Currency::on('central')->where('code', 'XAF')->firstOrFail();
    }

    private function refuse(string $message): never
    {
        throw new AccountingRefusal($message);
    }
}
