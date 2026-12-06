<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Message d'une mission de supervision (lot F3). Côté « system », le texte est une clé française
 * traduite à l'affichage (displayBody) ; les messages écrits par une personne restent tels quels.
 */
class SupervisionMessage extends Model
{
    protected $connection = 'central';
    protected $guarded = [];

    /** Phrases système (clé stockée en français, traduite à l'affichage). */
    public const SYSTEM = [
        'Mission ouverte par la fédération.',
        'Mission clôturée par la fédération.',
        'Mission annulée par la fédération.',
    ];

    public function mission() { return $this->belongsTo(SupervisionMission::class, 'supervision_mission_id'); }

    public function displayBody(): string
    {
        return $this->side === 'system' && in_array($this->body, self::SYSTEM, true) ? __($this->body) : (string) $this->body;
    }
}
