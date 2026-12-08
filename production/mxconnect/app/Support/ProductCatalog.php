<?php

namespace App\Support;

/**
 * Catalogue des produits et des modules de l'écosystème MX-CONNECT (phase 2, lot S3 — 2026-12-08).
 * SOURCE UNIQUE : lue par les plans d'abonnement (super-admin), par le contrôle d'accès des mutuelles
 * (App\Support\Entitlements, middleware TenantSubscriptionGuard), par la page « Abonnement » de la
 * mutuelle et par le catalogue affiché au super-admin.
 *
 * Modules de MX-CONNECT MUTUELLE : chaque module regroupe des routes du back-office (préfixes de nom de
 * route, le plus précis l'emporte). Une route qui n'appartient à aucun module fait partie du SOCLE,
 * toujours inclus (adhérents, souscriptions, cotisations, formules, équipe, paramètres…).
 * Un module non inclus dans l'offre reste CONSULTABLE (les données appartiennent à la mutuelle) :
 * seules les opérations d'écriture sont refusées.
 */
final class ProductCatalog
{
    /** Produits : code => [nom, description, état]. État : available | partial | planned. */
    public const PRODUCTS = [
        'mutuelle'   => ['MX-CONNECT MUTUELLE', 'Gestion complète de la mutuelle : adhérents, cotisations, prestations, finances, pilotage.', 'available'],
        'provider'   => ['MX-CONNECT PROVIDER', 'Espace des établissements de soins : vérification des droits, prises en charge, facturation.', 'available'],
        'federation' => ['MX-CONNECT FEDERATION', 'Fédérations et réseaux mutualistes : affiliation des mutuelles, indicateurs agrégés avec seuil de confidentialité, missions de supervision.', 'available'],
        'entreprise' => ['MX-CONNECT ENTREPRISE', 'Employeurs : contrats collectifs dans la mutuelle de leur choix, espace RH, appels de cotisation groupés, tableau de bord RH.', 'available'],
        'community'  => ['MX-CONNECT COMMUNITY', 'Réseau social : publications, groupes, projets, événements, messagerie, adhésion en ligne, publication planifiée.', 'available'],
        'analytics'  => ['MX-CONNECT ANALYTICS', 'Pilotage de chaque mutuelle, fidélisation, statistiques comparées du réseau, rapports mensuels par e-mail.', 'available'],
        'partners'   => ['MX-CONNECT PARTNERS', 'Partenaires commerciaux : programme, contrat, prospects, commissions sur factures payées, campagnes.', 'available'],
    ];

    public const STATES = [
        'available' => 'Disponible',
        'partial'   => 'En partie disponible',
        'planned'   => 'Prévu',
    ];

    /** Gammes d'offres (simple libellé : le contenu de chaque offre est fixé plan par plan). */
    public const TIERS = [
        'starter'      => 'Starter',
        'professional' => 'Professional',
        'business'     => 'Business',
        'enterprise'   => 'Enterprise',
    ];

    /** Modules de MX-CONNECT MUTUELLE : code => [libellé, description, préfixes de routes]. */
    public const MUTUAL_MODULES = [
        'core' => ['Socle', 'Adhérents, cartes, souscriptions, cotisations, formules et garanties, équipe, paramètres. Toujours inclus.', []],
        'benefits' => ['Prestations et tiers payant', 'Recours, accords préalables, pharmacie, dérogations, prestataires conventionnés, portail prestataire, factures des prestataires, hospitalisations, alertes.',
            ['claims.', 'preauth.', 'pharmacy.', 'derogations.', 'providers.', 'portal.', 'invoices.', 'billing.', 'alerts.', 'cases.', 'stays.', 'stock.']],
        'finance' => ['Trésorerie et comptabilité', 'Trésorerie, journal et états comptables SYSCOHADA, opérations diverses, clôture, budget, solvabilité.',
            ['treasury.', 'accounting.', 'budget.', 'solvency.']],
        'reporting' => ['Pilotage et rapports', 'Tableau de bord de pilotage, rapports d’activité, exports.', ['reports.']],
        'compliance' => ['Conformité et qualité', 'Journal d’audit, qualité, risques, incidents, réclamations.', ['audit.', 'quality.', 'risks.', 'incidents.', 'complaints.']],
        'community' => ['Réseau social de la mutuelle', 'Page publique, groupes, projets et engagement, messagerie, adhésions en ligne.',
            ['social-presence.', 'social-groups.', 'engagement.', 'conversations.', 'online-adhesions.']],
        'member_portal' => ['Portail adhérent', 'Codes d’activation du portail adhérent et demandes des adhérents.', ['member-requests.', 'members.portal.']],
    ];

    /** Modules qu'un plan peut inclure ou non (le socle est toujours inclus). */
    public static function optionalModules(): array
    {
        return array_values(array_diff(array_keys(self::MUTUAL_MODULES), ['core']));
    }

    /** Module d'une route du back-office des mutuelles (« core » si aucune règle). */
    public static function moduleOf(string $route): string
    {
        $best = 'core';
        $len = 0;
        foreach (self::MUTUAL_MODULES as $code => [, , $prefixes]) {
            foreach ($prefixes as $p) {
                if (str_starts_with($route, $p) && strlen($p) > $len) {
                    $best = $code;
                    $len = strlen($p);
                }
            }
        }

        return $best;
    }

    public static function moduleLabel(string $code): string
    {
        return __(self::MUTUAL_MODULES[$code][0] ?? $code);
    }

    /** Liste [libellé] des modules, pour TranslatableLabels. */
    public static function labels(): array
    {
        $out = [];
        foreach (self::MUTUAL_MODULES as [$label, $desc]) {
            $out[] = $label;
            $out[] = $desc;
        }
        foreach (self::PRODUCTS as [, $desc]) {
            $out[] = $desc;
        }

        return $out;
    }
}
