<?php

/*
 * Multilingue M5 (lot S4, 2026-12-09) : espace super-admin, page d'accueil, App Center et « Mes espaces »
 * traduits ; vocabulaire mxconnect.* du super-admin présent dans chaque langue.
 */

use App\Models\Central\Locale;
use App\Models\Central\NetworkUser;
use App\Support\Locales;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Locale::query()->update(['active' => true]);
    Locales::forgetCache();
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    Locales::forgetCache();
    app()->setLocale('fr');
});

it('fournit dans chaque langue le vocabulaire (mxconnect.*) employé par le super-admin', function () {
    $files = [resource_path('views/components/layouts/network.blade.php')];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/network'))) as $f) {
        if (str_ends_with((string) $f, '.blade.php')) {
            $files[] = (string) $f;
        }
    }
    foreach (glob(app_path('Http/Controllers/Network/*.php')) as $f) {
        $files[] = $f;
    }
    $keys = [];
    foreach ($files as $f) {
        preg_match_all("/mxconnect\.([a-z_]+(?:\.[a-z_0-9]+)+)/", file_get_contents($f), $m);
        $keys = array_merge($keys, $m[1]);
    }
    $keys = array_values(array_unique($keys));
    $fr = require lang_path('fr/mxconnect.php');
    expect(count($keys))->toBeGreaterThan(50);
    foreach (['en', 'pt', 'es', 'ar', 'sw', 'ha'] as $code) {
        $tr = require lang_path($code . '/mxconnect.php');
        foreach ($keys as $k) {
            if (is_string(\Illuminate\Support\Arr::get($fr, $k))) {
                expect(\Illuminate\Support\Arr::get($tr, $k))->toBeString("mxconnect.$k manque en $code");
            }
        }
    }
});

it('affiche l’espace super-admin, l’accueil, l’App Center et « Mes espaces » dans la langue choisie', function () {
    $c = $this->c;
    Role::findOrCreate('super_admin', 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true, 'locale' => 'pt']);
    $u->assignRole('super_admin');
    $as = test()->actingAs($u->fresh(), 'network')->withSession(['mfa_passed' => true]);

    $as->get($c . '/reseau/mutuelles')->assertOk()->assertSee('lang="pt"', false)->assertSee('Nova mútua')->assertDontSee('Nouvelle mutuelle');
    $as->get($c . '/reseau/facturation')->assertOk()->assertSee('Faturação SaaS');
    $as->get($c . '/reseau/organisations')->assertOk()->assertSee('Adicionar uma organização');

    $this->withUnencryptedCookie('mx_lang', 'en')->get($c . '/')->assertOk()->assertSee('Discover the platform');
    $this->withUnencryptedCookie('mx_lang', 'es')->get($c . '/applications')->assertOk()->assertSee('INSTALAR EN PC');
    $this->withUnencryptedCookie('mx_lang', 'ar')->get($c . '/mes-espaces')->assertOk()->assertSee('dir="rtl"', false)->assertSee('فضاءاتي');
    $this->withUnencryptedCookie('mx_lang', 'en')->get($c . '/se-connecter')->assertOk()->assertSee('Choose your space');
});
