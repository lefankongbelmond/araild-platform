<?php

namespace App\Services;

use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use Illuminate\Support\Facades\DB;

/**
 * Organisations du réseau et affiliations des mutuelles (écosystème, phase 2, lot S2 — 2026-12-07).
 *
 * Règles :
 *  - un lien concerne une FÉDÉRATION (affiliation) ou, depuis le lot E1, une ENTREPRISE (partenariat
 *    pour un contrat collectif, kind « employer_client »), active, et une mutuelle agréée ;
 *  - un seul lien en cours (demandé ou en vigueur) par couple fédération / mutuelle ;
 *  - le lien ne devient actif qu'avec l'ACCORD de la mutuelle (décision de son administrateur,
 *    dans son back-office) ; un refus est motivé ;
 *  - la mutuelle ou l'équipe du réseau peut mettre fin à une affiliation, avec un motif ;
 *  - aucune donnée d'adhérent ne passe par ces tables. Ce que la fédération pourra consulter
 *    (agrégats seulement) sera défini avec le produit MX-CONNECT FEDERATION (phase 4).
 */
class OrganizationService
{
    public function requestAffiliation(Organization $org, Mutual $mutual, string $by, ?string $note = null): OrganizationMutualLink
    {
        // Fédération → affiliation ; entreprise → partenariat pour un contrat collectif (lot E1, 2026-12-19).
        $kind = match ($org->type) { 'federation' => 'federation_member', 'employer' => 'employer_client', default => null };
        if (! $kind) {
            throw new OrganizationRefusal(__('Seule une fédération ou une entreprise peut être rattachée à une mutuelle.'));
        }
        if ($org->status !== 'active') {
            throw new OrganizationRefusal(__('Cette organisation est suspendue : réactivez-la d’abord.'));
        }
        if ($mutual->status !== 'approved') {
            throw new OrganizationRefusal(__('Seule une mutuelle agréée peut être affiliée.'));
        }

        return DB::connection('central')->transaction(function () use ($org, $mutual, $by, $note, $kind) {
            $open = OrganizationMutualLink::where('organization_id', $org->id)->where('mutual_id', $mutual->id)
                ->whereIn('status', ['requested', 'active'])->lockForUpdate()->first();
            if ($open) {
                throw new OrganizationRefusal($open->status === 'active'
                    ? ($kind === 'employer_client' ? __('Cette entreprise est déjà partenaire de cette mutuelle.') : __('Cette mutuelle est déjà affiliée à cette fédération.'))
                    : __('Une demande d’affiliation est déjà en attente pour cette mutuelle.'));
            }
            $link = new OrganizationMutualLink(['organization_id' => $org->id, 'mutual_id' => $mutual->id, 'kind' => $kind,
                'status' => 'requested', 'request_note' => $note ? trim($note) : null]);
            $link->log('requested', $by, $note);
            $link->save();

            return $link;
        });
    }

    /** Décision de la MUTUELLE (son administrateur) : accepter ou refuser avec un motif. */
    public function decide(OrganizationMutualLink $link, bool $approve, string $by, ?string $note = null): OrganizationMutualLink
    {
        $note = $note !== null ? trim($note) : null;
        if (! $approve && mb_strlen((string) $note) < 5) {
            throw new OrganizationRefusal(__('Indiquez le motif du refus (5 caractères au moins).'));
        }

        return DB::connection('central')->transaction(function () use ($link, $approve, $by, $note) {
            $fresh = OrganizationMutualLink::whereKey($link->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status !== 'requested') {
                throw new OrganizationRefusal(__('Cette demande a déjà été traitée.'));
            }
            $fresh->fill(['status' => $approve ? 'active' : 'rejected', 'decision_note' => $note ?: null,
                'decided_by_name' => mb_substr($by, 0, 180), 'decided_at' => now()]);
            $fresh->log($approve ? 'approved' : 'rejected', $by, $note);
            $fresh->save();

            return $fresh;
        });
    }

    /** Fin d'une affiliation en vigueur (par la mutuelle ou par l'équipe du réseau), motif obligatoire. */
    public function end(OrganizationMutualLink $link, string $by, string $note): OrganizationMutualLink
    {
        if (mb_strlen(trim($note)) < 5) {
            throw new OrganizationRefusal(__('Indiquez le motif (5 caractères au moins).'));
        }

        return DB::connection('central')->transaction(function () use ($link, $by, $note) {
            $fresh = OrganizationMutualLink::whereKey($link->id)->lockForUpdate()->firstOrFail();
            if (! in_array($fresh->status, ['active', 'requested'], true)) {
                throw new OrganizationRefusal(__('Cette affiliation n’est plus en cours.'));
            }
            $fresh->fill(['status' => 'ended', 'ended_at' => now()]);
            $fresh->log('ended', $by, trim($note));
            $fresh->save();

            return $fresh;
        });
    }

    public function setStatus(Organization $org, string $status, string $by, ?string $note = null): void
    {
        if ($status === 'suspended' && mb_strlen(trim((string) $note)) < 5) {
            throw new OrganizationRefusal(__('Indiquez le motif de la suspension (5 caractères au moins).'));
        }
        $org->status = $status;
        $org->log($status === 'suspended' ? 'suspended' : 'reactivated', $by, $note);
        $org->save();
    }
}
