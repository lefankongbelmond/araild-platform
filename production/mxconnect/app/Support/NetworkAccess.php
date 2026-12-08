<?php

namespace App\Support;

use App\Models\Central\NetworkUser;

/**
 * Matrice des droits de l'espace super-admin du réseau (/reseau) — écosystème, phase 2, lot S1
 * (2026-12-06). SOURCE UNIQUE, sur le modèle de TenantAccess (back-office des mutuelles) :
 *  - chaque route « network.* » reçoit une règle (nom exact ou préfixe « x.* ») → rôles autorisés ;
 *  - une route NON CLASSÉE est réservée au super-administrateur (test de couverture) ;
 *  - appliquée par le middleware NetworkRouteAccess, relue par le menu, les politiques
 *    (MutualPolicy), les « gates » (manage-config, view-config) et les contrôleurs.
 *
 * Les droits des rôles existants (super_admin, security_admin, moderator) sont ceux d'avant
 * ce lot ; les nouveaux rôles (araild_admin, commercial_admin, analyst) s'ajoutent sans rien
 * retirer. Double authentification exigée pour TOUS les rôles du réseau.
 */
final class NetworkAccess
{
    public const S = 'super_admin';
    public const A = 'araild_admin';
    public const SEC = 'security_admin';
    public const M = 'moderator';
    public const COM = 'commercial_admin';
    public const AN = 'analyst';

    /** Rôles du réseau : libellé et description (affichés dans « Équipe du réseau »). */
    public const ROLES = [
        self::S   => ['Super administrateur MX-CONNECT', 'Tous les écrans, la configuration technique et l’équipe du réseau.'],
        self::A   => ['Administrateur ARAILD', 'Mutuelles (création, agrément, suspension), organisations et affiliations, réseau social, applications, démonstrations, consolidation.'],
        self::SEC => ['Administrateur sécurité', 'Consultation des mutuelles, des organisations, de la consolidation et de la configuration.'],
        self::M   => ['Modérateur communautaire', 'Signalements, pages, comptes suspendus, sponsorisations, projets, réglages du réseau social.'],
        self::COM => ['Administrateur commercial', 'Abonnements, factures, plans et tarifs, demandes de démonstration.'],
        self::AN  => ['Analyste', 'Lecture seule : mutuelles, organisations et consolidation du réseau.'],
    ];

    /** Rôles qu'un compte peut recevoir depuis l'écran « Équipe du réseau ». */
    public static function roles(): array
    {
        return array_keys(self::ROLES);
    }

