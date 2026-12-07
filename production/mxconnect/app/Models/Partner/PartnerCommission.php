<?php

namespace App\Models\Partner;

use App\Models\Central\Currency;
use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Commission (facture payée) ou bonus de campagne d'un partenaire (lots PA3-PA4). */
class PartnerCommission extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['earned_on' => 'date', 'validated_at' => 'datetime', 'amount_minor' => 'integer', 'base_minor' => 'integer'];

    public const STATUSES = ['pending' => 'À valider', 'validated' => 'Validée, à payer', 'paid' => 'Payée', 'cancelled' => 'Annulée', 'to_recover' => 'Payée puis facture annulée : à régulariser'];
    public const KINDS = ['commission' => 'Commission', 'bonus' => 'Bonus de campagne'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function currency()     { return $this->belongsTo(Currency::class); }
    public function campaign()     { return $this->belongsTo(PartnerCampaign::class, 'partner_campaign_id'); }

    public function money(int $minor): string
    {
        return $this->currency ? $this->currency->format($minor) : number_format($minor, 0, ',', ' ');
    }
}
