<?php

namespace App\Models\Social;

use App\Services\Social\MediaService;
use Illuminate\Database\Eloquent\Model;

/** Photo d'une publication programmée (lot N5), déjà ré-encodée sur le disque « social ». */
class ScheduledPostMedia extends Model
{
    protected $connection = 'central';
    protected $table = 'scheduled_post_media';
    protected $guarded = [];

    /** Miniature : adresse relative sur le domaine principal, absolue dans le back-office (sous-domaine d'une mutuelle). */
    public function thumbUrl(): string
    {
        return (tenancy()->initialized ? rtrim((string) config('app.url'), '/') : '') . MediaService::url($this->thumb_path);
    }

    /** Adresse ABSOLUE (réponses de l'API). */
    public function url(): string
    {
        return rtrim((string) config('app.url'), '/') . MediaService::url($this->path);
    }
}
