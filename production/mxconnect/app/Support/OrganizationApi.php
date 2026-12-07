<?php

namespace App\Support;

/**
 * API des organisations, version 1 (phase 7, lot I1 — VERSION 2027.01.02). Source unique :
 * portées par type d'organisation, portée exigée par route, description OpenAPI 3.1.
 * Lecture seule, mêmes données que l'espace organisation : agrégats, jamais de donnée nominative d'adhérent
 * ni de donnée de santé ; pour une entreprise, aucun salarié nommé.
 */
final class OrganizationApi
{
    public const PREFIX = 'mxo_';
    public const DURATIONS = [30, 90, 365];

    /** Type d'organisation => portée => libellé. */
    public const SCOPES = [
        'federation' => ['federation.indicators' => 'Indicateurs du réseau (totaux et par mutuelle, seuil de confidentialité appliqué)'],
        'employer'   => ['employer.indicators' => 'Tableau de bord RH (totaux de l’année)', 'employer.contracts' => 'Contrats collectifs (sans salarié nommé)'],
        'partner'    => ['partner.summary' => 'Programme partenaire (visites, demandes, mutuelles clientes)', 'partner.commissions' => 'Commissions et paiements'],
    ];

    /** Route => portée exigée (null = seulement un jeton valide). */
    public const ROUTES = [
        'orgapi.me'                   => null,
        'orgapi.federation.indicators' => 'federation.indicators',
        'orgapi.employer.indicators'  => 'employer.indicators',
        'orgapi.employer.contracts'   => 'employer.contracts',
        'orgapi.partner.summary'      => 'partner.summary',
        'orgapi.partner.commissions'  => 'partner.commissions',
    ];

    public static function scopesFor(?string $type): array
    {
        return self::SCOPES[$type] ?? [];
    }

    /** Description OpenAPI 3.1 (servie en JSON et lue par la page développeurs). */
    public static function spec(): array
    {
        $base = rtrim((string) config('app.url'), '/') . '/api/org/v1';
        $err = ['description' => 'Erreur', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]];
        $year = ['name' => 'annee', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer'], 'description' => 'Année (année en cours par défaut ; année en cours et deux précédentes).'];
        $op = fn (string $id, string $summary, string $desc, ?string $scope, array $params = []) => ['get' => array_filter([
            'operationId' => $id, 'summary' => $summary, 'description' => $desc . ($scope ? " Portée exigée : `{$scope}`." : ''),
            'tags' => [$scope ? explode('.', $scope)[0] : 'organisation'], 'parameters' => $params ?: null,
            'responses' => ['200' => ['description' => 'Réponse JSON', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]],
                '401' => $err, '403' => $err, '429' => $err],
        ])];

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => 'API MX-CONNECT des organisations', 'version' => '1.0.0',
                'description' => "Lecture seule. Jeton créé par l'administrateur de l'organisation dans son espace (Paramètres → API), affiché une seule fois, valable 30, 90 ou 365 jours, révocable. "
                    . 'Limite : 60 requêtes par minute et par jeton. Montants en unités mineures de la devise (`currency_id` / `currency`), jamais convertis. '
                    . "Aucune donnée nominative d'adhérent ni de santé."],
            'servers' => [['url' => $base]],
            'security' => [['bearerAuth' => []]],
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Jeton `mxo_…` dans l’en-tête `Authorization: Bearer`.']],
                'schemas' => ['Error' => ['type' => 'object', 'properties' => ['error' => ['type' => 'string'], 'message' => ['type' => 'string']], 'required' => ['error']]],
            ],
            'paths' => [
                '/organisation' => $op('organisation', 'Organisation du jeton', 'Nom, type et portées du jeton utilisé.', null),
                '/federation/indicators' => $op('federationIndicators', 'Indicateurs du réseau', 'Totaux et lignes par mutuelle affiliée (une mutuelle de moins de 10 adhérents est masquée et exclue des totaux).', 'federation.indicators', [$year]),
                '/employer/indicators' => $op('employerIndicators', 'Tableau de bord RH', 'Totaux de l’année : salariés couverts, demandes, appels de cotisation.', 'employer.indicators', [$year]),
                '/employer/contracts' => $op('employerContracts', 'Contrats collectifs', 'Un élément par contrat : mutuelle, référence, formule, part patronale, statut, nombre de salariés.', 'employer.contracts'),
                '/partner/summary' => $op('partnerSummary', 'Programme partenaire', 'Code, visites, demandes de démonstration (sans identité), mutuelles clientes.', 'partner.summary'),
                '/partner/commissions' => $op('partnerCommissions', 'Commissions', 'Portefeuille par devise, commissions (50 par page) et paiements reçus.', 'partner.commissions',
                    [['name' => 'page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'minimum' => 1]]]),
            ],
        ];
    }
}
