<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Organisation du réseau qui n'est PAS une mutuelle (écosystème, phase 2, lot S2 — 2026-12-07) :
 * fédération ou réseau mutualiste, entreprise ou employeur, partenaire commercial.
 * Base CENTRALE ; ne contient jamais de données d'adhérents.
 */
class Organization extends Model
{
    use SoftDeletes;

    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['history' => 'array'];

    public const TYPES = [
        'federation' => 'Fédération ou réseau mutualiste',
        'employer'   => 'Entreprise ou employeur',
        'partner'    => 'Partenaire commercial',
    ];

    public const LEVELS = [
        'local' => 'Locale', 'regional' => 'Régionale', 'national' => 'Nationale', 'international' => 'Internationale',
    ];

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspendue'];

    /** Types qui ont un espace organisation (lot F1 ; partenaires depuis le lot PA1, 2026-12-30). */
    public const SPACE_TYPES = ['federation', 'employer', 'partner'];

    public function country() { return $this->belongsTo(Country::class); }

    public function links() { return $this->hasMany(OrganizationMutualLink::class); }

    public function isFederation(): bool { return $this->type === 'federation'; }

    public function typeLabel(): string { return __(self::TYPES[$this->type] ?? $this->type); }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -100);
    }
}
