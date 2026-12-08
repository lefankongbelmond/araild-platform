<?php

namespace App\Support;

use App\Services\Social\EditorialService;

/**
 * Lot N3 : description de l'API de publication des pages (OpenAPI 3.1, lisible par les « actions » d'un GPT
 * personnalisé de ChatGPT) et des outils du serveur MCP (Claude et tout client MCP).
 * Source unique : les routes `pageapi.*` et les outils MCP sont décrits ICI (test de cohérence).
 */
class PageApi
{
    /** Routes protégées par un jeton (le test vérifie qu'elles sont toutes décrites). */
    public const ROUTES = ['pageapi.me', 'pageapi.posts.index', 'pageapi.posts.store', 'pageapi.posts.destroy', 'pageapi.mcp', 'pageapi.mcp.key'];

    public const MCP_PROTOCOLS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];

    public static function base(): string
    {
        return rtrim((string) config('app.url'), '/') . '/api/page/v1';
    }

    /** Outils MCP : nom → [description, schéma d'entrée]. Descriptions en français (lues par l'assistant). */
    public static function tools(): array
    {
        $rules = 'Règles : aucune donnée médicale ni information sur la santé d’une personne ; pas de nom d’adhérent ; ton '
            . 'professionnel ; au plus ' . EditorialService::MAX_BODY . ' caractères. La publication est en général « À valider » : '
            . 'un gestionnaire de la page la relira avant sa mise en ligne.';

        return [
            'informations_page' => ['Donne le nom de la page MX-CONNECT reliée à ce jeton, sa ville, sa présentation et les règles de publication.',
                ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false]],
            'lister_planning' => ['Liste les publications programmées de la page (à valider, programmées, publiées récemment, refusées avec leur motif).',
                ['type' => 'object', 'properties' => ['statut' => ['type' => 'string', 'enum' => ['proposed', 'approved', 'published', 'rejected', 'cancelled', 'failed'],
                    'description' => 'Filtrer sur un statut (facultatif).']], 'additionalProperties' => false]],
            'planifier_publication' => ['Programme une publication (texte et, si besoin, photos) sur la page MX-CONNECT à la date et l’heure indiquées. ' . $rules,
                ['type' => 'object', 'required' => ['texte', 'date_heure'], 'additionalProperties' => false, 'properties' => [
                    'texte' => ['type' => 'string', 'description' => 'Texte de la publication (sauts de ligne permis, liens https permis).'],
                    'date_heure' => ['type' => 'string', 'description' => 'Date et heure ISO 8601 avec fuseau, au moins ' . EditorialService::MIN_LEAD_MINUTES
                        . ' minutes dans le futur et au plus ' . EditorialService::MAX_AHEAD_DAYS . ' jours. Exemple : 2027-01-10T09:00:00+01:00 (heure du Cameroun).'],
                    'visibilite' => ['type' => 'string', 'enum' => ['public', 'followers'], 'description' => 'public (par défaut) ou abonnés seulement.'],
                    'images' => ['type' => 'array', 'maxItems' => EditorialService::MAX_IMAGES, 'items' => ['type' => 'string'],
                        'description' => 'Photos facultatives : au plus ' . EditorialService::MAX_IMAGES . ' adresses https publiques d’images (JPEG, PNG, WebP ou GIF, 5 Mo au plus). '
                            . 'Jamais de patient, de soin, d’ordonnance ni de visage sans accord.'],
                ]]],
            'annuler_publication' => ['Annule une publication programmée (à valider ou programmée) par son numéro.',
                ['type' => 'object', 'required' => ['id'], 'additionalProperties' => false, 'properties' => ['id' => ['type' => 'integer']]]],
        ];
    }

    public static function spec(): array
    {
        $post = ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer'], 'status' => ['type' => 'string', 'enum' => array_keys(\App\Models\Social\ScheduledPost::STATUSES)],
            'status_label' => ['type' => 'string'], 'publish_at' => ['type' => 'string', 'format' => 'date-time'], 'body' => ['type' => 'string'],
            'visibility' => ['type' => 'string'], 'ai_assisted' => ['type' => 'boolean'], 'source' => ['type' => 'string'],
            'decision_note' => ['type' => ['string', 'null']], 'post_url' => ['type' => ['string', 'null']], 'created_at' => ['type' => 'string'],
            'images' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]];
        $error = ['description' => 'Erreur', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
            'error' => ['type' => 'string'], 'message' => ['type' => 'string']]]]]];

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => 'MX-CONNECT — API de publication des pages', 'version' => '1.0.0',
                'description' => 'Planning éditorial d’une page du réseau MX-CONNECT (mutuelle ou page créée par un membre). Le jeton (mxp_…) '
                    . 'est créé dans le back-office de la mutuelle (Réseau social → Planning éditorial) ou, pour une page de membre, dans '
                    . '« Gérer la page → Planning ». Il ne donne accès qu’à cette page. Les publications proposées '
                    . 'restent « À valider » sauf réglage contraire du jeton. Aucune donnée médicale.'],
            'servers' => [['url' => self::base()]],
            'components' => [
                'securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer']],
                'schemas' => ['ScheduledPost' => $post],
            ],
            'security' => [['bearer' => []]],
            'paths' => [
                '/page' => ['get' => ['operationId' => 'informationsPage', 'summary' => 'Page reliée au jeton et règles de publication',
                    'responses' => ['200' => ['description' => 'Page', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]], '401' => $error]]],
                '/scheduled-posts' => [
                    'get' => ['operationId' => 'listerPlanning', 'summary' => 'Publications programmées de la page',
                        'parameters' => [['name' => 'status', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => array_keys(\App\Models\Social\ScheduledPost::STATUSES)]]],
                        'responses' => ['200' => ['description' => 'Liste', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ScheduledPost']]]]]]], '401' => $error]],
                    'post' => ['operationId' => 'planifierPublication', 'summary' => 'Programmer une publication (texte, photos facultatives)',
                        'description' => 'Aucune donnée médicale ni nom d’adhérent. Date ISO 8601 avec fuseau, au moins ' . EditorialService::MIN_LEAD_MINUTES . ' minutes dans le futur.',
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['body', 'publish_at'], 'properties' => [
                            'body' => ['type' => 'string', 'maxLength' => EditorialService::MAX_BODY],
                            'publish_at' => ['type' => 'string', 'format' => 'date-time', 'example' => '2027-01-10T09:00:00+01:00'],
                            'visibility' => ['type' => 'string', 'enum' => ['public', 'followers']],
                            'image_urls' => ['type' => 'array', 'maxItems' => EditorialService::MAX_IMAGES, 'items' => ['type' => 'string', 'format' => 'uri'],
                                'description' => 'Photos facultatives : adresses https publiques d’images JPEG, PNG, WebP ou GIF (5 Mo au plus).'],
                        ]]]]],
                        'responses' => ['201' => ['description' => 'Programmée', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ScheduledPost']]]],
                            '401' => $error, '422' => $error, '429' => $error]],
                ],
                '/scheduled-posts/{id}' => ['delete' => ['operationId' => 'annulerPublication', 'summary' => 'Annuler une publication non encore publiée',
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Annulée', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ScheduledPost']]]],
                        '401' => $error, '404' => $error, '422' => $error]]],
            ],
        ];
    }
}
