<?php

/*
 * Écosystème, phase 3, lot P6 (2026-12-15) : MX-CONNECT PRO, l'espace prestataire central installable.
 * Manifeste limité à /espace-prestataire (installable à côté du réseau social sur la même adresse),
 * service worker enregistré sur cette portée seulement, page d'installation, carte de l'App Center,
 * statistiques anonymes, administration (sans APK).
 */

use App\Models\AppCenter\AppCenterApp;
use App\Models\AppCenter\AppCenterInstall;
use App\Models\AppCenter\AppCenterStat;
use App\Support\AppCenter;

beforeEach(function () {
    AppCenter::forget();
    AppCenterStat::query()->delete();
    AppCenterInstall::query()->delete();
    AppCenterApp::query()->delete();
    AppCenter::forget();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('publie un manifeste limité à l’espace prestataire, distinct de celui du réseau social', function () {
    $r = $this->get('/espace-prestataire/app.webmanifest')->assertOk();
    expect($r->headers->get('Content-Type'))->toContain('application/manifest+json');
    $m = $r->json();
    expect($m['scope'])->toBe('/espace-prestataire')
        ->and($m['id'])->toBe('/espace-prestataire?app=mx-pro')
        ->and($m['start_url'])->toStartWith('/espace-prestataire')
        ->and($m['name'])->toBe('MX-CONNECT PRO')
        ->and(collect($m['icons'])->pluck('src')->all())->toContain('/brand/pro/icon-512.png')
        ->and(collect($m['icons'])->where('purpose', 'maskable')->count())->toBe(1);
    foreach ($m['shortcuts'] as $s) {
        expect($s['url'])->toStartWith('/espace-prestataire');
    }
    // Le manifeste du réseau social garde son identité (id « /fil », portée « / »).
    $social = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
    expect($social['id'])->toBe('/fil')->and($m['id'])->not->toBe($social['id']);
    // Fichiers servis par le domaine principal : icônes, service worker, page hors ligne.
    foreach (['brand/pro/icon-192.png', 'brand/pro/icon-512.png', 'brand/pro/icon-maskable-512.png', 'brand/pro/apple-touch-icon.png', 'sw-pro.js', 'hors-ligne-pro.html', 'brand/appcenter/pro-ecran.jpg'] as $f) {
        expect(is_file(public_path($f)))->toBeTrue($f);
    }
    $sw = file_get_contents(public_path('sw-pro.js'));
    expect($sw)->toContain("const OFFLINE = '/hors-ligne-pro.html'")->not->toContain('/espace-prestataire/');
});

it('rend l’espace prestataire installable : page d’installation, gabarit, service worker sur sa seule portée', function () {
    $this->get('/espace-prestataire/installer')->assertOk()
        ->assertSee('Installer MX-CONNECT PRO')->assertSee('data-app="provider"', false)->assertSee('data-app-install', false)
        ->assertSee('href="' . route('pro-app.manifest') . '"', false)
        ->assertSee("registerWorker('/sw-pro.js', '/espace-prestataire')", false)
        ->assertSee('les droits ne se vérifient jamais hors ligne');
    // Pages de l'espace (ici la connexion) : manifeste PRO, service worker sur /espace-prestataire.
    $this->get('/espace-prestataire/connexion')->assertOk()
        ->assertSee('rel="manifest" href="' . route('pro-app.manifest') . '"', false)
        ->assertSee("MXApp.registerWorker('/sw-pro.js', '/espace-prestataire')", false)
        ->assertSee('data-app="provider"', false);
    // Icône par défaut de la carte : l'icône PRO.
    $this->get('/applications/provider/icone.png')->assertRedirect('/brand/pro/icon-512.png');
});

it('présente MX-CONNECT PRO dans l’App Center, compte ses événements et se désactive', function () {
    $this->get('/applications')->assertOk()->assertSee('MX-CONNECT PRO')->assertSee('Trois applications, un même écosystème')
        ->assertSee('data-install="provider"', false)->assertSee('Réservée aux établissements de soins conventionnés');
    $device = str_repeat('cd', 16);
    $this->postJson('/applications/evenement', ['app' => 'provider', 'event' => 'click_pc', 'os' => 'windows', 'browser' => 'chrome'])->assertNoContent();
    $this->postJson('/applications/evenement', ['app' => 'provider', 'event' => 'installed', 'os' => 'windows', 'browser' => 'edge', 'device' => $device])->assertNoContent();
    expect(AppCenterInstall::where('app', 'provider')->count())->toBe(1)
        ->and(AppCenter::summary(30)['provider']['installs_total'])->toBe(1);

    AppCenterApp::where('key', 'provider')->update(['enabled' => false]);
    AppCenter::forget();
    $this->get('/espace-prestataire/installer')->assertNotFound();
    $this->get('/espace-prestataire/app.webmanifest')->assertNotFound();
});

it('s’administre comme les autres applications, sans dépôt d’APK', function () {
    acAdmin()->get('/reseau/app-center/provider')->assertOk()->assertSee('/espace-prestataire/installer')->assertDontSee('APK Android officiel');
    acAdmin()->post('/reseau/app-center/provider', ['name' => 'MX-CONNECT PRO', 'description' => 'L’espace des établissements.', 'features' => "Droits\nFactures",
        'version_auto' => '1', 'enabled' => '1'])->assertRedirect();
    expect(AppCenterApp::where('key', 'provider')->value('features'))->toBe(['Droits', 'Factures']);
    acAdmin('moderator')->get('/reseau/app-center')->assertOk()->assertSee('MX-CONNECT PRO');
});
