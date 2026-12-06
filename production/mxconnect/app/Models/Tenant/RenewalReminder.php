<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Rappel de cotisation envoyé à un adhérent (lot P3, 2026-12-12) : une ligne par échéance et par canal. */
class RenewalReminder extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['due_date' => 'date'];

    public function member() { return $this->belongsTo(Member::class); }
}
