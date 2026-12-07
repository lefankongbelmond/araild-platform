<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Transaction CamPay (encaissement ou versement). L'état fait foi seulement après relecture auprès de CamPay. */
class CamPayTransaction extends Model
{
    protected $connection = 'central';
    protected $table = 'campay_transactions';
    protected $guarded = [];
    protected $casts = ['amount_minor' => 'integer', 'checked_at' => 'datetime', 'applied_at' => 'datetime'];

    public const STATUSES = ['pending' => 'En attente de confirmation', 'successful' => 'Réussi', 'failed' => 'Échoué', 'expired' => 'Expiré'];
    public const PURPOSES = ['billing_invoice' => 'Facture d’abonnement', 'sponsorship' => 'Booster (publication sponsorisée)', 'partner_payout' => 'Versement à un partenaire'];

    public function isFinal(): bool
    {
        return in_array($this->status, ['successful', 'failed'], true);
    }

    public function maskedPhone(): string
    {
        return strlen($this->phone) > 6 ? substr($this->phone, 0, 5) . str_repeat('•', strlen($this->phone) - 7) . substr($this->phone, -2) : $this->phone;
    }
}
