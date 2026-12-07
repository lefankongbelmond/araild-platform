<?php

namespace App\Models\Partner;

use Illuminate\Database\Eloquent\Model;

class PartnerContractAcceptance extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['accepted_at' => 'datetime'];

    public function version() { return $this->belongsTo(PartnerContractVersion::class, 'partner_contract_version_id'); }
}
