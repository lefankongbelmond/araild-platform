<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Recommandation d'une mission de supervision (lot F3), suivie jusqu'à sa clôture par la fédération. */
class SupervisionRecommendation extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['due_on' => 'date', 'responded_at' => 'datetime', 'closed_at' => 'datetime', 'history' => 'array'];

    public const PRIORITIES = ['low' => 'Faible', 'normal' => 'Normale', 'high' => 'Élevée'];

    public const STATUSES = [
        'open'          => 'À traiter par la mutuelle',
        'in_progress'   => 'En cours de mise en œuvre',
        'done_declared' => 'Déclarée réalisée par la mutuelle',
        'closed'        => 'Levée par la fédération',
        'cancelled'     => 'Retirée par la fédération',
    ];

    /** Statuts qui empêchent de clôturer la mission. */
    public const PENDING = ['open', 'in_progress', 'done_declared'];

    public function mission() { return $this->belongsTo(SupervisionMission::class, 'supervision_mission_id'); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    public function priorityLabel(): string { return __(self::PRIORITIES[$this->priority] ?? $this->priority); }

    public function isPending(): bool { return in_array($this->status, self::PENDING, true); }

    public function isLate(): bool { return $this->isPending() && $this->due_on && $this->due_on->lt(today()); }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -100);
    }
}
