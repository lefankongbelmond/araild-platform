<?php

namespace App\Services\Partner;

use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerContractAcceptance;
use App\Models\Partner\PartnerContractVersion;
use App\Models\Partner\PartnerMutualLink;
use App\Models\Partner\PartnerProspect;
use App\Services\OrganizationRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6, lot PA2 (VERSION 2027.01.01) : contrat type versionné, acceptation, prospects, mutuelles clientes.
 * Refus métier = OrganizationRefusal (message affiché tel quel).
 */
class PartnerRelationsService
{
    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('partner_mutual_links');
        } catch (\Throwable) {
            return false;
        }
    }

    // ------------------------------------------------------------------ contrat

    /** Brouillon : création ou modification (une version publiée ou remplacée n'est jamais modifiée). */
    public function saveDraft(?PartnerContractVersion $v, array $d, ?string $by): PartnerContractVersion
    {
        if ($v && $v->status !== 'draft') {
            throw new OrganizationRefusal(__('Une version publiée ne se modifie plus : créez une nouvelle version.'));
        }
        if (PartnerContractVersion::where('version', $d['version'])->when($v, fn ($q) => $q->whereKeyNot($v->id))->exists()) {
            throw new OrganizationRefusal(__('Ce numéro de version existe déjà.'));
        }
        $v ??= new PartnerContractVersion(['status' => 'draft']);
        $v->fill(['version' => $d['version'], 'title' => $d['title'], 'body' => $d['body'], 'updated_by_name' => $by])->save();

        return $v;
    }

    public function publish(PartnerContractVersion $v, ?string $by): void
    {
        DB::connection('central')->transaction(function () use ($v, $by) {
            $v = PartnerContractVersion::whereKey($v->id)->lockForUpdate()->firstOrFail();
            if ($v->status !== 'draft') {
                throw new OrganizationRefusal(__('Seul un brouillon peut être publié.'));
            }
            if (preg_match('/À COMPLÉTER|\[À COMPL/u', $v->title . ' ' . $v->body)) {
                throw new OrganizationRefusal(__('Le texte contient encore « À COMPLÉTER » : complétez-le et faites-le valider avant de le publier.'));
            }
            PartnerContractVersion::where('status', 'published')->update(['status' => 'retired', 'updated_at' => now()]);
            $v->update(['status' => 'published', 'published_at' => now(), 'updated_by_name' => $by]);
        });
    }

    /** Acceptation de la version en vigueur par le responsable du partenariat (une fois par version). */
    public function accept(Organization $org, int $accountId, string $name): PartnerContractAcceptance
    {
        $v = PartnerContractVersion::current() ?? throw new OrganizationRefusal(__('Aucun contrat n’est en vigueur pour le moment.'));

        return PartnerContractAcceptance::firstOrCreate(
            ['organization_id' => $org->id, 'partner_contract_version_id' => $v->id],
            ['accepted_by_account_id' => $accountId, 'accepted_by_name' => mb_substr($name, 0, 160), 'body_sha256' => $v->sha(), 'accepted_at' => now()]
        );
    }

    /** Acceptation de la version EN VIGUEUR (null si aucune version publiée ou pas encore acceptée). */
    public function currentAcceptance(int $orgId): ?PartnerContractAcceptance
    {
        $v = self::ready() ? PartnerContractVersion::current() : null;

        return $v ? PartnerContractAcceptance::where('organization_id', $orgId)->where('partner_contract_version_id', $v->id)->first() : null;
    }

    // ------------------------------------------------------------------ prospects

    /** Coordonnées gardées SEULEMENT si la personne a accepté d'être suivie (consentement + façon de l'obtenir). */
    public function saveProspect(Organization $org, ?PartnerProspect $p, array $d, int $accountId, ?string $by): PartnerProspect
    {
        if ($p && (int) $p->organization_id !== (int) $org->id) {
            abort(404);
        }
        $consent = ! empty($d['consent']);
        if ($consent && blank($d['consent_note'] ?? null)) {
            throw new OrganizationRefusal(__('Indiquez comment la personne a accepté d’être suivie (ex. échange téléphonique du 12/01).'));
        }
        if ($d['stage'] === 'lost' && mb_strlen(trim((string) ($d['lost_reason'] ?? ''))) < 3) {
            throw new OrganizationRefusal(__('Indiquez pourquoi le prospect est perdu.'));
        }
        $p ??= new PartnerProspect(['organization_id' => $org->id, 'created_by_account_id' => $accountId]);
        $before = $p->exists ? $p->stage : null;
        $p->fill([
            'name' => $d['name'], 'kind' => $d['kind'], 'city' => $d['city'] ?? null, 'country' => $d['country'] ?? null,
            'contact_name' => $consent ? ($d['contact_name'] ?? null) : null,
            'contact_phone' => $consent ? ($d['contact_phone'] ?? null) : null,
            'contact_email' => $consent ? ($d['contact_email'] ?? null) : null,
            'consent_at' => $consent ? ($p->consent_at ?? now()) : null,
            'consent_note' => $consent ? $d['consent_note'] : null,
            'stage' => $d['stage'], 'next_action_on' => $d['next_action_on'] ?? null, 'notes' => $d['notes'] ?? null,
            'lost_reason' => $d['stage'] === 'lost' ? $d['lost_reason'] : null,
        ]);
        if ($before !== $p->stage) {
            $p->log($before ? 'stage_' . $p->stage : 'created', $by);
        }
        if (! $consent && $p->getOriginal('consent_at')) {
            $p->log('consent_removed', $by);
        }
        $p->save();

        return $p;
    }

    // ------------------------------------------------------------------ mutuelles clientes

    public function attach(Organization $org, string $mutualId, string $startedOn, string $source, ?int $prospectId, ?string $by): PartnerMutualLink
    {
        if ($org->type !== 'partner' || $org->status !== 'active') {
            throw new OrganizationRefusal(__('Seule une organisation partenaire active peut recevoir une mutuelle cliente.'));
        }
        $mutual = Mutual::findOrFail($mutualId);
        if ($prospectId && ! PartnerProspect::where('organization_id', $org->id)->whereKey($prospectId)->exists()) {
            throw new OrganizationRefusal(__('Ce prospect n’appartient pas à ce partenaire.'));
        }
        if (Carbon::parse($startedOn)->isAfter(today()->addDays(31))) {
            throw new OrganizationRefusal(__('La date de début ne peut pas dépasser un mois après aujourd’hui.'));
        }

        return DB::connection('central')->transaction(function () use ($org, $mutual, $startedOn, $source, $prospectId, $by) {
            $existing = PartnerMutualLink::with('organization')->where('active_mutual_id', $mutual->id)->lockForUpdate()->first();
            if ($existing) {
                throw new OrganizationRefusal(__('Cette mutuelle est déjà rattachée au partenaire « :name » depuis le :date : terminez d’abord ce rattachement.',
                    ['name' => $existing->organization?->name, 'date' => $existing->started_on->format('d/m/Y')]));
            }
            $l = new PartnerMutualLink(['organization_id' => $org->id, 'mutual_id' => $mutual->id, 'active_mutual_id' => $mutual->id,
                'status' => 'active', 'started_on' => $startedOn, 'source' => $source, 'partner_prospect_id' => $prospectId, 'created_by_name' => $by]);
            $l->history = [['at' => now()->toIso8601String(), 'event' => 'started', 'by' => $by]];
            $l->save();
            if ($prospectId) {
                PartnerProspect::whereKey($prospectId)->where('stage', '!=', 'won')->update(['stage' => 'won', 'updated_at' => now()]);
            }

            return $l;
        });
    }

    public function end(PartnerMutualLink $l, string $endedOn, string $note, ?string $by): void
    {
        if (mb_strlen(trim($note)) < 5) {
            throw new OrganizationRefusal(__('Indiquez le motif de fin (5 caractères au moins).'));
        }
        DB::connection('central')->transaction(function () use ($l, $endedOn, $note, $by) {
            $l = PartnerMutualLink::whereKey($l->id)->lockForUpdate()->firstOrFail();
            if ($l->status !== 'active') {
                throw new OrganizationRefusal(__('Ce rattachement est déjà terminé.'));
            }
            if (Carbon::parse($endedOn)->lt($l->started_on)) {
                throw new OrganizationRefusal(__('La date de fin ne peut pas précéder la date de début.'));
            }
            $h = (array) $l->history;
            $h[] = ['at' => now()->toIso8601String(), 'event' => 'ended', 'by' => $by, 'note' => $note];
            $l->update(['status' => 'ended', 'active_mutual_id' => null, 'ended_on' => $endedOn, 'end_note' => $note, 'history' => $h]);
        });
    }

    /** Partenaire auquel la mutuelle était rattachée à cette date (sert au calcul des commissions, lot PA3). */
    public static function partnerAt(string $mutualId, string $date): ?PartnerMutualLink
    {
        return PartnerMutualLink::where('mutual_id', $mutualId)->whereDate('started_on', '<=', $date)
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
            ->orderByDesc('started_on')->first();
    }
}
