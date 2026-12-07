<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Contrat collectif d'une entreprise partenaire, dans la mutuelle (lot E1, 2026-12-19). */
class CollectiveContract extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'employer_share_percent' => 'decimal:2', 'history' => 'array'];

    public const STATUSES = ['active' => 'En vigueur', 'suspended' => 'Suspendu', 'ended' => 'Terminé'];

    public function guarantee() { return $this->belongsTo(Guarantee::class)->withTrashed(); }

    public function workers() { return $this->hasMany(CollectiveContractMember::class); }

    public function requests() { return $this->hasMany(CollectiveRequest::class); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    /** Part patronale d'un montant (unités mineures), arrondie à l'unité ; le reste est la part salariale. */
    public function employerShare(int $minor): int
    {
        return (int) round($minor * (float) $this->employer_share_percent / 100);
    }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -200);
    }
}
