<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Fortify\TwoFactorAuthenticatable;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use Spatie\Permission\Traits\HasRoles;

/**
 * Network-level user. Rôles : App\Support\NetworkAccess::ROLES (source unique, 2026-12-06).
 * Lives in the CENTRAL database. spatie reads the central permission tables
 * because $connection is 'central'.
 */
class NetworkUser extends Authenticatable implements Auditable
{
    use HasFactory, SoftDeletes, HasRoles, TwoFactorAuthenticatable, AuditableTrait;

    protected static function newFactory()
    {
        return \Database\Factories\Central\NetworkUserFactory::new();
    }

    protected $connection = 'central';
    protected $guard_name = 'network';

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token', 'mfa_secret'];
    protected $casts = [
        'password'    => 'hashed',
        'mfa_secret'  => 'encrypted',
        'mfa_enabled' => 'boolean',
        'active'      => 'boolean',
        'must_change_password' => 'boolean',
        'last_login_at' => 'datetime',
        'history'     => 'array',
    ];

    /** Trace dans l'historique du compte : création, rôle, accès, réinitialisation (2026-12-06). */
    public function logEvent(string $event, ?self $by = null, ?string $detail = null): void
    {
        if (! array_key_exists('history', $this->getAttributes()) && ! \Illuminate\Support\Facades\Schema::connection('central')->hasColumn('network_users', 'history')) {
            return;   // migration du 2026-12-06 pas encore appliquée
        }
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by?->id, 'detail' => $detail]);
        $this->forceFill(['history' => array_slice($h, -50)])->saveQuietly();
    }

    public function getNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
