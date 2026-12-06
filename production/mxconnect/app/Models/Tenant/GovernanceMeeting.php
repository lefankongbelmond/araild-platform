<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Réunion d'un organe : ordre du jour, quorum, décisions, procès-verbal (lot P2, 2026-12-11). */
class GovernanceMeeting extends Model
{
    protected $guarded = [];
    protected $casts = ['scheduled_at' => 'datetime', 'recorded_at' => 'datetime', 'attendees_count' => 'integer', 'quorum_required' => 'integer'];

    public const KINDS = ['ordinary' => 'Ordinaire', 'extraordinary' => 'Extraordinaire'];

    public const STATUSES = ['planned' => 'Prévue', 'held' => 'Tenue', 'cancelled' => 'Annulée'];

    public function body() { return $this->belongsTo(GovernanceBody::class, 'governance_body_id'); }

    public function quorumReached(): ?bool
    {
        return $this->attendees_count === null || ! $this->quorum_required ? null : $this->attendees_count >= $this->quorum_required;
    }

    public function label(): string { return $this->reference ?: 'REU-' . $this->id; }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }
}