    /** Règles : nom de route ou préfixe « x.* » → rôles. Le plus précis l'emporte (nom exact, puis préfixe le plus long). */
    public static function rules(): array
    {
        $S = self::S; $A = self::A; $SEC = self::SEC; $M = self::M; $COM = self::COM; $AN = self::AN;
        $ALL = self::roles();

        return [
            // Mon compte (tous)
            'network.account.*'             => $ALL,
            // Mutuelles
            'network.mutuals.index'         => [$S, $A, $SEC, $AN],
            'network.mutuals.show'          => [$S, $A, $SEC, $AN],
            'network.mutuals.create'        => [$S, $A],
            'network.mutuals.store'         => [$S, $A],
            'network.mutuals.approve'       => [$S, $A],
            'network.mutuals.suspend'       => [$S, $A],
            'network.mutuals.reactivate'    => [$S, $A],
            'network.mutuals.admin'         => [$S],
            'network.mutuals.test'          => [$S],
            'network.mutuals.test.reset'    => [$S],
            'network.health.*'              => [$S],
            'network.dr.*'                  => [$S],
            'network.consolidation.*'       => [$S, $A, $SEC, $AN],
            'network.analytics.*'           => [$S, $A, $SEC, $AN],   // statistiques du réseau (lot A2)
            // Organisations : fédérations, employeurs, partenaires (lot S2, 2026-12-07)
            'network.organizations.index'   => [$S, $A, $SEC, $AN],
            'network.organizations.show'    => [$S, $A, $SEC, $AN],
            'network.organizations.*'       => [$S, $A],
            // Commercial
            'network.billing.*'             => [$S, $COM],
            'network.demos.*'               => [$S, $A, $COM],
            'network.partners.*'            => [$S, $A, $COM],   // programme partenaire (lot PA1)
            'network.partners.payouts.decide' => [$S, $A],       // versement : validation (4 yeux), jamais par le demandeur
            'network.partners.contract.save'    => [$S, $A],     // contrat type (lot PA2)
            'network.partners.contract.publish' => [$S, $A],
            'network.partners.clients.store'    => [$S, $A],     // rattachement d'une mutuelle cliente (lot PA2)
            'network.partners.clients.end'      => [$S, $A],
            'network.partners.commissions.rules.store' => [$S, $A],   // grille (lot PA3)
            'network.partners.commissions.rules.end'   => [$S, $A],
            'network.partners.commissions.validate'    => [$S, $A],   // validation ; le paiement est enregistré par une autre personne
            'network.partners.commissions.cancel'      => [$S, $A],
            'network.partners.commissions.pay'         => [$S, $A, $COM],
            'network.partners.commissions.compute'     => [$S, $A, $COM],
            'network.partners.campaigns.store'  => [$S, $A],          // campagnes (lot PA4)
            'network.partners.campaigns.close'  => [$S, $A],
            'network.partners.campaigns.cancel' => [$S, $A],
            'network.payments.campay'       => [$S, $A, $COM],   // passerelle CamPay : consultation
            'network.payments.campay.sync'  => [$S, $A, $COM],
            'network.payments.campay.update' => [$S],            // identifiants, mode, usages : super-administrateur seul
            'network.payments.campay.test'  => [$S],
            // Réseau social
            'network.moderation.*'          => [$S, $A, $M],
            'network.social.*'              => [$S, $A, $M],
            // Applications
            'network.appcenter.index'       => [$S, $A, $M],
            // Comptes et appareils (lot N2) : données personnelles → pas les modérateurs ni les analystes ;
            // adresses IP : super-administrateur et administrateur sécurité seulement.
            'network.appcenter.accounts'        => [$S, $A, $SEC],
            'network.appcenter.accounts.export' => [$S, $A, $SEC],
            'capacite.ip-appareils'             => [$S, $SEC],
            'network.appcenter.*'           => [$S],
            'network.android.feedback'      => [$S, $A, $M],
            'network.android.feedback.*'    => [$S, $A, $M],
            'network.android.*'             => [$S],
            // Configuration : lecture S + SEC, écriture S
            'network.config.index'          => [$S, $SEC],
            'network.config.countries'      => [$S, $SEC],
            'network.config.currencies'     => [$S, $SEC],
            'network.config.locales'        => [$S, $SEC],
            'network.config.providers'      => [$S, $SEC],
            'network.config.*'              => [$S],
            // Équipe du réseau
            'network.team.*'                => [$S],
        ];
    }

    /** Rôles autorisés pour une route (null = route non classée). */
    public static function rolesFor(string $route): ?array
    {
        $rules = self::rules();
        if (isset($rules[$route])) {
            return $rules[$route];
        }
        $best = null;
        $len = -1;
        foreach ($rules as $key => $roles) {
            if (str_ends_with($key, '.*')) {
                $prefix = substr($key, 0, -1);   // « network.config. »
                if (str_starts_with($route, $prefix) && strlen($prefix) > $len) {
                    $best = $roles;
                    $len = strlen($prefix);
                }
            }
        }

        return $best;
    }

    public static function classified(string $route): bool
    {
        return self::rolesFor($route) !== null;
    }

    /** Ce compte peut-il ouvrir cette route ? Route non classée : super-administrateur seulement. */
    public static function can(?NetworkUser $user, ?string $route): bool
    {
        if (! $user || ! $route || ! ($user->active ?? false)) {
            return false;
        }
        $allowed = self::rolesFor($route) ?? [self::S];

        return $user->hasAnyRole($allowed);
    }

    /** Page d'arrivée : la première rubrique du menu ouverte à ce compte. */
    public static function home(NetworkUser $user): string
    {
        foreach ([
            'network.mutuals.index', 'network.consolidation.index', 'network.billing.index', 'network.moderation.index',
            'network.appcenter.index', 'network.android.feedback', 'network.config.index',
        ] as $route) {
            if (self::can($user, $route)) {
                return route($route);
            }
        }

        return route('network.account.password');
    }

    public static function label(string $role): string
    {
        return __(self::ROLES[$role][0] ?? $role);
    }

    /** Libellés des rôles d'un compte, traduits. */
    public static function labelsOf(NetworkUser $user): array
    {
        return $user->getRoleNames()->map(fn ($r) => self::label($r))->all();
    }
}
