<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Organe de la mutuelle : AG, conseil d'administration, comité de contrôle… (lot P2, 2026-12-11). */
class GovernanceBody extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public const KINDS = [
        'general_assembly' => 'Assemblée générale',
        'board'            => 'Conseil d’administration',
        'executive'        => 'Bureau exécutif',
        'control'          => 'Comité de contrôle',
        'other'            => 'Autre organe',
    ];

    public function mandates() { return $this->hasMany(BodyMandate::class); }

    public function meetings() { return $this->hasMany(GovernanceMeeting::class); }

    public function kindLabel(): string { return __(self::KINDS[$this->kind] ?? $this->kind); }
}
