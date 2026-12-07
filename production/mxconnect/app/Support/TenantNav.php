<?php

namespace App\Support;

/**
 * Navigation du back-office des mutuelles. Les droits viennent de la matrice
 * App\Support\TenantAccess (appliquée aussi à chaque route) : le menu et la page
 * « Rôles et droits » affichent donc exactement ce que le code applique.
 */
class TenantNav
{
    public const ROLE_LABELS = [
        'mutual_admin'         => 'Administrateur',
        'enrollment_agent'     => 'Agent d’adhésion',
        'controller_validator' => 'Contrôleur-validateur',
        'benefits_manager'     => 'Gestionnaire des prestations',
        'treasurer_accountant' => 'Trésorier-comptable',
        'community_manager'    => 'Chargé de communication',
        'provider'             => 'Prestataire de soins',
        'auditor'              => 'Auditeur / contrôle interne',
        'medical_advisor'      => 'Médecin-conseil',
        'contribution_manager' => 'Gestionnaire des cotisations',
    ];

    public const ROLE_DESCRIPTIONS = [
        'mutual_admin'         => 'Pilote la mutuelle : tous les écrans, l’équipe et les rôles, les décisions finales.',
        'enrollment_agent'     => 'Saisit les adhésions et les souscriptions ; instruit les adhésions en ligne.',
        'controller_validator' => 'Valide ce que d’autres ont saisi (adhésions, prestations) : contrôle « 4 yeux ».',
        'benefits_manager'     => 'Saisit les recours et les prestations (données de santé) ; prépare la facturation.',
        'treasurer_accountant' => 'Cotisations, paiements, trésorerie, comptabilité SYSCOHADA, budget. Voit les montants des recours, pas leur détail médical.',
        'community_manager'    => 'Page publique, publications, groupes, projets et messages du réseau social.',
        'provider'             => 'Prestataire de soins conventionné : uniquement son portail (vérifier les droits, déclarer ses prises en charge, suivre ses factures).',
        'auditor'              => 'Lecture seule : finances, registres, journal d’audit. Aucune donnée de santé, aucune saisie. Ne se cumule avec aucun autre rôle.',
        'medical_advisor'      => 'Examine les accords préalables soumis à avis médical et les dérogations ; consulte le détail médical des recours. Ne paie pas.',
        'contribution_manager' => 'Encaisse les cotisations au guichet, tient les échéanciers et les relevés des adhérents, demande l’annulation d’un encaissement. Pas de trésorerie, de comptabilité ni de donnée de santé.',
    ];

    /** Écrans sans entrée propre dans le menu : entrée à mettre en évidence. */
    public const ACTIVE_ALIASES = [
        'settings.identity' => 'settings.index',
        'affiliations.index' => 'settings.index',
        'settings.subscription' => 'settings.index',
        'cases.show'          => 'cases.index',
        'governance.show'     => 'governance.index',
        'supervision.show'    => 'supervision.index',
        'collective.show'     => 'collective.index',
        'collective.calls.show' => 'collective.index',
        'governance.meetings.show' => 'governance.index',
        'portal.cases.show'   => 'portal.cases',
        'accounting.ledger' => 'accounting.balance',
        'accounting.income' => 'accounting.balance',
        'accounting.sheet'  => 'accounting.balance',
        'accounting.closing.index' => 'accounting.balance',
        'contributions.member'     => 'contributions.index',
        'contributions.policy'     => 'contributions.index',
        'accounting.chart'  => 'accounting.journal',
        'formulas.show'       => 'formulas.index',
        'invoices.show'       => 'invoices.index',
        'portal.invoices.show' => 'portal.invoices',
        'formula-migrations.create' => 'formula-migrations.index',
        'formula-migrations.show'   => 'formula-migrations.index',
        'formulas.categories' => 'formulas.index',
        'preauth.show'        => 'preauth.index',
        'pharmacy.policy'     => 'pharmacy.index',
        'portal.preauth.create' => 'portal.preauth',
        'portal.stays.show'   => 'portal.stays',
        'portal.stays.create' => 'portal.stays',
        'stays.show'          => 'stays.index',
        'portal.pharmacy'     => 'portal.index',
    ];

