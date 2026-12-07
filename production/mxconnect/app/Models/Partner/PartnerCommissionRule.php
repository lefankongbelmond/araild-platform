<?php

namespace App\Models\Partner;

use App\Models\Central\BillingPlan;
use Illuminate\Database\Eloquent\Model;

/** Ligne de la grille de commissions (lot PA3). Aucun taux par défaut : sans grille, aucune commission. */
class PartnerCommissionRule extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['valid_from' => 'date', 'valid_to' => 'date', 'rate_bp' => 'integer', 'recurrence_months' => 'integer'];

    public function plan() { return $this->belongsTo(BillingPlan::class, 'billing_plan_id'); }

    public function ratePercent(): string
    {
        return rtrim(rtrim(number_format($this->rate_bp / 100, 2, ',', ''), '0'), ',') . ' %';
    }
}
