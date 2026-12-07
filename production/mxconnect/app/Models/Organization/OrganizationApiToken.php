<?php

namespace App\Models\Organization;

use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Jeton d'API d'une organisation (lot I1). Seule l'empreinte sha256 est conservée. */
class OrganizationApiToken extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $hidden = ['token_hash'];
    protected $casts = ['scopes' => 'array', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function organization() { return $this->belongsTo(Organization::class); }

    public function isUsable(): bool
    {
        return ! $this->revoked_at && $this->expires_at && $this->expires_at->isFuture();
    }

    public function stateLabel(): string
    {
        return $this->revoked_at ? __('Révoqué') : ($this->isUsable() ? __('Actif') : __('Expiré'));
    }
}
