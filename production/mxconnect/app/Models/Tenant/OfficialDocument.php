<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Document officiel de la mutuelle, versionné (lot P2, 2026-12-11). */
class OfficialDocument extends Model
{
    protected $guarded = [];
    protected $casts = ['effective_on' => 'date', 'archived_at' => 'datetime', 'file_size' => 'integer'];

    public const CATEGORIES = [
        'statutes'       => 'Statuts',
        'internal_rules' => 'Règlement intérieur',
        'approval'       => 'Agrément et autorisations',
        'report'         => 'Rapports (activité, financier, contrôle)',
        'policy'         => 'Procédures et politiques',
        'other'          => 'Autres documents',
    ];

    public function categoryLabel(): string { return __(self::CATEGORIES[$this->category] ?? $this->category); }
}