    /** Menu regroupé par domaine : route => [libellé ou clé de traduction, icône]. */
    public static function groups(): array
    {
        return [
            'Portail prestataire' => [
                'portal.index'    => ['Vérifier les droits', 'shield'],
                'portal.claims'   => ['Mes prises en charge', 'clipboard'],
                'portal.invoices' => ['Mes factures', 'receipt'],
                'portal.preauth'  => ['Accords préalables', 'shield'],
                'portal.stays'    => ['Hospitalisations', 'stethoscope'],
                'portal.stock'    => ['Ruptures de stock', 'alert'],
                'portal.cases'    => ['Messages et réclamations', 'message'],
            ],
            'Pilotage' => [
                'reports.dashboard'   => ['Tableau de bord', 'chart'],
                'reports.retention'   => ['Renouvellement et fidélisation', 'history'],
            ],
            'Gestion des adhérents' => [
                'members.index'       => ['mxconnect.member.plural', 'users'],
                'cards.index'         => ['Cartes de membre', 'card'],
                'member-notifications.index' => ['Notifications aux membres', 'send'],
                'member-requests.index' => ['Demandes des adhérents', 'inbox'],
                'subscriptions.index' => ['mxconnect.subscription.plural', 'file'],
                'renewals.index'      => ['Renouvellements à venir', 'history'],
                'collective.index'    => ['Contrats collectifs', 'library'],
                'claims.index'        => ['mxconnect.claim.plural', 'clipboard'],
                'preauth.index'       => ['Accords préalables', 'shield'],
                'stays.index'         => ['Hospitalisations', 'stethoscope'],
                'pharmacy.index'      => ['Pharmacie', 'pill'],
                'stock.index'         => ['Ruptures de stock', 'alert'],
                'alerts.index'        => ['mxconnect.alert.plural', 'bell'],
            ],
            'Facturation et finances' => [
                'billing.dashboard'   => ['Facturation', 'receipt'],
                'billing.quote'       => ['Calcul de quote-part', 'calculator'],
                'invoices.index'      => ['Factures des prestataires', 'receipt'],
                'cases.index'         => ['Messages des établissements', 'message'],
                'reports.index'       => ['Rapports d’activité', 'chart'],
                'contributions.index' => ['mxconnect.contribution.plural', 'coins'],
                'budget.index'        => ['Budget', 'pie'],
                'treasury.dashboard'  => ['mxconnect.treasury.title', 'wallet'],
                'accounting.journal'  => ['mxconnect.accounting.journal', 'book'],
                'accounting.entries.index' => ['Opérations diverses', 'book'],
                'accounting.balance'  => ['États comptables', 'book'],
                'solvency.dashboard'  => ['mxconnect.solvency.nav', 'chart'],
            ],
            'Vie de la mutuelle' => [
                'governance.index'    => ['Organes et réunions', 'users'],
                'official-docs.index' => ['Documents officiels', 'file'],
                'supervision.index'   => ['Missions de la fédération', 'shield'],
            ],
            'Conformité et qualité' => [
                'audit.index'         => ['mxconnect.audit.title', 'history'],
                'quality.index'       => ['mxconnect.quality.nav', 'shield'],
                'risks.index'         => ['mxconnect.risk.nav', 'alert'],
                'incidents.index'     => ['mxconnect.incident.nav', 'zap'],
                'complaints.index'    => ['mxconnect.complaint.nav', 'inbox'],
                'signal.create'       => ['Signaler un incident', 'alert'],
            ],
            'Réseau social' => [
                'social-presence.index'  => ['mxconnect.social.nav', 'globe'],
                'online-adhesions.index' => ['mxconnect.social.adhesions_nav', 'user-plus'],
                'engagement.index'       => ['mxconnect.social.engagement_nav', 'clipboard'],
                'conversations.index'    => ['mxconnect.social.messages_nav', 'message'],
            ],
            'Paramètres' => [
                'settings.index'   => ['Tous les paramètres', 'settings'],
                'team.index'       => ['Équipe et rôles', 'lock'],
                'providers.index'  => ['Prestataires conventionnés', 'stethoscope'],
                'formulas.index'   => ['Catalogue des formules', 'library'],
                'formula-migrations.index' => ['Changements de formule', 'users'],
                'derogations.index' => ['Dérogations', 'shield'],
                'guarantees.index' => ['mxconnect.guarantee.plural', 'heart'],
                'antennas.index'   => ['mxconnect.param.antennas', 'pin'],
                'act-types.index'  => ['mxconnect.param.act_types', 'stethoscope'],
                'medicines.index'  => ['mxconnect.param.medicines', 'pill'],
            ],
        ];
    }

    /** Une rubrique est-elle accessible à ce rôle ? (matrice TenantAccess) */
    public static function allows(string $route, string $role): bool
    {
        return TenantAccess::allows($route, $role);
    }
}
