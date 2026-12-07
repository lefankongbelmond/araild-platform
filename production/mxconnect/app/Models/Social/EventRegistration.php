<?php

namespace App\Models\Social;

use App\Models\Central\PublicAccount;
use Illuminate\Database\Eloquent\Model;

/** Inscription d'un compte membre à un événement (lot C1, 2026-12-23). */
class EventRegistration extends Model
{
    protected $connection = 'central';
    protected $table = 'social_event_registrations';
    protected $guarded = [];
    protected $casts = ['registered_at' => 'datetime', 'cancelled_at' => 'datetime', 'reminded_at' => 'datetime'];

    public function post() { return $this->belongsTo(Post::class, 'post_id'); }

    public function account() { return $this->belongsTo(PublicAccount::class, 'public_account_id'); }
}
