<?php

namespace App\Models\Partner;

use Illuminate\Database\Eloquent\Model;

/** Prospect suivi par un partenaire (lot PA2). Coordonnées seulement si la personne a accepté d'être suivie. */
class PartnerProspect extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['consent_at' => 'datetime', 'next_action_on' => 'date', 'history' => 'array'];

    public const KINDS = ['mutual' => 'Mutuelle de santé', 'federation' => 'Fédération ou réseau', 'ngo' => 'ONG ou association', 'company' => 'Entreprise', 'other' => 'Autre'];
    public const STAGES = ['new' => 'Nouveau', 'contacted' => 'Contacté', 'demo' => 'Démonstration', 'proposal' => 'Proposition', 'won' => 'Gagné', 'lost' => 'Perdu'];

    public function log(string $event, ?string $by, array $extra = []): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = ['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by] + $extra;
        $this->history = array_slice($h, -50);
    }
}
