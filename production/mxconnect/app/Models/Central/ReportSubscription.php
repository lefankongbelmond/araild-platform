<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Abonnement personnel au rapport mensuel par e-mail (lot A3, 2026-12-29). */
class ReportSubscription extends Model
{
    protected $connection = 'central';
    protected $table = 'report_subscriptions';
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'last_sent_at' => 'datetime'];

    public const STATUSES = ['sent' => 'Envoyé', 'failed' => 'Échec de l’envoi', 'revoked' => 'Arrêté (droit retiré)'];
}
