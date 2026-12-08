<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Publication programmée d'une page (lot N3) : saisie par une personne ou proposée par un assistant via l'API. */
class ScheduledPost extends Model
{
    protected $connection = 'central';
    protected $table = 'scheduled_posts';
    protected $guarded = [];
    protected $casts = ['ai_assisted' => 'boolean', 'publish_at' => 'datetime', 'decided_at' => 'datetime'];

    public const STATUSES = [
        'proposed' => 'À valider', 'approved' => 'Programmée', 'publishing' => 'Publication en cours', 'published' => 'Publiée',
        'rejected' => 'Refusée', 'cancelled' => 'Annulée', 'failed' => 'Échec',
    ];
    public const SOURCES = ['manual' => 'Saisie dans le planning', 'api' => 'Assistant (API)'];

    public function token()
    {
        return $this->belongsTo(PageApiToken::class, 'page_api_token_id');
    }

    public function media()
    {
        return $this->hasMany(ScheduledPostMedia::class)->orderBy('position');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['proposed', 'approved'], true);
    }
}
