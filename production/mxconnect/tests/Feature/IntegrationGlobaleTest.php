<?php

/*
 * Phase 7, lot I2 (2027-01-06) : garde-fous d'ensemble, rejoués à chaque livraison.
 *  - toutes les vues Blade se compilent en PHP valide (une vue rarement ouverte peut casser sans qu'aucun test ne l'ouvre) ;
 *  - tout le code PHP de app/, routes/, config/ et database/ est syntaxiquement valide ;
 *  - chaque route a un nom unique (sinon « route:cache » échoue sur l'hébergement) ;
 *  - chaque tâche planifiée appelle une commande qui existe ;
 *  - les API (organisations, pages) et l'espace organisation n'ont aucune route non classée.
 */

use App\Support\OrganizationApi;
use App\Support\PageApi;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

function igParses(string $php): ?string
{
    try {
        token_get_all($php, TOKEN_PARSE);

        return null;
    } catch (\ParseError $e) {
        return $e->getMessage() . ' (ligne ' . $e->getLine() . ')';
    }
}

it('compile toutes les vues Blade en PHP valide', function () {
    $compiler = app('blade.compiler');
    $bad = [];
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS)) as $f) {
        if (! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $n++;
        if ($err = igParses($compiler->compileString(file_get_contents($f->getPathname())))) {
            $bad[] = str_replace(resource_path('views') . '/', '', $f->getPathname()) . ' : ' . $err;
        }
    }
    expect($n)->toBeGreaterThan(300)->and($bad)->toBe([]);
});

it('n’a aucune erreur de syntaxe PHP dans le code de l’application', function () {
    $bad = [];
    foreach (['app', 'routes', 'config', 'database', 'bootstrap/app.php'] as $dir) {
        $path = base_path($dir);
        $files = is_file($path) ? [new SplFileInfo($path)] : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $f) {
            if (str_ends_with($f->getFilename(), '.php') && ($err = igParses(file_get_contents($f->getPathname())))) {
                $bad[] = $f->getPathname() . ' : ' . $err;
            }
        }
    }
    expect($bad)->toBe([]);
});

it('ne donne jamais le même nom à deux routes et planifie seulement des commandes existantes', function () {
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => $r->getName());
    $dupes = $routes->countBy(fn ($r) => $r->getName())->filter(fn ($c) => $c > 1)->keys()->all();
    expect($dupes)->toBe([]);

    $known = array_keys(Artisan::all());
    $missing = [];
    foreach (app(Schedule::class)->events() as $e) {
        if (preg_match("/artisan'?\\s+'?([a-z0-9:-]+)/i", (string) $e->command, $m) && ! in_array($m[1], $known, true)) {
            $missing[] = $m[1];
        }
    }
    expect(count(app(Schedule::class)->events()))->toBeGreaterThanOrEqual(12)->and($missing)->toBe([]);
});

it('classe toutes les routes des API et de l’espace organisation', function () {
    $names = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => (string) $r->getName());
    $orgApi = $names->filter(fn ($n) => str_starts_with($n, 'orgapi.') && $n !== 'orgapi.openapi')->values()->all();
    expect(array_diff($orgApi, array_keys(OrganizationApi::ROUTES)))->toBe([]);
    $pageApi = $names->filter(fn ($n) => str_starts_with($n, 'pageapi.') && $n !== 'pageapi.openapi')->values()->all();
    expect(array_values(array_diff($pageApi, PageApi::ROUTES)))->toBe([]);
    // Espace organisation : en dehors des pages de connexion (avant l'ouverture de l'espace), toute route est classée.
    $entry = ['org.login', 'org.login.store', 'org.forgot', 'org.forgot.send', 'org.reset', 'org.reset.update', 'org.logout',
        'org.password', 'org.password.update', 'org.mfa.enroll', 'org.mfa.confirm', 'org.mfa.challenge', 'org.mfa.verify'];
    $unclassified = $names->filter(fn ($n) => str_starts_with($n, 'org.') && ! in_array($n, $entry, true)
        && ! array_key_exists($n, \App\Support\OrganizationAccess::ROUTES))->values()->all();
    expect($unclassified)->toBe([]);
});

