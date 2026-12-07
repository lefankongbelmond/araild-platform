<?php

namespace App\Models\Partner;

use App\Models\Central\Currency;
use Illuminate\Database\Eloquent\Model;

/** Paiement de commissions ENREGISTRÉ (référence obligatoire) ; un versement CamPay déjà effectué peut servir de preuve. */
class PartnerCommissionPayment extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['paid_on' => 'date', 'amount_minor' => 'integer'];

    public const METHODS = ['mtn' => 'MTN Mobile Money', 'orange' => 'Orange Money', 'bank' => 'Virement bancaire', 'campay' => 'Versement CamPay', 'other' => 'Autre'];

    public function currency() { return $this->belongsTo(Currency::class); }
}
