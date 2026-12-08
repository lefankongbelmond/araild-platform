<?php

namespace App\Models\Social;

use Illuminate\Database\Eloquent\Model;

/** Jeton de publication d'une page (lot N3) : seule l'empreinte sha256 est gardée. */
class PageApiToken extends Model
{
    protected $connection = 'central';
    protected $table = 'page_api_tokens';
    protected $guarded = [];
    protected $hidden = ['token_hash'];
    protected $casts = ['requires_review' => 'boolean', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function isActive(): bool
    {
        return ! $this->revoked_at && $this->expires_at->isFuture();
    }
}
