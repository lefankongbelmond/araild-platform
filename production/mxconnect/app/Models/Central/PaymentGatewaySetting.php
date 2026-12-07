<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Réglages d'une passerelle de paiement de la plateforme (CamPay). Identifiants chiffrés, jamais réaffichés. */
class PaymentGatewaySetting extends Model
{
    protected $connection = 'central';
    protected $primaryKey = 'gateway';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $hidden = ['app_username', 'app_password'];
    protected $casts = [
        'app_username' => 'encrypted', 'app_password' => 'encrypted', 'history' => 'array',
        'billing_enabled' => 'boolean', 'boosters_enabled' => 'boolean', 'payouts_enabled' => 'boolean',
    ];

    public const MODES = ['demo' => 'Démo (environnement de test CamPay)', 'live' => 'Production (argent réel)'];

    public function hasCredentials(): bool
    {
        try {
            return filled($this->app_username) && filled($this->app_password);
        } catch (\Throwable) {
            return false;   // APP_KEY changée : identifiants illisibles
        }
    }

    public function log(string $event, ?string $by, array $extra = []): void
    {
        $h = $this->history ?? [];
        $h[] = ['at' => now()->toDateTimeString(), 'event' => $event, 'by' => $by] + $extra;
        $this->history = array_slice($h, -50);
    }
}
