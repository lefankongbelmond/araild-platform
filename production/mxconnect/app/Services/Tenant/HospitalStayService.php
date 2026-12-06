<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Dependent;
use App\Models\Tenant\HospitalStay;
use App\Models\Tenant\Member;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hospitalisation et séjour (écosystème, phase 3, lot P4 — 2026-12-13).
 *
 * Règles :
 *  - un séjour est ouvert par l'établissement depuis une vérification de droits positive (portail) ;
 *    entrée ni dans le futur ni à plus de 30 jours ; un seul séjour EN COURS par personne et par
 *    établissement ;
 *  - hospitalisation de jour : la sortie a lieu le jour de l'entrée ; complète : sortie ≥ entrée et
 *    jamais dans le futur ;
 *  - les soins rattachés doivent concerner la même personne, le même établissement, et être datés
 *    entre l'entrée et la sortie (ou aujourd'hui) ; après la sortie, l'établissement a 30 jours
 *    pour les déclarer ;
 *  - un séjour sans soins peut être annulé (motif) ; un séjour n'est jamais supprimé ;
 *  - aucune donnée médicale (diagnostic, motif) n'est demandée ni stockée.
 * Refus = AccountingRefusal (message affiché tel quel).
 */
class HospitalStayService
{
    public const BACKDATE_DAYS = 30;
    public const DECLARE_AFTER_DISCHARGE_DAYS = 30;

    public static function ready(): bool
    {
        return Schema::hasTable('hospital_stays') && Schema::hasColumn('prestations', 'hospital_stay_id');
    }

    public function open(Member $member, ?Dependent $dependent, int $providerId, array $d, User $by, string $source = 'provider'): HospitalStay
    {
        $kind = array_key_exists($d['kind'] ?? '', HospitalStay::KINDS) ? $d['kind'] : 'full';
        $admitted = Carbon::parse($d['admitted_on'])->startOfDay();
        if ($admitted->gt(Carbon::today())) {
            throw new AccountingRefusal(__('La date d’entrée ne peut pas être dans le futur.'));
        }
        if ($source === 'provider' && $admitted->lt(Carbon::today()->subDays(self::BACKDATE_DAYS))) {
            throw new AccountingRefusal(__('Une entrée de plus de 30 jours se déclare auprès de la mutuelle.'));
        }
        if ($dependent && (int) $dependent->member_id !== (int) $member->id) {
            throw new AccountingRefusal(__('Bénéficiaire inconnu.'));
        }

        return DB::transaction(function () use ($member, $dependent, $providerId, $kind, $admitted, $d, $by, $source) {
            Member::whereKey($member->id)->lockForUpdate()->first();
            $open = HospitalStay::where('care_provider_id', $providerId)->where('member_id', $member->id)
                ->where('dependent_id', $dependent?->id)->where('status', 'open')->first();
            if ($open) {
                throw new AccountingRefusal(__('Un séjour est déjà en cours pour cette personne dans votre établissement (:ref) : enregistrez d’abord sa sortie.', ['ref' => $open->label()]));
            }
            $stay = HospitalStay::create([
                'care_provider_id' => $providerId, 'member_id' => $member->id, 'dependent_id' => $dependent?->id,
                'kind' => $kind, 'admitted_on' => $admitted->toDateString(), 'status' => 'open',
                'emergency' => (bool) ($d['emergency'] ?? false), 'source' => $source, 'opened_by' => $by->id,
            ]);
            $stay->update(['reference' => sprintf('SEJ-%s-%05d', $admitted->format('Y'), $stay->id)]);

            return $stay;
        });
    }

