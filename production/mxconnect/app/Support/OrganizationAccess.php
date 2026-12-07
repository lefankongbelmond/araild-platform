<?php

namespace App\Support;

use App\Models\Organization\OrganizationMembership;

/**
 * Droits dans l'espace organisation (phase 4, lot F1 — 2026-12-16) : SOURCE UNIQUE.
 * Les rôles dépendent du type d'organisation (fédération, entreprise). Chaque route `org.*` protégée
 * reçoit ici la liste des rôles autorisés ; une route non classée est REFUSÉE (test de couverture).
 */
final class OrganizationAccess
{
    /** Rôles par type d'organisation. Le premier est le rôle « administrateur » (gère l'équipe). */
    public const ROLES = [
        'federation' => [
            'admin'      => 'Administrateur de la fédération',
            'analyst'    => 'Analyste (tableaux de bord)',
            'supervisor' => 'Superviseur (missions auprès des mutuelles)',
        ],
        'employer' => [
            'admin'  => 'Administrateur de l’entreprise',
            'hr'     => 'Gestionnaire RH',
            'viewer' => 'Lecture seule',
        ],
        // Programme partenaire (lot PA1, 2026-12-30).
        'partner' => [
            'admin' => 'Responsable du partenariat',
            'agent' => 'Agent commercial',
        ],
    ];

    public const ADMIN = 'admin';

    /** Route => types d'organisation autorisés => rôles (« * » = tous les rôles du type). */
    public const ROUTES = [
        'org.dashboard'      => ['federation' => '*', 'employer' => '*', 'partner' => '*'],
        'org.switch'         => ['federation' => '*', 'employer' => '*', 'partner' => '*'],
        'org.settings'       => ['federation' => '*', 'employer' => '*', 'partner' => '*'],
        'org.settings.update'=> ['federation' => '*', 'employer' => '*', 'partner' => '*'],
        'org.settings.password' => ['federation' => '*', 'employer' => '*', 'partner' => '*'],
        'org.mutuals'        => ['federation' => '*'],
        'org.indicators'     => ['federation' => '*'],
        'org.indicators.export' => ['federation' => '*'],
        'org.hr'               => ['employer' => '*'],   // tableau de bord RH (lot E3)
        'org.hr.export'        => ['employer' => '*'],
        'org.partner'          => ['partner' => '*'],   // programme partenaire : code, lien, QR, suivi (lot PA1)
        'org.partner.phone'    => ['partner' => ['admin']],   // numéro de versement CamPay : responsable seul
        'org.partner.contract'        => ['partner' => '*'],          // contrat de partenariat (lot PA2)
        'org.partner.contract.accept' => ['partner' => ['admin']],
        'org.partner.prospects'        => ['partner' => '*'],         // prospects (lot PA2)
        'org.partner.prospects.store'  => ['partner' => '*'],
        'org.partner.prospects.update' => ['partner' => '*'],
        'org.partner.commissions'      => ['partner' => ['admin']],   // commissions et relevé (lots PA3-PA4) : responsable
        'org.partner.statement'        => ['partner' => ['admin']],
        'org.partner.statement.export' => ['partner' => ['admin']],
        'org.partner.campaigns'        => ['partner' => '*'],
        'org.reports.subscription'      => ['federation' => '*', 'employer' => '*'],   // résumé mensuel par e-mail (lot A3)
        'org.reports.subscription.test' => ['federation' => '*', 'employer' => '*'],
        'org.contracts'        => ['employer' => '*'],
        'org.contracts.show'   => ['employer' => '*'],
        'org.contracts.request'  => ['employer' => ['admin', 'hr']],
        'org.contracts.withdraw' => ['employer' => ['admin', 'hr']],
        'org.contracts.call'        => ['employer' => '*'],   // appels de cotisation groupés (lot E2b)
        'org.contracts.call.export' => ['employer' => '*'],
        'org.missions'         => ['federation' => '*'],
        'org.missions.show'    => ['federation' => '*'],
        'org.missions.file'    => ['federation' => '*'],
        'org.missions.store'   => ['federation' => ['admin', 'supervisor']],
        'org.missions.message' => ['federation' => ['admin', 'supervisor']],
        'org.missions.recommend' => ['federation' => ['admin', 'supervisor']],
        'org.missions.review'  => ['federation' => ['admin', 'supervisor']],
        'org.missions.close'   => ['federation' => ['admin', 'supervisor']],
        'org.missions.cancel'  => ['federation' => ['admin', 'supervisor']],
        'org.api'            => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],   // jetons d'API (lot I1)
        'org.api.store'      => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.api.revoke'     => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team'           => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team.store'     => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team.update'    => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team.toggle'    => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team.password'  => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
        'org.team.mfa'       => ['federation' => ['admin'], 'employer' => ['admin'], 'partner' => ['admin']],
    ];

    public static function roles(?string $type): array
    {
        return self::ROLES[$type] ?? [];
    }

    public static function roleLabel(?string $type, ?string $role): string
    {
        return __(self::ROLES[$type][$role] ?? (string) $role);
    }

    public static function canRoute(string $route, ?OrganizationMembership $m): bool
    {
        if (! $m || ! $m->organization) {
            return false;
        }
        $rule = self::ROUTES[$route][$m->organization->type] ?? null;

        return $rule === '*' || (is_array($rule) && in_array($m->role, $rule, true));
    }

    public static function can(string $route): bool
    {
        return self::canRoute($route, app()->bound('org.membership') ? app('org.membership') : null);
    }

    public static function current(): ?OrganizationMembership
    {
        return app()->bound('org.membership') ? app('org.membership') : null;
    }
}
