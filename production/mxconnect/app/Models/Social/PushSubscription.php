<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Appareil (navigateur ou application installée) d'un membre qui reçoit les notifications « push ». Lot N1. */
class PushSubscription extends Model
{
    protected $connection = 'central';
    protected $table = 'push_subscriptions';
    protected $guarded = [];
    protected $casts = ['show_preview' => 'boolean', 'pending_since' => 'datetime', 'last_sent_at' => 'datetime'];
    protected $hidden = ['endpoint', 'p256dh', 'auth'];
}
