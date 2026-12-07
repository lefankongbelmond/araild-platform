<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Versement de l'employeur ENREGISTRÉ par la mutuelle (argent reçu hors plateforme), réparti en encaissements. */
class CollectiveCallPayment extends Model
{
    protected $guarded = [];
    protected $casts = ['paid_on' => 'date', 'amount_minor' => 'integer', 'collection_refs' => 'array'];

    public const MODES = ['bank' => 'Banque (virement, chèque)', 'mobile_money' => 'Mobile Money', 'cash' => 'Espèces'];

    public function call() { return $this->belongsTo(CollectiveCall::class, 'collective_call_id'); }

    public function modeLabel(): string { return __(self::MODES[$this->mode] ?? $this->mode); }
}
