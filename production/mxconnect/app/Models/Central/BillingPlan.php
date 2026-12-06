<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class BillingPlan extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['features' => 'array', 'modules' => 'array', 'active' => 'boolean', 'price_minor' => 'integer'];

    public function currency()      { return $this->belongsTo(Currency::class); }
    public function subscriptions() { return $this->hasMany(BillingSubscription::class); }

    /** Modules inclus (lot S3, 2026-12-08) : null = tous les modules (plans d'avant ce lot). */
    public function moduleList(): ?array
    {
        return is_array($this->modules) ? array_values(array_unique(array_merge(['core'], $this->modules))) : null;
    }
}
