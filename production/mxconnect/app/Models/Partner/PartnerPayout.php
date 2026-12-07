<?php

namespace App\Models\Partner;

use App\Models\Central\CamPayTransaction;
use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Versement à un partenaire par CamPay (4 yeux : demandé par une personne, validé par une autre). */
class PartnerPayout extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['amount_minor' => 'integer', 'decided_at' => 'datetime'];

    public const STATUSES = ['requested' => 'À valider', 'rejected' => 'Refusé', 'processing' => 'Envoi en cours', 'paid' => 'Versé', 'failed' => 'Échec de l’envoi'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function transaction()  { return $this->belongsTo(CamPayTransaction::class, 'campay_transaction_id'); }
}
