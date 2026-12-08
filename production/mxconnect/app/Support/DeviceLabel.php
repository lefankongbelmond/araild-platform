<?php

namespace App\Support;

/**
 * Lecture simple de l'agent utilisateur : type d'appareil, système, navigateur.
 * Indicatif seulement (un navigateur peut annoncer autre chose) ; aucun identifiant d'appareil.
 */
class DeviceLabel
{
    /** @return array{type: string, os: string, browser: string} type = mobile|tablet|desktop|unknown */
    public static function parse(?string $ua): array
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return ['type' => 'unknown', 'os' => '', 'browser' => ''];
        }
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            (bool) preg_match('/iPhone|iPod/', $ua) => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };
        $browser = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Edg/') || str_contains($ua, 'EdgA/') || str_contains($ua, 'EdgiOS') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => '',
        };
        $type = match (true) {
            $os === 'iPad' || (str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile')) => 'tablet',
            in_array($os, ['Android', 'iPhone'], true) || str_contains($ua, 'Mobile') => 'mobile',
            $os !== '' => 'desktop',
            default => 'unknown',
        };

        return ['type' => $type, 'os' => $os, 'browser' => $browser];
    }

    /** « Android · Chrome » ; chaîne vide si rien n'est reconnu (afficher alors « Appareil »). */
    public static function label(?string $ua): string
    {
        $p = self::parse($ua);

        return trim(implode(' · ', array_filter([$p['os'], $p['browser']])));
    }
}
