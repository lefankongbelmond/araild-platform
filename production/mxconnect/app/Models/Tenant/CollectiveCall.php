<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Appel de cotisation groupé adressé à l'employeur d'un contrat collectif (lot E2b, 2026-12-21). */
class CollectiveCall extends Model
{
    protected $guarded = [];
    protected $casts = ['period_from' => 'date', 'period_to' => 'date', 'pay_by' => 'date', 'called_minor' => 'integer', 'history' => 'array'];

    /** États affichés : « issued » et « cancelled » sont stockés ; « partial » et « paid » sont calculés. */
    public const STATUSES = ['issued' => 'Émis, en attente de règlement', 'partial' => 'Réglé en partie', 'paid' => 'Réglé', 'cancelled' => 'Annulé'];

    public const SCOPES = ['full' => 'Cotisation entière (part salariale précomptée par l’employeur)', 'employer' => 'Part patronale seulement'];

    public function contract() { return $this->belongsTo(CollectiveContract::class, 'collective_contract_id'); }

    public function lines() { return $this->hasMany(CollectiveCallLine::class); }

    public function payments() { return $this->hasMany(CollectiveCallPayment::class); }

    public function scopeLabel(): string { return __(self::SCOPES[$this->scope] ?? $this->scope); }

    public static function statusLabel(string $state): string { return __(self::STATUSES[$state] ?? $state); }

    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -200);
    }
}
