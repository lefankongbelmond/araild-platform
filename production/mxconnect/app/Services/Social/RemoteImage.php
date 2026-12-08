<?php

namespace App\Services\Social;

/**
 * Lot N5 (2027-01-08) : téléchargement d'une photo proposée par un assistant (adresse https publique).
 * Passe par la protection anti-SSRF de LinkPreviewService (IP publiques seulement, redirections contrôlées,
 * taille bornée). Isolé dans une classe pour pouvoir être remplacé dans les tests automatisés.
 */
class RemoteImage
{
    public const MAX_BYTES = 5_000_000;

    public function __construct(private LinkPreviewService $previews) {}

    /** Contenu brut de l'image, ou null si l'adresse est refusée, introuvable ou trop lourde. */
    public function fetch(string $url): ?string
    {
        $p = parse_url($url);
        if (strtolower($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || strlen($url) > 2000) {
            return null;
        }

        return $this->previews->downloadImage($url, self::MAX_BYTES);
    }
}
