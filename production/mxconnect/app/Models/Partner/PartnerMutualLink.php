<?php

namespace App\Models\Partner;

use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Mutuelle cliente rattachée à un partenaire (lot PA2) : exclusif (un seul lien actif par mutuelle) et daté. */
class PartnerMutualLink extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['started_on' => 'date', 'ended_on' => 'date', 'history' => 'array'];

    public const STATUSES = ['active' => 'En cours', 'ended' => 'Terminé'];
    public const SOURCES = ['manual' => 'Décision de l’équipe', 'lead' => 'Demande de démonstration', 'prospect' => 'Prospect du partenaire'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function mutual()       { return $this->belongsTo(Mutual::class); }
}
