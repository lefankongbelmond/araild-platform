<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Lien organisation ↔ mutuelle (lot S2, 2026-12-07) : affiliation d'une mutuelle à une fédération.
 * Demandé par l'équipe du réseau, il ne devient ACTIF qu'avec l'accord de la mutuelle.
 */
class OrganizationMutualLink extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['history' => 'array', 'decided_at' => 'datetime', 'ended_at' => 'datetime'];

    public const KINDS = [
        'federation_member' => 'Affiliation à une fédération',
        'employer_client'   => 'Entreprise partenaire (contrat collectif)',
    ];

    public function kindLabel(): string { return __(self::KINDS[$this->kind] ?? $this->kind); }

    public const STATUSES = [
        'requested' => 'En attente de l’accord de la mutuelle',
        'active'    => 'Affiliation en vigueur',
        'rejected'  => 'Refusée par la mutuelle',
        'ended'     => 'Terminée',
    ];

    public function organization() { return $this->belongsTo(Organization::class); }

    public function mutual() { return $this->belongsTo(Mutual::class, 'mutual_id'); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -100);
    }
}