it('dessine une icône pour chaque entrée des menus des quatre espaces', function () {
    $keys = function (string $file): array {
        $t = file_get_contents($file);
        $i = strpos($t, '$icons = [');
        $block = substr($t, $i, strpos($t, '];', $i) - $i);
        preg_match_all("/^\\s*'([a-z-]+)'\\s*=>/m", $block, $m);

        return $m[1];
    };
    $component = $keys(resource_path('views/components/tenant/icon.blade.php'));
    $missing = [];
    // Back-office des mutuelles : icônes de TenantNav, dessinées par le gabarit lui-même.
    $tenant = $keys(resource_path('views/components/layouts/tenant.blade.php'));
    preg_match_all("/=>\\s*\\['[^']+',\\s*'([a-z-]+)'\\]/", file_get_contents(app_path('Support/TenantNav.php')), $m);
    foreach (array_unique($m[1]) as $n) {
        if (! in_array($n, $tenant, true)) {
            $missing[] = 'tenant:' . $n;
        }
    }
    // Super-admin : icônes du gabarit réseau.
    $network = $keys(resource_path('views/components/layouts/network.blade.php'));
    $t = file_get_contents(resource_path('views/components/layouts/network.blade.php'));
    preg_match_all("/__\\('(?:[^'\\\\]|\\\\.)*'\\),\\s*'([a-z-]+)'/", $t, $m);
    foreach (array_unique($m[1]) as $n) {
        if (! in_array($n, $network, true)) {
            $missing[] = 'network:' . $n;
        }
    }
    // Établissements et organisations : composant <x-tenant.icon>, et partout où il est employé.
    foreach (['provider', 'organization'] as $l) {
        preg_match_all("/__\\('(?:[^'\\\\]|\\\\.)*'\\),\\s*'([a-z-]+)'/", file_get_contents(resource_path("views/components/layouts/{$l}.blade.php")), $m);
        foreach (array_unique($m[1]) as $n) {
            if (! in_array($n, $component, true)) {
                $missing[] = $l . ':' . $n;
            }
        }
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    foreach ($it as $f) {
        if (str_ends_with($f->getFilename(), '.blade.php')) {
            preg_match_all('/<x-tenant\.icon\s+name="([a-z-]+)"/', file_get_contents($f->getPathname()), $m);
            foreach ($m[1] as $n) {
                if (! in_array($n, $component, true)) {
                    $missing[] = basename($f->getPathname()) . ':' . $n;
                }
            }
        }
    }
    expect(array_values(array_unique($missing)))->toBe([]);
});

// Retests de la phase 7 (2027-01-12) : des messages affichés à l'écran avaient échappé à la traduction parce
// qu'ils étaient écrits sous des formes que les outils du chantier multilingue ne relevaient pas (concaténation,
// sprintf, $errors[] = '…', fn () => '…', abort(…, '…'), ->with('success', "{$x} …")). Ces formes sont interdites :
// un message affiché passe par __('… :variable', [...]). L'installateur (/_installation) reste en français à dessein.
it('n’écrit en dur aucun message affiché dans les contrôleurs et les services', function () {
    $patterns = [
        'flash'  => '/->with\(\s*\'(?:success|error|ok|status|demo_ok|warning|info)\'\s*,\s*[\'"]/',
        'errors' => '/\$errors\[\]\s*=\s*[\'"]/',
        'abort'  => '/\babort(?:_if|_unless)?\([^;]*?,\s*[45]\d\d\s*,\s*[\'"]/s',
        'done'   => '/\$this->done\([^;]*?,\s*[\'"]/',
        'fn'     => '/\bfn\s*\([^)]*\)\s*=>\s*[\'"][A-ZÉÀ][^\'"]*\s/',
        'printf' => '/\bsprintf\(\s*[\'"][A-ZÉÀ][^\'"]*\s[^\'"]*\s/',
    ];
    $found = [];
    foreach ([app_path('Http/Controllers'), app_path('Services')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $f) {
            if (! str_ends_with($f->getFilename(), '.php') || $f->getFilename() === 'InstallController.php') {
                continue;
            }
            $src = file_get_contents($f->getPathname());
            foreach ($patterns as $kind => $re) {
                if (preg_match_all($re, $src, $m, PREG_OFFSET_CAPTURE)) {
                    foreach ($m[0] as [$txt, $at]) {
                        $found[] = $kind . ' ' . basename($f->getPathname()) . ':' . (substr_count(substr($src, 0, $at), "\n") + 1);
                    }
                }
            }
        }
    }
    expect($found)->toBe([]);
});

it('passe toutes les confirmations JavaScript des vues par Js::from(__(…))', function () {
    // confirm('texte') ou confirm('{{ __(…) }}') : non traduit, ou cassé par une traduction contenant une apostrophe.
    $found = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $f) {
        if (! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        $src = file_get_contents($f->getPathname());
        if (preg_match_all('/\bconfirm\(\s*[\'"]/', $src, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [, $at]) {
                $found[] = str_replace(resource_path('views') . '/', '', $f->getPathname()) . ':' . (substr_count(substr($src, 0, $at), "\n") + 1);
            }
        }
    }
    expect($found)->toBe([]);
});

it('n’affiche dans les vues aucun texte français écrit en dur dans {{ … }}', function () {
    // Une chaîne française dans un écho Blade doit passer par __() (ou trans_choice).
    // Exception voulue : le libellé STOCKÉ proposé à la clôture (écriture comptable).
    $allowed = ['Affectation du résultat ', ' (décision de l’AG)'];
    $lit = '/\'((?:[^\'\\\\]|\\\\.)*)\'/';
    $frWord = '/[éèàêùçôîû’]|\b(le|la|les|des|du|de|une|un|et|ou|par|pour|au|aux|en|sur|dans|avec|sans|aucun|aucune|jours?|mois|montant|total|adhérents?)\b/iu';
    $found = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $f) {
        if (! str_ends_with($f->getFilename(), '.blade.php') || $f->getFilename() === 'install.blade.php') {
            continue;
        }
        $src = file_get_contents($f->getPathname());
        preg_match_all('/\{\{(?!--)(.*?)\}\}|\{!!(.*?)!!\}/s', $src, $segs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($segs as $seg) {
            [$code, $at] = ($seg[2][1] ?? -1) >= 0 ? $seg[2] : $seg[1];
            preg_match_all($lit, $code, $ls, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($ls as $l) {
                [$s, $pos] = $l[1];
                if (in_array($s, $allowed, true) || ! preg_match('/[a-zéèàêùçôîû]{2,}/iu', $s) || ! preg_match($frWord, $s)
                    || preg_match('/^[\w.\-\/:{}%]+$/u', $s)
                    || preg_match('/(class|style)=|<[a-z\/]|https?:|\bd\/m\/Y|^[a-z_]+\.[a-z_.]+$/', $s)) {
                    continue;
                }
                $pre = substr($code, 0, $pos - 1);
                if (preg_match('/(__|trans_choice|trans|@lang|Msg::of)\(\s*$/', $pre)
                    || preg_match('/[\w\]\)]\[\s*$/', $pre)
                    || preg_match('/\b(route|old|config|request|asset|url|session|is|routeIs|hasRole|hasAnyRole|can|format|translatedFormat|has|get)\(\s*$/', $pre)) {
                    continue;
                }
                $found[] = str_replace(resource_path('views') . '/', '', $f->getPathname()) . ':'
                    . (substr_count(substr($src, 0, $at + $pos), "\n") + 1) . ' ' . mb_substr($s, 0, 60);
            }
        }
    }
    expect($found)->toBe([]);
});
