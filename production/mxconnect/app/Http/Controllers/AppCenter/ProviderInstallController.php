<?php

namespace App\Http\Controllers\AppCenter;

use App\Http\Controllers\Controller;
use App\Support\AppCenter;
use Illuminate\Http\Request;

/**
 * MX-CONNECT PRO installable (écosystème, phase 3, lot P6 — 2026-12-15) : l'espace prestataire
 * central (/espace-prestataire) en application, sur le domaine principal.
 *
 * Même adresse que le réseau social : l'application est donc limitée à la PORTÉE « /espace-prestataire »
 * (identifiant propre, service worker enregistré sur cette portée seulement, jamais sur « / »), ce qui
 * permet d'installer les deux applications sur le même appareil. Les pages d'une mutuelle (sous-domaine,
 * ouvertes depuis l'espace) s'affichent dans la même fenêtre. Aucune donnée n'est mise en cache sur
 * l'appareil (voir /sw-pro.js) : pas de vérification de droits hors ligne.
 */
class ProviderInstallController extends Controller
{
    public const SCOPE = '/espace-prestataire';
    public const START = '/espace-prestataire?source=pwa-pro';

    public function show(Request $request)
    {
        $app = AppCenter::app('provider');
        abort_unless($app && $app->enabled, 404);
        $url = rtrim((string) config('app.url'), '/') . '/espace-prestataire/installer?appareil=android';
        try {
            $qr = (string) \F9WebLtd\QrCode\Facades\QrCode::size(180)->margin(1)->generate($url);
        } catch (\Throwable) {
            $qr = null;
        }

        return view('appcenter.install-pro', [
            'app' => $app,
            'qr' => $qr,
            'target' => $request->query('appareil') === 'android' ? 'android' : 'pc',
        ]);
    }

    public function manifest()
    {
        $app = AppCenter::app('provider');
        abort_unless($app && $app->enabled, 404);
        $icons = [
            ['src' => '/brand/pro/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => '/brand/pro/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
            ['src' => '/brand/pro/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
        if ($app->icon_path) {
            array_unshift($icons, ['src' => route('appcenter.icon', 'provider') . '?v=' . optional($app->updated_at)->timestamp, 'sizes' => '512x512', 'type' => 'image/png']);
        }

        return response()->json([
            'name' => $app->name ?: 'MX-CONNECT PRO',
            'short_name' => 'MX Pro',
            'description' => $app->description,
            'lang' => 'fr',
            'id' => self::SCOPE . '?app=mx-pro',
            'start_url' => self::START,
            'scope' => self::SCOPE,
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#F4F7FB',
            'theme_color' => '#0F766E',
            'categories' => ['business', 'health', 'medical'],
            'icons' => $icons,
            'shortcuts' => [
                ['name' => 'Vérifier les droits', 'url' => self::SCOPE . '/ouvrir/verify?source=pwa-pro', 'icons' => [['src' => '/brand/pro/icon-192.png', 'sizes' => '192x192']]],
                ['name' => 'Avis des mutuelles', 'url' => self::SCOPE . '/avis?source=pwa-pro', 'icons' => [['src' => '/brand/pro/icon-192.png', 'sizes' => '192x192']]],
            ],
            'related_applications' => [['platform' => 'webapp', 'url' => route('pro-app.manifest')]],
            'prefer_related_applications' => false,
        ], 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
