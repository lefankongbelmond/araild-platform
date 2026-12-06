<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Fil de discussion d'un dossier entre un établissement et la mutuelle (lot P1, 2026-12-10). */
class CaseThread extends Model
{
    protected $guarded = [];
    protected $casts = ['decided_at' => 'datetime', 'last_message_at' => 'datetime', 'provider_unread' => 'boolean',
        'mutual_unread' => 'boolean', 'disputed_minor' => 'integer', 'care_provider_id' => 'integer', 'subject_id' => 'integer'];

    public const KINDS = ['message' => 'Message', 'dispute' => 'Réclamation sur facture'];

    public const CATEGORIES = [
        'amount'        => 'Montant contesté',
        'rejected_line' => 'Ligne ou facture rejetée',
        'payment_delay' => 'Retard de paiement',
        'other'         => 'Autre motif',
    ];

    public const STATUSES = [
        'open'      => 'En attente de réponse',
        'answered'  => 'Réponse de la mutuelle',
        'closed'    => 'Clos',
        'accepted'  => 'Réclamation acceptée',
        'rejected'  => 'Réclamation refusée',
        'withdrawn' => 'Réclamation retirée',
    ];

    /** États où l'on peut encore écrire. */
    public const ACTIVE = ['open', 'answered'];

    public function messages() { return $this->hasMany(CaseMessage::class)->orderBy('id'); }

    public function invoice() { return $this->belongsTo(ProviderInvoice::class, 'subject_id'); }

    public function isDispute(): bool { return $this->kind === 'dispute'; }

    public function isActive(): bool { return in_array($this->status, self::ACTIVE, true); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    public function label(): string { return $this->reference ?: 'FIL-' . $this->id; }
}
