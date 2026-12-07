<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Journal des décisions de modération (lot C3b, 2026-12-26). Jamais modifié, jamais supprimé. */
class ModerationLog extends Model
{
    protected $connection = 'central';
    protected $table = 'social_moderation_logs';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime'];

    public const ACTIONS = [
        'hide'            => 'Contenu masqué',
        'dismiss'         => 'Signalement classé sans suite',
        'restore'         => 'Publication réaffichée',
        'suspend_account' => 'Compte suspendu',
        'restore_account' => 'Compte réactivé',
        'suspend_page'    => 'Page suspendue',
        'restore_page'    => 'Page réactivée',
        'held'            => 'Publication retenue (lien, compte récent)',
        'approve_held'    => 'Publication retenue publiée',
        'reject_held'     => 'Publication retenue refusée',
    ];

    public const ACTORS = [
        'network' => 'Équipe MX-CONNECT',
        'mutual'  => 'Mutuelle',
        'system'  => 'Automatique',
    ];

    public function label(): string
    {
        return __(self::ACTIONS[$this->action] ?? $this->action);
    }
}
