<?php

namespace App\Models\Social;

use App\Models\Central\Mutual;
use Illuminate\Database\Eloquent\Model;

/** Question fréquente publique d'une mutuelle (lot C2, 2026-12-24). */
class FaqEntry extends Model
{
    protected $connection = 'central';
    protected $table = 'social_faq_entries';
    protected $guarded = [];
    protected $casts = ['published' => 'boolean', 'position' => 'integer'];

    public const TOPICS = ['droits' => 'Droits et garanties', 'cotisations' => 'Cotisations', 'demarches' => 'Adhésion et démarches',
        'prestations' => 'Soins et remboursements', 'autre' => 'Autres questions'];

    public const MAX_PER_MUTUAL = 60;

    public function mutual() { return $this->belongsTo(Mutual::class, 'mutual_id'); }

    public function topicLabel(): string { return __(self::TOPICS[$this->topic] ?? $this->topic); }
}
