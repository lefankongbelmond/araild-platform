<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/** Jeton à usage unique (10 min) pour relier un compte du personnel d'une mutuelle (lot S4, 2026-12-09). */
class AccountLinkToken extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function mutual() { return $this->belongsTo(Mutual::class, 'mutual_id'); }
}
