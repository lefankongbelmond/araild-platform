<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    protected $guarded = [];
    protected $casts = ['details' => 'array', 'cleared_at' => 'datetime'];

    /** Catégories (colonne ENUM d'origine). */
    public const CATEGORIES = ['duplicate', 'overconsumption', 'atypical_provider', 'temporal', 'financial'];

    /** Décision du traitement (VERSION 2027.01.11). */
    public const DECISIONS = ['founded' => 'Fondé', 'unfounded' => 'Non fondé'];

    /** Codes connus (chacun a son libellé « mxconnect.alert.code_* »). */
    public const CODES = [
        'duplicate_care_event', 'future_care_date', 'late_submission', 'ceiling_reached', 'frequent_same_act', 'above_tariff',
        'above_reference_price', 'close_redispensing', 'dispensed_during_stockout', 'emergency_without_authorization',
    ];

    private static array $boardColumns = [];

    public function prestation()
    {
        return $this->belongsTo(Prestation::class, 'object_id')->withTrashed();
    }

    public function scopeOpen($q)  { return $q->where('status', 'open'); }
    public function scopeFor($q, string $type, int $id) { return $q->where('object_type', $type)->where('object_id', $id); }

    /** Colonnes du tableau des signaux présentes (migration 2027_01_11 appliquée) — mémorisé par mutuelle. */
    public static function hasBoardColumns(): bool
    {
        $key = (string) (function_exists('tenant') ? tenant('id') : '');

        return self::$boardColumns[$key] ??= \Illuminate\Support\Facades\Schema::hasColumn('alerts', 'code');
    }

    public function codeKey(): string
    {
        $code = $this->getAttributes()['code'] ?? null;

        return (string) ($code ?: ($this->details['code'] ?? 'unknown'));
    }
}
