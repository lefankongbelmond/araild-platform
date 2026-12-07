<?php

namespace App\Models\Partner;

use App\Models\Central\Currency;
use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Campagne : bonus si l'objectif de nouvelles mutuelles clientes PAYANTES est atteint sur la période (lot PA4). */
class PartnerCampaign extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'closed_at' => 'datetime', 'bonus_minor' => 'integer', 'target_clients' => 'integer'];

    public const STATUSES = ['active' => 'En cours', 'closed' => 'Clôturée', 'cancelled' => 'Annulée'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function currency()     { return $this->belongsTo(Currency::class); }
}
