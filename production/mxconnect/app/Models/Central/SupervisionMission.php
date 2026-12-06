<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Mission de supervision d'une fédération auprès d'une mutuelle affiliée (lot F3, 2026-12-18).
 * Base CENTRALE. Côté mutuelle, toujours lue avec mutual_id = mutuelle courante.
 */
class SupervisionMission extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['planned_from' => 'date', 'planned_to' => 'date', 'closed_at' => 'datetime', 'history' => 'array'];

    public const THEMES = [
        'governance' => 'Gouvernance et vie institutionnelle',
        'finance'    => 'Gestion financière et comptable',
        'benefits'   => 'Prestations et relations avec les prestataires',
        'members'    => 'Adhésions et cotisations',
        'other'      => 'Autre thème',
    ];

    public const STATUSES = ['open' => 'En cours', 'closed' => 'Clôturée', 'cancelled' => 'Annulée'];

    public function organization() { return $this->belongsTo(Organization::class); }

    public function mutual() { return $this->belongsTo(Mutual::class, 'mutual_id'); }

    public function recommendations() { return $this->hasMany(SupervisionRecommendation::class)->orderBy('number'); }

    public function messages() { return $this->hasMany(SupervisionMessage::class)->orderBy('id'); }

    public function themeLabel(): string { return __(self::THEMES[$this->theme] ?? $this->theme); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    public function isOpen(): bool { return $this->status === 'open'; }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -200);
    }
}
