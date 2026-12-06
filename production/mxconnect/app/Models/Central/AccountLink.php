<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Lien confirmé entre le compte personnel et un autre espace de la même personne (lot S4, 2026-12-09). */
class AccountLink extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['confirmed_at' => 'datetime', 'last_opened_at' => 'datetime'];

    public const KINDS = [
        'network'      => 'Administration du réseau',
        'provider'     => 'Espace prestataire',
        'organization' => 'Espace organisation',
        'mutual_staff' => 'Personnel d’une mutuelle',
    ];

    public function account() { return $this->belongsTo(PublicAccount::class, 'public_account_id'); }

    public function mutual() { return $this->belongsTo(Mutual::class, 'mutual_id'); }
}
