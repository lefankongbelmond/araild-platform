<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Salarié rattaché à un contrat collectif (adhérent existant + matricule), lot E1. */
class CollectiveContractMember extends Model
{
    protected $guarded = [];
    protected $casts = ['joined_on' => 'date', 'left_on' => 'date'];

    public function contract() { return $this->belongsTo(CollectiveContract::class, 'collective_contract_id'); }

    public function member() { return $this->belongsTo(Member::class); }
}
