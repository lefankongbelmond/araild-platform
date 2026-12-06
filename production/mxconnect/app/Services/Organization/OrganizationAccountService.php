<?php

namespace App\Services\Organization;

use App\Models\Central\Organization;
use App\Models\Organization\OrganizationAccount;
use App\Models\Organization\OrganizationMembership;
use App\Services\OrganizationRefusal;
use App\Support\OrganizationAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Comptes et équipes de l'espace organisation (phase 4, lot F1 — 2026-12-16).
 *  - premier accès créé par le super-admin depuis la fiche de l'organisation, puis équipe gérée par
 *    l'administrateur de l'organisation ;
 *  - une adresse e-mail = un compte, qui peut appartenir à plusieurs organisations ;
 *  - compte nouveau : mot de passe provisoire renvoyé UNE fois (à transmettre), changement obligatoire
 *    à la première connexion, double authentification obligatoire ;
 *  - le dernier administrateur actif d'une organisation ne peut être ni retiré ni rétrogradé.
 * Refus = OrganizationRefusal (message affiché tel quel).
 */
class OrganizationAccountService
{
    /** @return array{0: OrganizationMembership, 1: ?string} rattachement et mot de passe provisoire (compte nouveau). */
    public function add(Organization $org, array $d, ?string $by): array
    {
        $roles = OrganizationAccess::roles($org->type);
        if ($roles === []) {
            throw new OrganizationRefusal(__('Ce type d’organisation n’a pas encore d’espace.'));
        }
        if (! isset($roles[$d['role'] ?? ''])) {
            throw new OrganizationRefusal(__('Rôle inconnu.'));
        }
        $email = Str::lower(trim((string) $d['email']));

        return DB::connection('central')->transaction(function () use ($org, $d, $email, $by) {
            $temp = null;
            $account = OrganizationAccount::query()->where('email', $email)->lockForUpdate()->first();
            if (! $account) {
                $temp = self::temporaryPassword();
                $account = OrganizationAccount::create([
                    'first_name' => trim((string) $d['first_name']), 'last_name' => trim((string) $d['last_name']),
                    'email' => $email, 'phone' => $d['phone'] ?? null, 'password' => $temp,
                    'must_change_password' => true, 'active' => true,
                ]);
            }
            $existing = OrganizationMembership::where('organization_account_id', $account->id)->where('organization_id', $org->id)->first();
            if ($existing) {
                throw new OrganizationRefusal(__('Cette personne a déjà accès à cette organisation.'));
            }
            $m = new OrganizationMembership(['organization_account_id' => $account->id, 'organization_id' => $org->id,
                'role' => $d['role'], 'active' => true]);
            $m->log('added:' . $d['role'], $by);
            $m->save();

            return [$m, $temp];
        });
    }

    public function changeRole(OrganizationMembership $m, string $role, ?string $by): void
    {
        if (! isset(OrganizationAccess::roles($m->organization?->type)[$role])) {
            throw new OrganizationRefusal(__('Rôle inconnu.'));
        }
        DB::connection('central')->transaction(function () use ($m, $role, $by) {
            $m = OrganizationMembership::whereKey($m->id)->lockForUpdate()->firstOrFail();
            if ($m->role === OrganizationAccess::ADMIN && $role !== OrganizationAccess::ADMIN) {
                $this->assertAnotherAdmin($m);
            }
            $m->role = $role;
            $m->log('role:' . $role, $by);
            $m->save();
        });
    }

    public function toggle(OrganizationMembership $m, ?string $by): bool
    {
        return DB::connection('central')->transaction(function () use ($m, $by) {
            $m = OrganizationMembership::whereKey($m->id)->lockForUpdate()->firstOrFail();
            if ($m->active && $m->role === OrganizationAccess::ADMIN) {
                $this->assertAnotherAdmin($m);
            }
            $m->active = ! $m->active;
            $m->log($m->active ? 'reactivated' : 'deactivated', $by);
            $m->save();

            return $m->active;
        });
    }

    /**
     * Nouveau mot de passe provisoire (renvoyé une fois). Par l'administrateur d'une organisation
     * ($byOrganization = true), refusé si le compte a aussi accès à une AUTRE organisation : sinon un
     * administrateur pourrait rattacher puis prendre le compte d'une personne d'une autre organisation.
     */
    public function resetPassword(OrganizationMembership $m, bool $byOrganization = false): string
    {
        $byOrganization && $this->assertSoleOrganization($m);
        $temp = self::temporaryPassword();
        $m->account->forceFill(['password' => $temp, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();

        return $temp;
    }

    /** La personne réactivera la double authentification à sa prochaine connexion. */
    public function resetMfa(OrganizationMembership $m, bool $byOrganization = false): void
    {
        $byOrganization && $this->assertSoleOrganization($m);
        $m->account->forceFill(['mfa_enabled' => false, 'mfa_secret' => null])->save();
    }

    public static function temporaryPassword(): string
    {
        return 'Mx-' . Str::password(12, true, true, false) . random_int(10, 99);
    }

    private function assertSoleOrganization(OrganizationMembership $m): void
    {
        $elsewhere = OrganizationMembership::where('organization_account_id', $m->organization_account_id)
            ->where('organization_id', '!=', $m->organization_id)->exists();
        if ($elsewhere) {
            throw new OrganizationRefusal(__('Cette personne a aussi accès à une autre organisation : seule l’équipe MX-CONNECT peut réinitialiser son mot de passe ou sa double authentification.'));
        }
    }

    private function assertAnotherAdmin(OrganizationMembership $m): void
    {
        $others = OrganizationMembership::where('organization_id', $m->organization_id)->where('id', '!=', $m->id)
            ->where('role', OrganizationAccess::ADMIN)->where('active', true)->count();
        if ($others === 0) {
            throw new OrganizationRefusal(__('Il faut au moins un autre administrateur actif dans l’organisation.'));
        }
    }
}
