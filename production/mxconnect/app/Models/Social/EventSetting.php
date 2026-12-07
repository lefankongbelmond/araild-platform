<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Réglages d'inscription d'un événement publié par une mutuelle (lot C1, 2026-12-23). */
class EventSetting extends Model
{
    protected $connection = 'central';
    protected $table = 'social_event_settings';
    protected $guarded = [];
    protected $casts = ['registration_open' => 'boolean', 'capacity' => 'integer', 'registration_closes_at' => 'datetime', 'ends_at' => 'datetime'];

    public const FORMATS = ['in_person' => 'Sur place', 'online' => 'En ligne', 'hybrid' => 'Sur place et en ligne'];

    public function post() { return $this->belongsTo(Post::class, 'post_id'); }

    public function formatLabel(): string { return __(self::FORMATS[$this->format] ?? $this->format); }

    public function isOnline(): bool { return in_array($this->format, ['online', 'hybrid'], true); }
}