    public function discharge(HospitalStay $stay, string $date, User $by): HospitalStay
    {
        return DB::transaction(function () use ($stay, $date, $by) {
            $s = HospitalStay::whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($s->status !== 'open') {
                throw new AccountingRefusal(__('Ce séjour n’est plus en cours.'));
            }
            $out = Carbon::parse($date)->startOfDay();
            if ($out->gt(Carbon::today())) {
                throw new AccountingRefusal(__('La date de sortie ne peut pas être dans le futur.'));
            }
            if ($out->lt($s->admitted_on)) {
                throw new AccountingRefusal(__('La sortie ne peut pas précéder l’entrée.'));
            }
            if ($s->kind === 'day' && ! $out->isSameDay($s->admitted_on)) {
                throw new AccountingRefusal(__('Une hospitalisation de jour se termine le jour de l’entrée.'));
            }
            $late = $s->prestations()->where('status', '!=', 'rejected')->whereDate('care_date', '>', $out->toDateString())->exists();
            if ($late) {
                throw new AccountingRefusal(__('Des soins de ce séjour sont datés après cette sortie.'));
            }
            $s->update(['discharged_on' => $out->toDateString(), 'status' => 'discharged', 'closed_by' => $by->id]);

            return $s;
        });
    }

    public function cancel(HospitalStay $stay, string $note, User $by): HospitalStay
    {
        if (mb_strlen(trim($note)) < 5) {
            throw new AccountingRefusal(__('Indiquez le motif de l’annulation (5 caractères au moins).'));
        }

        return DB::transaction(function () use ($stay, $note, $by) {
            $s = HospitalStay::whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($s->status !== 'open') {
                throw new AccountingRefusal(__('Seul un séjour en cours peut être annulé.'));
            }
            if ($s->prestations()->where('status', '!=', 'rejected')->exists()) {
                throw new AccountingRefusal(__('Des soins sont rattachés à ce séjour : il ne peut pas être annulé.'));
            }
            $s->update(['status' => 'cancelled', 'cancel_note' => trim($note), 'closed_by' => $by->id]);

            return $s;
        });
    }

    /**
     * Le séjour peut-il recevoir des soins de cette personne, de cet établissement, à cette date ?
     * Renvoie null si oui, sinon le motif (texte traduit).
     */
    public function attachProblem(HospitalStay $stay, int $memberId, ?int $dependentId, int $providerId, string $careDate, bool $fromProvider = true): ?string
    {
        if ($stay->status === 'cancelled') {
            return __('Ce séjour a été annulé.');
        }
        if ((int) $stay->member_id !== $memberId || (int) ($stay->dependent_id ?? 0) !== (int) ($dependentId ?? 0) || (int) $stay->care_provider_id !== $providerId) {
            return __('Ce séjour concerne une autre personne ou un autre établissement.');
        }
        $date = Carbon::parse($careDate)->startOfDay();
        if ($date->lt($stay->admitted_on) || $date->gt($stay->discharged_on ?? Carbon::today())) {
            return __('La date des soins doit être comprise entre l’entrée et la sortie du séjour.');
        }
        if ($fromProvider && $stay->discharged_on && $stay->discharged_on->lt(Carbon::today()->subDays(self::DECLARE_AFTER_DISCHARGE_DAYS))) {
            return __('Plus de 30 jours après la sortie : les soins de ce séjour se déclarent auprès de la mutuelle.');
        }

        return null;
    }

    /** Totaux du séjour (soins non rejetés). */
    public function totals(HospitalStay $stay): array
    {
        $q = $stay->prestations()->where('status', '!=', 'rejected');

        return ['count' => (clone $q)->count(), 'total' => (int) (clone $q)->sum('total_minor'),
            'mutual' => (int) (clone $q)->sum('mutual_part_minor'), 'patient' => (int) (clone $q)->sum('beneficiary_part_minor')];
    }

    /**
     * Autres séjours non annulés de la même personne, dans un AUTRE établissement, dont les dates se
     * chevauchent (signal pour la mutuelle seulement : jamais montré à l'établissement).
     */
    public function overlaps(HospitalStay $stay): Collection
    {
        $end = ($stay->discharged_on ?? Carbon::today())->toDateString();

        return HospitalStay::where('id', '!=', $stay->id)->where('status', '!=', 'cancelled')
            ->where('member_id', $stay->member_id)->where('dependent_id', $stay->dependent_id)
            ->where('care_provider_id', '!=', $stay->care_provider_id)
            ->whereDate('admitted_on', '<=', $end)
            ->where(fn ($w) => $w->whereNull('discharged_on')->orWhereDate('discharged_on', '>=', $stay->admitted_on->toDateString()))
            ->get();
    }
}
