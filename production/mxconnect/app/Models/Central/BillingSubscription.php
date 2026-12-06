<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class BillingSubscription extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = [
        'started_on' => 'date', 'current_period_start' => 'date',
        'current_period_end' => 'date', 'trial_ends_on' => 'date', 'history' => 'array',
    ];

    public function mutual()   { return $this->belongsTo(Mutual::class); }
    public function plan()     { return $this->belongsTo(BillingPlan::class, 'billing_plan_id'); }
    public function invoices() { return $this->hasMany(BillingInvoice::class); }

    public const STATUSES = [
        'trialing' => 'Période d’essai', 'active' => 'Actif', 'past_due' => 'Facture en retard',
        'suspended' => 'Suspendu', 'cancelled' => 'Résilié',
    ];

    /** Historique des changements de statut ou d'offre (lot S3, 2026-12-08). */
    public function log(string $event, ?string $by = null, ?string $note = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by, 'note' => $note]);
        $this->history = array_slice($h, -100);
    }
}
