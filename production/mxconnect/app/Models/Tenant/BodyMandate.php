<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Mandat d'une personne dans un organe (lot P2, 2026-12-11). */
class BodyMandate extends Model
{
    protected $guarded = [];
    protected $casts = ['started_on' => 'date', 'ends_on' => 'date', 'ended_on' => 'date'];

    public const ROLES = [
        'president'      => 'Président(e)',
        'vice_president' => 'Vice-président(e)',
        'secretary'      => 'Secrétaire',
        'treasurer'      => 'Trésorier(ère)',
        'auditor'        => 'Commissaire aux comptes',
        'member'         => 'Membre',
        'other'          => 'Autre fonction',
    ];

    public function body() { return $this->belongsTo(GovernanceBody::class, 'governance_body_id'); }

    public function member() { return $this->belongsTo(Member::class); }

    public function isCurrent(): bool { return $this->ended_on === null; }

    /** Échéance dépassée alors que le mandat n'a pas été clos ni renouvelé. */
    public function isOverdue(): bool { return $this->isCurrent() && $this->ends_on && $this->ends_on->lt(today()); }

    public function roleLabel(): string { return __(self::ROLES[$this->role] ?? $this->role); }
}
