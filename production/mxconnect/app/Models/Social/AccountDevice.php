<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Appareil utilisé par un compte membre (lot N2) : dernière activité, mode, réseau, IP (90 jours). */
class AccountDevice extends Model
{
    protected $connection = 'central';
    protected $table = 'account_devices';
    protected $guarded = [];
    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'last_login_at' => 'datetime'];

    public const TYPES = ['mobile' => 'Téléphone', 'tablet' => 'Tablette', 'desktop' => 'Ordinateur', 'unknown' => 'Inconnu'];
    public const MODES = ['web' => 'Site web', 'pwa' => 'Application installée', 'twa' => 'Application Android'];
    public const NETWORKS = ['wifi' => 'Wi-Fi', 'cellular' => 'Réseau mobile', 'ethernet' => 'Câble', 'other' => 'Autre', 'unknown' => 'Non communiqué'];
    public const GENDERS = ['female' => 'Femme', 'male' => 'Homme', 'other' => 'Autre', 'undisclosed' => 'Préfère ne pas le dire'];
}
