<?php

namespace App\Services\Organization;

use App\Models\Central\Organization;
use App\Models\Organization\OrganizationApiToken;
use App\Services\OrganizationRefusal;
use App\Support\OrganizationApi;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Jetons d'API des organisations (lot I1) : émission (affiché une fois), révocation, authentification. */
class OrganizationApiService
{
    public const MAX_ACTIVE = 10;

    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('organization_api_tokens');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array{0: OrganizationApiToken, 1: string} le jeton en clair, renvoyé UNE seule fois */
    public function issue(Organization $org, string $name, array $scopes, int $days, ?int $membershipId, ?string $by): array
    {
        $allowed = array_keys(OrganizationApi::scopesFor($org->type));
        $scopes = array_values(array_unique(array_intersect($scopes, $allowed)));
        if (! $scopes) {
            throw new OrganizationRefusal(__('Choisissez au moins une donnée accessible par ce jeton.'));
        }
        if (! in_array($days, OrganizationApi::DURATIONS, true)) {
            throw new OrganizationRefusal(__('Durée de validité invalide.'));
        }
        if (OrganizationApiToken::where('organization_id', $org->id)->whereNull('revoked_at')->where('expires_at', '>', now())->count() >= self::MAX_ACTIVE) {
            throw new OrganizationRefusal(__('Dix jetons actifs au plus : révoquez-en un d’abord.'));
        }
        $plain = OrganizationApi::PREFIX . Str::random(40);
        $t = OrganizationApiToken::create(['organization_id' => $org->id, 'name' => mb_substr($name, 0, 120), 'token_hash' => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 10), 'scopes' => $scopes, 'created_by_membership_id' => $membershipId, 'created_by_name' => $by,
            'expires_at' => now()->addDays($days)]);
        $org->log('api_token_created', $by, $t->prefix . '…');
        $org->save();

        return [$t, $plain];
    }

    public function revoke(OrganizationApiToken $t, ?string $by): void
    {
        if (! $t->revoked_at) {
            $t->update(['revoked_at' => now(), 'revoked_by_name' => $by]);
            if ($org = $t->organization) {
                $org->log('api_token_revoked', $by, $t->prefix . '…');
                $org->save();
            }
        }
    }

    /** Jeton valide d'une organisation active, ou null. */
    public function authenticate(?string $plain): ?OrganizationApiToken
    {
        if (! is_string($plain) || ! str_starts_with($plain, OrganizationApi::PREFIX) || strlen($plain) > 80) {
            return null;
        }
        $t = OrganizationApiToken::with('organization')->where('token_hash', hash('sha256', $plain))->first();
        if (! $t || ! $t->isUsable() || ! $t->organization || $t->organization->status !== 'active'
            || ! in_array($t->organization->type, array_keys(OrganizationApi::SCOPES), true)) {
            return null;
        }

        return $t;
    }
}
