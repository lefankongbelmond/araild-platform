<?php

use App\Http\Controllers\Network\LoginController;
use App\Http\Controllers\Network\MfaController;
use App\Http\Controllers\Network\MutualController;
use App\Http\Controllers\Network\DrTestController;
use App\Http\Controllers\Network\TenantHealthController;
use App\Http\Controllers\Network\ConsolidationController;
use App\Http\Controllers\Network\BillingController;
use App\Http\Controllers\Network\BillingPlanController;
use App\Http\Controllers\PublicDirectoryController;
use App\Http\Controllers\PublicComparatorController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Network\ConfigController;
use App\Http\Controllers\Network\CurrencyController;
use App\Http\Controllers\Network\LocaleController;
use App\Http\Controllers\Network\CountryController;
use App\Http\Controllers\Network\PaymentProviderController;
use App\Http\Controllers\Social;
use Illuminate\Support\Facades\Route;

/*
 | CENTRAL routes (network back-office + public). Served on the central domain.
 | Tenant routes live in routes/tenant.php (mapped by TenancyServiceProvider).
 */

// Accueil : site public sur le domaine central ; sur un sous-domaine de
// mutuelle, renvoi vers l'espace de gestion de la mutuelle.
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (! in_array($request->getHost(), config('tenancy.central_domains'), true)) {
        return redirect('/adherents');
    }
    return app(\App\Http\Controllers\HomeController::class)->index();
})->name('home');

// Choix de la langue de l'interface (M1 multilingue, 2026-11-27), avant ou après connexion.
Route::get('langue/{code}', \App\Http\Controllers\Shared\LanguageController::class)
    ->where('code', '[a-z]{2}')->name('lang.switch')->middleware('throttle:30,1');

// Page d'accueil de la plateforme : demande de démo, choix de l'espace de connexion.
Route::middleware('central.only')->group(function () {
    Route::post('demande-demo', [\App\Http\Controllers\HomeController::class, 'demo'])->name('home.demo')->middleware('throttle:social-contact');
    Route::get('se-connecter', [\App\Http\Controllers\HomeController::class, 'login'])->name('home.login');
    // Notification de CamPay (VERSION 2026.12.31) : l'état est toujours relu auprès de CamPay.
    Route::match(['get', 'post'], 'paiements/campay/notification', \App\Http\Controllers\Payments\CamPayNotificationController::class)->name('payments.campay.notify')->middleware('throttle:campay-notify');
    // Documentation de l'API des organisations (phase 7, lot I1).
    Route::get('developpeurs/api', [\App\Http\Controllers\DeveloperController::class, 'api'])->name('developers.api');
    // Programme partenaire (écosystème, lot PA1 — 2026-12-30) : présentation et candidature.
    Route::get('partenaires', [\App\Http\Controllers\PartnerProgramController::class, 'show'])->name('partners.program');
    Route::post('partenaires/candidature', [\App\Http\Controllers\PartnerProgramController::class, 'apply'])->name('partners.apply')->middleware('throttle:partner-apply');
    Route::post('se-connecter/mutuelle', [\App\Http\Controllers\HomeController::class, 'mutualLogin'])->name('home.login.mutual')->middleware('throttle:social-auth');
    // « Mes espaces » (écosystème, lot S4 — 2026-12-09) : sélecteur des espaces d'une même personne.
    Route::get('mes-espaces', [\App\Http\Controllers\Shared\SpacesController::class, 'index'])->name('spaces.index');
    Route::middleware('auth:member')->group(function () {
        Route::post('mes-espaces/relier', [\App\Http\Controllers\Shared\SpacesController::class, 'link'])->name('spaces.link')->middleware('throttle:20,1');
        Route::get('mes-espaces/relier/{token}', [\App\Http\Controllers\Shared\SpacesController::class, 'confirm'])->name('spaces.confirm')->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:20,1');
        Route::post('mes-espaces/relier/{token}', [\App\Http\Controllers\Shared\SpacesController::class, 'accept'])->name('spaces.accept')->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:20,1');
        Route::post('mes-espaces/{link}/retirer', [\App\Http\Controllers\Shared\SpacesController::class, 'unlink'])->name('spaces.unlink')->whereNumber('link');
        Route::get('mes-espaces/{link}/ouvrir', [\App\Http\Controllers\Shared\SpacesController::class, 'open'])->name('spaces.open')->whereNumber('link');
        // Lot N2 : mode d'application et type de réseau de l'appareil (envoyé une fois par session par la page).
        Route::post('compte/appareil', [\App\Http\Controllers\Social\DeviceController::class, 'beacon'])->name('social.device.beacon')->middleware('throttle:social-actions');
    });
    // Accueil du réseau social pour les visiteurs (ancienne page d'accueil).
    Route::get('communaute', [Social\PageController::class, 'landing'])->name('social.landing');

    // App Center (2026-11-13) : présentation et installation des applications.
    Route::get('applications', [\App\Http\Controllers\AppCenter\AppCenterController::class, 'index'])->name('appcenter.index');
    Route::post('applications/mutuelle', [\App\Http\Controllers\AppCenter\AppCenterController::class, 'mutual'])->name('appcenter.mutual')->middleware('throttle:social-auth');
    Route::post('applications/evenement', [\App\Http\Controllers\AppCenter\AppCenterController::class, 'event'])->name('appcenter.event')->middleware('throttle:60,1');
    Route::get('applications/{key}/android.apk', [\App\Http\Controllers\AppCenter\AppCenterController::class, 'apk'])->name('appcenter.apk')->whereIn('key', ['mutuelle', 'social'])->middleware('throttle:20,1');
    Route::get('applications/{key}/icone.png', [\App\Http\Controllers\AppCenter\AppCenterController::class, 'icon'])->name('appcenter.icon')->whereIn('key', ['mutuelle', 'social', 'provider']);

    // MX-CONNECT PRO installable (lot P6, 2026-12-15) : page d'installation et manifeste (portée /espace-prestataire).
    Route::get('espace-prestataire/installer', [\App\Http\Controllers\AppCenter\ProviderInstallController::class, 'show'])->name('pro-app.install');
    Route::get('espace-prestataire/app.webmanifest', [\App\Http\Controllers\AppCenter\ProviderInstallController::class, 'manifest'])->name('pro-app.manifest');

    // --- Espace prestataire central (Portail prestataire V2, phase 2 — 2026-11-16) ---
    // Établissements de soins : un compte par personne, rôles dans l'établissement, plusieurs
    // mutuelles. Les soins restent dans la base de chaque mutuelle (entrée par jeton).
    Route::prefix('espace-prestataire')->name('pro.')->group(function () {
        $auth = \App\Http\Controllers\Provider\AuthController::class;
        Route::middleware('guest:provider')->group(function () use ($auth) {
            Route::get('connexion', [$auth, 'showLogin'])->name('login');
            Route::post('connexion', [$auth, 'login'])->name('login.store')->middleware('throttle:space-login');
            Route::get('inscription', [$auth, 'showRegister'])->name('register');
            Route::post('inscription', [$auth, 'register'])->name('register.store')->middleware('throttle:5,10');
            Route::get('mot-de-passe-oublie', [$auth, 'forgot'])->name('forgot');
            Route::post('mot-de-passe-oublie', [$auth, 'sendReset'])->name('forgot.send')->middleware('throttle:5,10');
            Route::get('reinitialiser/{token}', [$auth, 'showReset'])->name('reset');
            Route::post('reinitialiser', [$auth, 'reset'])->name('reset.update')->middleware('throttle:5,10');
        });
        Route::middleware('auth:provider')->group(function () use ($auth) {
            Route::post('deconnexion', [$auth, 'logout'])->name('logout');
            Route::get('mot-de-passe', [$auth, 'showPassword'])->name('password');
            Route::post('mot-de-passe', [$auth, 'updatePassword'])->name('password.update')->middleware('throttle:5,1');
            Route::get('double-authentification', [$auth, 'enroll'])->name('mfa.enroll');
            Route::post('double-authentification', [$auth, 'confirm'])->name('mfa.confirm')->middleware('throttle:10,1');
            Route::get('verification', [$auth, 'challenge'])->name('mfa.challenge');
            Route::post('verification', [$auth, 'verify'])->name('mfa.verify')->middleware('throttle:10,1');
        });

        Route::middleware(['auth:provider', \App\Http\Middleware\ProviderSpaceGuard::class])->group(function () use ($auth) {
            $space = \App\Http\Controllers\Provider\SpaceController::class;
            Route::get('/', [$space, 'dashboard'])->name('dashboard');
            Route::post('etablissement-en-cours', [$space, 'switch'])->name('switch');
            Route::get('ouvrir/{target}', [$space, 'go'])->name('go')->whereIn('target', ['verify', 'claims', 'invoices']);
            Route::post('rechercher', [$space, 'lookup'])->name('lookup')->middleware('throttle:provider-lookup');
            Route::post('ouvrir/{target}/{mutual}', [$space, 'open'])->name('open')->whereIn('target', ['verify', 'claims', 'invoices', 'preauth', 'cases'])->middleware('throttle:30,1');
            Route::get('avis', [$space, 'notifications'])->name('notifications');
            Route::get('mutuelles', [$space, 'mutuals'])->name('mutuals');
            Route::get('mutuelles/{mutual}', [$space, 'mutual'])->name('mutuals.show');
            Route::post('affiliations', [$space, 'requestAffiliation'])->name('affiliations.store')->middleware('throttle:10,1');
            Route::post('affiliations/{affiliation}/retrait', [$space, 'withdraw'])->name('affiliations.withdraw')->whereNumber('affiliation');

            $est = \App\Http\Controllers\Provider\EstablishmentController::class;
            Route::get('etablissement', [$est, 'show'])->name('profile');
            Route::post('etablissement', [$est, 'update'])->name('profile.update');
            Route::post('etablissement/banque', [$est, 'bank'])->name('bank.update');
            Route::get('personnel', [$est, 'staff'])->name('staff');
            Route::post('personnel', [$est, 'storeStaff'])->name('staff.store')->middleware('throttle:20,1');
            Route::post('personnel/{membership}', [$est, 'updateStaff'])->name('staff.update')->whereNumber('membership');
            Route::post('personnel/{membership}/mot-de-passe', [$est, 'resetStaff'])->name('staff.reset')->whereNumber('membership')->middleware('throttle:10,1');
            Route::get('documents', [$est, 'documents'])->name('documents');
            Route::post('documents', [$est, 'storeDocument'])->name('documents.store')->middleware('throttle:20,1');
            Route::get('documents/{document}', [$est, 'download'])->name('documents.download')->whereNumber('document');
            Route::post('documents/{document}/supprimer', [$est, 'destroyDocument'])->name('documents.destroy')->whereNumber('document');

            Route::get('parametres', [$auth, 'settings'])->name('settings');
            Route::post('parametres', [$auth, 'updateSettings'])->name('settings.update');
            Route::post('parametres/mot-de-passe', [$auth, 'changePassword'])->name('settings.password')->middleware('throttle:5,1');
        });
    });
});

// --- Espace organisation (écosystème, phase 4, lot F1 — 2026-12-16) ---
// Fédérations et entreprises : comptes propres (garde « org »), double authentification obligatoire,
// rôles par type d'organisation (App\Support\OrganizationAccess), premier accès créé par le super-admin.
Route::middleware('central.only')->prefix('espace-organisation')->name('org.')->group(function () {
    $auth = \App\Http\Controllers\Organization\AuthController::class;
    Route::middleware('guest:org')->group(function () use ($auth) {
        Route::get('connexion', [$auth, 'showLogin'])->name('login');
        Route::post('connexion', [$auth, 'login'])->name('login.store')->middleware('throttle:space-login');
        Route::get('mot-de-passe-oublie', [$auth, 'forgot'])->name('forgot');
        Route::post('mot-de-passe-oublie', [$auth, 'sendReset'])->name('forgot.send')->middleware('throttle:5,10');
        Route::get('reinitialiser/{token}', [$auth, 'showReset'])->name('reset');
        Route::post('reinitialiser', [$auth, 'reset'])->name('reset.update')->middleware('throttle:5,10');
    });
    Route::middleware('auth:org')->group(function () use ($auth) {
        Route::post('deconnexion', [$auth, 'logout'])->name('logout');
        Route::get('mot-de-passe', [$auth, 'showPassword'])->name('password');
        Route::post('mot-de-passe', [$auth, 'updatePassword'])->name('password.update')->middleware('throttle:5,1');
        Route::get('double-authentification', [$auth, 'enroll'])->name('mfa.enroll');
        Route::post('double-authentification', [$auth, 'confirm'])->name('mfa.confirm')->middleware('throttle:10,1');
        Route::get('verification', [$auth, 'challenge'])->name('mfa.challenge');
        Route::post('verification', [$auth, 'verify'])->name('mfa.verify')->middleware('throttle:10,1');
    });
    Route::middleware(['auth:org', \App\Http\Middleware\OrganizationSpaceGuard::class])->group(function () use ($auth) {
        $space = \App\Http\Controllers\Organization\SpaceController::class;
        Route::get('/', [$space, 'dashboard'])->name('dashboard');
        Route::post('organisation-en-cours', [$space, 'switch'])->name('switch');
        Route::get('mutuelles', [$space, 'mutuals'])->name('mutuals');
        Route::get('indicateurs', [$space, 'indicators'])->name('indicators')->middleware('throttle:30,1');
        Route::get('indicateurs/export', [$space, 'exportIndicators'])->name('indicators.export')->middleware('throttle:10,1');

        // Tableau de bord RH de l'entreprise (lot E3, 2026-12-22).
        $hr = \App\Http\Controllers\Organization\HrIndicatorsController::class;
        Route::get('tableau-rh', [$hr, 'index'])->name('hr')->middleware('throttle:30,1');
        Route::get('tableau-rh/export', [$hr, 'export'])->name('hr.export')->middleware('throttle:10,1');

        // Programme partenaire (lot PA1, 2026-12-30) : code, lien, QR et suivi.
        Route::get('programme', [\App\Http\Controllers\Organization\PartnerSpaceController::class, 'program'])->name('partner');
        // Jetons d'API (phase 7, lot I1)
        Route::get('api', [\App\Http\Controllers\Organization\ApiTokenController::class, 'index'])->name('api');
        Route::post('api', [\App\Http\Controllers\Organization\ApiTokenController::class, 'store'])->name('api.store')->middleware('throttle:10,1');
        Route::post('api/{token}/revoquer', [\App\Http\Controllers\Organization\ApiTokenController::class, 'revoke'])->name('api.revoke')->whereNumber('token');
        // Contrat et prospects (lot PA2 — 2027-01-01)
        Route::get('programme/contrat', [\App\Http\Controllers\Organization\PartnerRelationsController::class, 'contract'])->name('partner.contract');
        Route::post('programme/contrat', [\App\Http\Controllers\Organization\PartnerRelationsController::class, 'accept'])->name('partner.contract.accept');
        Route::get('programme/prospects', [\App\Http\Controllers\Organization\PartnerRelationsController::class, 'prospects'])->name('partner.prospects');
        Route::post('programme/prospects', [\App\Http\Controllers\Organization\PartnerRelationsController::class, 'saveProspect'])->name('partner.prospects.store')->middleware('throttle:30,1');
        Route::post('programme/prospects/{prospect}', [\App\Http\Controllers\Organization\PartnerRelationsController::class, 'saveProspect'])->name('partner.prospects.update')->whereNumber('prospect');
        // Commissions, relevé, campagnes (lots PA3-PA4 — 2027-01-01)
        Route::get('programme/commissions', [\App\Http\Controllers\Organization\PartnerEarningsController::class, 'commissions'])->name('partner.commissions');
        Route::get('programme/releve', [\App\Http\Controllers\Organization\PartnerEarningsController::class, 'statement'])->name('partner.statement');
        Route::get('programme/releve/export', [\App\Http\Controllers\Organization\PartnerEarningsController::class, 'export'])->name('partner.statement.export')->middleware('throttle:30,1');
        Route::get('programme/campagnes', [\App\Http\Controllers\Organization\PartnerEarningsController::class, 'campaigns'])->name('partner.campaigns');
        Route::post('programme/numero-de-versement', [\App\Http\Controllers\Organization\PartnerSpaceController::class, 'phone'])->name('partner.phone')->middleware('throttle:20,1');

        // Résumé mensuel par e-mail (lot A3, 2026-12-29) : abonnement personnel, par rattachement.
        $mr = \App\Http\Controllers\Organization\MonthlyReportController::class;
        Route::post('rapport-mensuel', [$mr, 'toggle'])->name('reports.subscription');
        Route::post('rapport-mensuel/essai', [$mr, 'test'])->name('reports.subscription.test')->middleware('throttle:monthly-report-test');

        // Espace RH de l'entreprise (lot E2a, 2026-12-20) : contrats collectifs lus dans chaque mutuelle partenaire.
        $emp = \App\Http\Controllers\Organization\EmployerController::class;
        Route::get('contrats', [$emp, 'index'])->name('contracts');
        Route::get('contrats/{mutual}/{contract}', [$emp, 'show'])->name('contracts.show')->where('mutual', '[A-Za-z0-9_-]{1,64}')->whereNumber('contract');
        Route::post('contrats/{mutual}/{contract}/demandes', [$emp, 'request'])->name('contracts.request')->where('mutual', '[A-Za-z0-9_-]{1,64}')->whereNumber('contract')->middleware('throttle:30,1');
        Route::post('contrats/{mutual}/{contract}/demandes/{requestId}/retrait', [$emp, 'withdraw'])->name('contracts.withdraw')->where('mutual', '[A-Za-z0-9_-]{1,64}')->whereNumber(['contract', 'requestId']);
        Route::get('contrats/{mutual}/{contract}/appels/{call}', [$emp, 'call'])->name('contracts.call')->where('mutual', '[A-Za-z0-9_-]{1,64}')->whereNumber(['contract', 'call']);
        Route::get('contrats/{mutual}/{contract}/appels/{call}/export', [$emp, 'callExport'])->name('contracts.call.export')->where('mutual', '[A-Za-z0-9_-]{1,64}')->whereNumber(['contract', 'call']);

        // Missions de supervision (lot F3, 2026-12-18).
        $mis = \App\Http\Controllers\Organization\MissionController::class;
        Route::get('missions', [$mis, 'index'])->name('missions');
        Route::post('missions', [$mis, 'store'])->name('missions.store')->middleware('throttle:20,1');
        Route::get('missions/{mission}', [$mis, 'show'])->name('missions.show')->whereNumber('mission');
        Route::post('missions/{mission}/messages', [$mis, 'message'])->name('missions.message')->whereNumber('mission')->middleware('throttle:30,1');
        Route::post('missions/{mission}/recommandations', [$mis, 'recommend'])->name('missions.recommend')->whereNumber('mission')->middleware('throttle:30,1');
        Route::post('missions/recommandations/{recommendation}/decision', [$mis, 'review'])->name('missions.review')->whereNumber('recommendation');
        Route::post('missions/{mission}/cloture', [$mis, 'close'])->name('missions.close')->whereNumber('mission');
        Route::post('missions/{mission}/annulation', [$mis, 'cancel'])->name('missions.cancel')->whereNumber('mission');
        Route::get('missions/{mission}/pieces/{message}', [$mis, 'file'])->name('missions.file')->whereNumber(['mission', 'message']);

        $team = \App\Http\Controllers\Organization\TeamController::class;
        Route::get('equipe', [$team, 'index'])->name('team');
        Route::post('equipe', [$team, 'store'])->name('team.store')->middleware('throttle:20,1');
        Route::post('equipe/{membership}/role', [$team, 'update'])->name('team.update')->whereNumber('membership');
        Route::post('equipe/{membership}/acces', [$team, 'toggle'])->name('team.toggle')->whereNumber('membership');
        Route::post('equipe/{membership}/mot-de-passe', [$team, 'password'])->name('team.password')->whereNumber('membership')->middleware('throttle:10,1');
        Route::post('equipe/{membership}/double-authentification', [$team, 'mfa'])->name('team.mfa')->whereNumber('membership')->middleware('throttle:10,1');

        Route::get('parametres', [$auth, 'settings'])->name('settings');
        Route::post('parametres', [$auth, 'updateSettings'])->name('settings.update');
        Route::post('parametres/mot-de-passe', [$auth, 'changePassword'])->name('settings.password')->middleware('throttle:5,1');
    });
});

// Ancienne page de présentation : remplacée par la nouvelle page d'accueil.
Route::get('/presentation', fn () => redirect()->route('home', [], 301))->name('welcome');

// Repli si l'hébergeur interdit les liens symboliques (public/storage) :
// sert storage/app/public. Inactif dès que le lien existe (Apache sert le fichier).
Route::get('storage/{path}', function (string $path) {
    $base = realpath(storage_path('app/public'));
    $file = realpath($base . '/' . $path);
    abort_unless($base && $file && str_starts_with($file, $base . DIRECTORY_SEPARATOR) && is_file($file), 404);

    return response()->file($file, ['Cache-Control' => 'public, max-age=86400']);
})->where('path', '.*')->name('storage.fallback');

// --- Network authentication ---
Route::middleware('guest:network')->group(function () {
    Route::get('reseau/connexion', [LoginController::class, 'show'])->name('network.login');
    Route::post('reseau/connexion', [LoginController::class, 'store'])
        ->middleware('throttle:space-login');   // limiteur nommé : par espace, adresse e-mail et IP (lot I2)
});

Route::middleware('auth:network')->group(function () {
    Route::post('reseau/deconnexion', [LoginController::class, 'destroy'])->name('network.logout');

    // MFA enrolment + challenge (not themselves behind the 'mfa' gate).
    Route::get('reseau/mfa/activation', [MfaController::class, 'enroll'])->name('mfa.enroll');
    Route::post('reseau/mfa/activation', [MfaController::class, 'confirm'])->name('mfa.confirm');
    Route::get('reseau/mfa/verification', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('reseau/mfa/verification', [MfaController::class, 'verify'])->name('mfa.verify');

    // --- Network back-office (MFA-gated for sensitive roles) ---
    // Matrice des droits du réseau (App\Support\NetworkAccess) appliquée à chaque route (2026-12-06).
    Route::middleware(['mfa', \App\Http\Middleware\NetworkRouteAccess::class])->prefix('reseau')->name('network.')->group(function () {
        // Équipe du réseau et mot de passe personnel (écosystème, phase 2, lot S1 — 2026-12-06)
        Route::get('equipe', [\App\Http\Controllers\Network\TeamController::class, 'index'])->name('team.index');
        Route::post('equipe', [\App\Http\Controllers\Network\TeamController::class, 'store'])->name('team.store');
        Route::post('equipe/{user}/role', [\App\Http\Controllers\Network\TeamController::class, 'role'])->name('team.role')->whereNumber('user');
        Route::post('equipe/{user}/statut', [\App\Http\Controllers\Network\TeamController::class, 'toggle'])->name('team.toggle')->whereNumber('user');
        Route::post('equipe/{user}/reinitialiser', [\App\Http\Controllers\Network\TeamController::class, 'reset'])->name('team.reset')->whereNumber('user');
        Route::get('mon-mot-de-passe', [\App\Http\Controllers\Network\TeamController::class, 'password'])->name('account.password');
        Route::post('mon-mot-de-passe', [\App\Http\Controllers\Network\TeamController::class, 'updatePassword'])->name('account.password.update')->middleware('throttle:5,1');

        Route::get('mutuelles', [MutualController::class, 'index'])->name('mutuals.index');
        // Organisations du réseau et affiliations des mutuelles (écosystème, lot S2 — 2026-12-07)
        Route::get('organisations', [\App\Http\Controllers\Network\OrganizationController::class, 'index'])->name('organizations.index');
        Route::post('organisations', [\App\Http\Controllers\Network\OrganizationController::class, 'store'])->name('organizations.store');
        Route::get('organisations/{organization}', [\App\Http\Controllers\Network\OrganizationController::class, 'show'])->name('organizations.show')->whereNumber('organization');
        Route::post('organisations/{organization}', [\App\Http\Controllers\Network\OrganizationController::class, 'update'])->name('organizations.update')->whereNumber('organization');
        Route::post('organisations/{organization}/statut', [\App\Http\Controllers\Network\OrganizationController::class, 'status'])->name('organizations.status')->whereNumber('organization');
        Route::post('organisations/{organization}/affiliations', [\App\Http\Controllers\Network\OrganizationController::class, 'requestLink'])->name('organizations.links.request')->whereNumber('organization');
        Route::post('organisations/affiliations/{link}/fin', [\App\Http\Controllers\Network\OrganizationController::class, 'endLink'])->name('organizations.links.end')->whereNumber('link');
        Route::post('organisations/{organization}/acces', [\App\Http\Controllers\Network\OrganizationController::class, 'storeAccess'])->name('organizations.access.store')->whereNumber('organization')->middleware('throttle:20,1');
        Route::post('organisations/acces/{membership}/activation', [\App\Http\Controllers\Network\OrganizationController::class, 'toggleAccess'])->name('organizations.access.toggle')->whereNumber('membership');
        Route::post('organisations/acces/{membership}/reinitialiser', [\App\Http\Controllers\Network\OrganizationController::class, 'resetAccess'])->name('organizations.access.reset')->whereNumber('membership')->middleware('throttle:10,1');
        // Application Android (2026-11-09) : documents légaux, retours bêta, réglages
        Route::get('android/documents', [\App\Http\Controllers\Network\AndroidAdminController::class, 'legal'])->name('android.legal');
        Route::post('android/documents', [\App\Http\Controllers\Network\AndroidAdminController::class, 'saveLegal'])->name('android.legal.save');
        Route::post('android/documents/{document}/publier', [\App\Http\Controllers\Network\AndroidAdminController::class, 'publish'])->name('android.legal.publish')->whereNumber('document');
        Route::get('android/retours', [\App\Http\Controllers\Network\AndroidAdminController::class, 'feedback'])->name('android.feedback');
        Route::post('android/retours/{feedback}', [\App\Http\Controllers\Network\AndroidAdminController::class, 'feedbackStatus'])->name('android.feedback.status')->whereNumber('feedback');
        Route::get('android/reglages', [\App\Http\Controllers\Network\AndroidAdminController::class, 'settings'])->name('android.settings');
        Route::post('android/reglages', [\App\Http\Controllers\Network\AndroidAdminController::class, 'saveSettings'])->name('android.settings.save');
        // App Center (2026-11-13) : applications installables, APK signé, statistiques anonymes
        Route::get('app-center', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'index'])->name('appcenter.index');
        // Lot N2 : comptes et appareils (filtres, export Excel/CSV journalisé).
        Route::get('app-center/comptes', [\App\Http\Controllers\Network\AccountsDashboardController::class, 'index'])->name('appcenter.accounts');
        Route::get('app-center/comptes/export', [\App\Http\Controllers\Network\AccountsDashboardController::class, 'export'])->name('appcenter.accounts.export')->middleware('throttle:accounts-export');
        Route::get('app-center/{key}', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'edit'])->name('appcenter.edit')->whereIn('key', ['mutuelle', 'social', 'provider']);
        Route::post('app-center/{key}', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'update'])->name('appcenter.update')->whereIn('key', ['mutuelle', 'social', 'provider']);
        Route::post('app-center/{key}/icone', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'icon'])->name('appcenter.icon')->whereIn('key', ['mutuelle', 'social', 'provider']);
        Route::post('app-center/{key}/apk', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'apk'])->name('appcenter.apk')->whereIn('key', ['mutuelle', 'social']);
        Route::post('app-center/{key}/apk/retirer', [\App\Http\Controllers\Network\AppCenterAdminController::class, 'removeApk'])->name('appcenter.apk.remove')->whereIn('key', ['mutuelle', 'social']);
        Route::get('mutuelles/creer', [MutualController::class, 'create'])->name('mutuals.create');
        Route::post('mutuelles', [MutualController::class, 'store'])->name('mutuals.store');
        Route::post('mutuelles/{mutual}/agrement', [MutualController::class, 'approve'])->name('mutuals.approve');
        Route::post('mutuelles/{mutual}/suspension', [MutualController::class, 'suspend'])->name('mutuals.suspend');
        Route::post('mutuelles/{mutual}/reactivation', [MutualController::class, 'reactivate'])->name('mutuals.reactivate');
        Route::get('mutuelles/{mutual}', [MutualController::class, 'show'])->name('mutuals.show');
        Route::post('mutuelles/{mutual}/administrateur', [MutualController::class, 'admin'])->name('mutuals.admin');
        Route::post('mutuelles/{mutual}/test', [MutualController::class, 'testFlag'])->name('mutuals.test');
        Route::post('mutuelles/{mutual}/test/reinitialiser', [MutualController::class, 'testReset'])->name('mutuals.test.reset');

        // --- Phase 2 / Module 14: disaster-recovery drill log ---
        Route::get('pra', [DrTestController::class, 'index'])->name('dr.index');
        Route::post('pra', [DrTestController::class, 'store'])->name('dr.store');
        Route::get('pra/{drTest}', [DrTestController::class, 'show'])->name('dr.show');

        // --- Phase 3 / Module 15: operator tenant-health dashboard ---
        Route::get('sante-tenants', [TenantHealthController::class, 'index'])->name('health.index');

        // --- Phase 4 / Module 18: cross-mutual consolidation ---
        Route::get('consolidation', [ConsolidationController::class, 'index'])->name('consolidation.index');
        // Statistiques du réseau (écosystème, lot A2 — 2026-12-28)
        Route::get('statistiques', [\App\Http\Controllers\Network\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('statistiques/export.xlsx', [\App\Http\Controllers\Network\AnalyticsController::class, 'export'])->name('analytics.export');

        // --- Phase 4 / Module 20: SaaS billing ---
        Route::get('facturation', [BillingController::class, 'index'])->name('billing.index');
        Route::post('facturation/abonner', [BillingController::class, 'subscribe'])->name('billing.subscribe');
        Route::post('facturation/abonnements/{subscription}/facture', [BillingController::class, 'invoice'])->name('billing.invoice');
        Route::post('facturation/factures/{invoice}/payee', [BillingController::class, 'markPaid'])->name('billing.paid');
        Route::get('facturation/plans', [BillingPlanController::class, 'index'])->name('billing.plans');
        Route::post('facturation/plans', [BillingPlanController::class, 'store'])->name('billing.plans.store');
        Route::post('facturation/plans/{plan}/bascule', [BillingPlanController::class, 'toggle'])->name('billing.plans.toggle');
        // Produits, modules et statut des abonnements (écosystème, lot S3 — 2026-12-08)
        Route::post('facturation/plans/{plan}', [BillingPlanController::class, 'update'])->name('billing.plans.update');
        Route::post('facturation/abonnements/{subscription}/statut', [BillingController::class, 'status'])->name('billing.status');
        Route::post('facturation/abonnements/{subscription}/offre', [BillingController::class, 'changePlan'])->name('billing.plan');

        // --- Réseau social : modération des signalements ---
        Route::get('moderation', [\App\Http\Controllers\Network\ModerationController::class, 'index'])->name('moderation.index');
        Route::get('moderation/masquees', [\App\Http\Controllers\Network\ModerationController::class, 'hiddenPosts'])->name('moderation.hidden');
        Route::post('moderation/{report}/masquer', [\App\Http\Controllers\Network\ModerationController::class, 'hide'])->name('moderation.hide');
        Route::post('moderation/{report}/classer', [\App\Http\Controllers\Network\ModerationController::class, 'dismiss'])->name('moderation.dismiss');
        Route::get('demandes-demo', [\App\Http\Controllers\Network\DemoRequestController::class, 'index'])->name('demos.index');
        // Passerelle CamPay (VERSION 2026.12.31)
        Route::get('paiements/campay', [\App\Http\Controllers\Network\CamPayController::class, 'index'])->name('payments.campay');
        Route::post('paiements/campay', [\App\Http\Controllers\Network\CamPayController::class, 'update'])->name('payments.campay.update');
        Route::post('paiements/campay/essai', [\App\Http\Controllers\Network\CamPayController::class, 'test'])->name('payments.campay.test')->middleware('throttle:campay-admin');
        Route::post('paiements/campay/relire', [\App\Http\Controllers\Network\CamPayController::class, 'sync'])->name('payments.campay.sync')->middleware('throttle:campay-admin');
        Route::post('organisations/jetons/{token}/revoquer', [\App\Http\Controllers\Network\OrganizationController::class, 'revokeApiToken'])->name('organizations.api.revoke')->whereNumber('token');
        // Contrat type et fiche partenaire (lot PA2 — 2027-01-01)
        Route::get('partenaires/contrat', [\App\Http\Controllers\Network\PartnerContractController::class, 'index'])->name('partners.contract');
        Route::post('partenaires/contrat', [\App\Http\Controllers\Network\PartnerContractController::class, 'save'])->name('partners.contract.save');
        Route::post('partenaires/contrat/{version}/publier', [\App\Http\Controllers\Network\PartnerContractController::class, 'publish'])->name('partners.contract.publish')->whereNumber('version');
        Route::get('partenaires/{organization}', [\App\Http\Controllers\Network\PartnerAccountController::class, 'show'])->name('partners.show')->whereNumber('organization');
        Route::post('partenaires/{organization}/clients', [\App\Http\Controllers\Network\PartnerAccountController::class, 'attach'])->name('partners.clients.store')->whereNumber('organization');
        Route::post('partenaires/clients/{link}/fin', [\App\Http\Controllers\Network\PartnerAccountController::class, 'end'])->name('partners.clients.end')->whereNumber('link');
        // Commissions et campagnes (lots PA3-PA4 — 2027-01-01)
        Route::get('partenaires/commissions', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'index'])->name('partners.commissions');
        Route::post('partenaires/commissions/grille', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'saveRule'])->name('partners.commissions.rules.store');
        Route::post('partenaires/commissions/grille/{rule}/fin', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'endRule'])->name('partners.commissions.rules.end')->whereNumber('rule');
        Route::post('partenaires/commissions/calculer', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'compute'])->name('partners.commissions.compute')->middleware('throttle:campay-admin');
        Route::post('partenaires/commissions/valider', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'validateMany'])->name('partners.commissions.validate');
        Route::post('partenaires/commissions/{commission}/annuler', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'cancel'])->name('partners.commissions.cancel')->whereNumber('commission');
        Route::post('partenaires/{organization}/commissions/paiement', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'pay'])->name('partners.commissions.pay')->whereNumber('organization');
        Route::get('partenaires/{organization}/releve', [\App\Http\Controllers\Network\PartnerCommissionController::class, 'statement'])->name('partners.statement')->whereNumber('organization');
        Route::get('partenaires/campagnes', [\App\Http\Controllers\Network\PartnerCampaignController::class, 'index'])->name('partners.campaigns');
        Route::post('partenaires/campagnes', [\App\Http\Controllers\Network\PartnerCampaignController::class, 'store'])->name('partners.campaigns.store');
        Route::post('partenaires/campagnes/{campaign}/cloturer', [\App\Http\Controllers\Network\PartnerCampaignController::class, 'close'])->name('partners.campaigns.close')->whereNumber('campaign');
        Route::post('partenaires/campagnes/{campaign}/annuler', [\App\Http\Controllers\Network\PartnerCampaignController::class, 'cancel'])->name('partners.campaigns.cancel')->whereNumber('campaign');
        Route::post('partenaires/{organization}/versements', [\App\Http\Controllers\Network\PartnerPayoutController::class, 'store'])->name('partners.payouts.store')->whereNumber('organization');
        Route::post('partenaires/versements/{payout}', [\App\Http\Controllers\Network\PartnerPayoutController::class, 'decide'])->name('partners.payouts.decide')->whereNumber('payout');
        // Programme partenaire (lot PA1 — 2026-12-30)
        Route::get('partenaires', [\App\Http\Controllers\Network\PartnerController::class, 'index'])->name('partners.index');
        Route::post('partenaires/candidatures/{application}/accepter', [\App\Http\Controllers\Network\PartnerController::class, 'approve'])->name('partners.approve')->whereNumber('application');
        Route::post('partenaires/candidatures/{application}/refuser', [\App\Http\Controllers\Network\PartnerController::class, 'reject'])->name('partners.reject')->whereNumber('application');
        Route::post('partenaires/{organization}/activer', [\App\Http\Controllers\Network\PartnerController::class, 'enable'])->name('partners.enable')->whereNumber('organization');
        Route::post('partenaires/{organization}/statut', [\App\Http\Controllers\Network\PartnerController::class, 'status'])->name('partners.status')->whereNumber('organization');
        Route::post('demandes-demo/{demo}/statut', [\App\Http\Controllers\Network\DemoRequestController::class, 'status'])->name('demos.status');
        Route::get('moderation/comptes', [\App\Http\Controllers\Network\ModerationController::class, 'accounts'])->name('moderation.accounts');
        Route::post('moderation/comptes/{account}/reactiver', [\App\Http\Controllers\Network\ModerationController::class, 'restoreAccount'])->name('moderation.accounts.restore')->whereNumber('account');
        Route::get('reseau-social/sponsorisations', [\App\Http\Controllers\Network\SocialAdminController::class, 'sponsorships'])->name('social.sponsorships');
        Route::post('reseau-social/sponsorisations/{sponsorship}', [\App\Http\Controllers\Network\SocialAdminController::class, 'decide'])->name('social.sponsorships.decide');
        Route::get('reseau-social/reglages', [\App\Http\Controllers\Network\SocialAdminController::class, 'settings'])->name('social.settings');
        Route::post('reseau-social/reglages', [\App\Http\Controllers\Network\SocialAdminController::class, 'saveSettings'])->name('social.settings.save');
        Route::get('moderation/pages', [\App\Http\Controllers\Network\ModerationController::class, 'pages'])->name('moderation.pages');
        Route::get('reseau-social/projets', [\App\Http\Controllers\Network\ProjectAdminController::class, 'index'])->name('social.projects');
        Route::post('reseau-social/resultats/{indicator}', [\App\Http\Controllers\Network\ProjectAdminController::class, 'verify'])->name('social.indicators.verify')->whereNumber('indicator');
        Route::post('reseau-social/projets/{project}/bascule', [\App\Http\Controllers\Network\ProjectAdminController::class, 'toggleProject'])->name('social.projects.toggle')->whereNumber('project');
        Route::post('reseau-social/opportunites/{opportunity}/bascule', [\App\Http\Controllers\Network\ProjectAdminController::class, 'toggleOpportunity'])->name('social.opportunities.toggle')->whereNumber('opportunity');
        Route::post('moderation/pages/{mutual}/bascule', [\App\Http\Controllers\Network\ModerationController::class, 'togglePage'])->name('moderation.pages.toggle');
        Route::post('moderation/publications/{post}/reafficher', [\App\Http\Controllers\Network\ModerationController::class, 'restore'])->name('moderation.restore');
        // Anti-spam et journal de modération (écosystème, lot C3b — 2026-12-26)
        Route::get('moderation/retenues', [\App\Http\Controllers\Network\ModerationController::class, 'held'])->name('moderation.held');
        Route::post('moderation/retenues/{post}', [\App\Http\Controllers\Network\ModerationController::class, 'decideHeld'])->name('moderation.held.decide')->whereNumber('post');
        Route::get('moderation/journal', [\App\Http\Controllers\Network\ModerationController::class, 'log'])->name('moderation.log');

        // --- Module 3: network configuration (data-driven, not hard-coded) ---
        Route::get('configuration', [ConfigController::class, 'index'])->name('config.index');

        Route::get('configuration/devises', [CurrencyController::class, 'index'])->name('config.currencies');
        Route::post('configuration/devises', [CurrencyController::class, 'store'])->name('config.currencies.store');
        Route::put('configuration/devises/{currency}', [CurrencyController::class, 'update'])->name('config.currencies.update');
        Route::post('configuration/devises/{currency}/statut', [CurrencyController::class, 'toggle'])->name('config.currencies.toggle');

        Route::get('configuration/langues', [LocaleController::class, 'index'])->name('config.locales');
        Route::post('configuration/langues', [LocaleController::class, 'store'])->name('config.locales.store');
        Route::put('configuration/langues/{locale}', [LocaleController::class, 'update'])->name('config.locales.update');
        Route::post('configuration/langues/{locale}/statut', [LocaleController::class, 'toggle'])->name('config.locales.toggle');

        Route::get('configuration/pays', [CountryController::class, 'index'])->name('config.countries');
        Route::post('configuration/pays', [CountryController::class, 'store'])->name('config.countries.store');
        Route::put('configuration/pays/{country}', [CountryController::class, 'update'])->name('config.countries.update');
        Route::post('configuration/pays/catalogue', [CountryController::class, 'catalog'])->name('config.countries.catalog');
        Route::post('configuration/pays/{country}/statut', [CountryController::class, 'toggle'])->name('config.countries.toggle');

        Route::get('configuration/prestataires-paiement', [PaymentProviderController::class, 'index'])->name('config.providers');
        Route::post('configuration/prestataires-paiement', [PaymentProviderController::class, 'store'])->name('config.providers.store');
        Route::put('configuration/prestataires-paiement/{provider}', [PaymentProviderController::class, 'update'])->name('config.providers.update');
        Route::post('configuration/prestataires-paiement/{provider}/statut', [PaymentProviderController::class, 'toggle'])->name('config.providers.toggle');
    });
});

// Annuaire public : remplacé par l'annuaire social des mutuelles (/mutuelles).
// Les anciens liens restent valides (redirection permanente, filtres conservés).
Route::get('/annuaire', fn (\Illuminate\Http\Request $r) => redirect()->route('social.mutuals', $r->query(), 301))->name('directory');

// Health probe (public, central) — load balancers / uptime monitors.
Route::get('/health', [HealthController::class, 'show'])->name('health');

// Public offer comparator (unauthenticated).
Route::get('/comparateur', [PublicComparatorController::class, 'index'])->name('comparator');

/*
 | RÉSEAU SOCIAL (domaine central). Données dans la base centrale, communes à
 | toutes les mutuelles. Garde « member » = comptes grand public (public_accounts).
 */
Route::middleware(['central.only', \App\Http\Middleware\SocialActiveMember::class, \App\Http\Middleware\SocialLoadGuard::class])->name('social.')->group(function () {
    // Comptes
    Route::middleware('guest:member')->group(function () {
        Route::get('compte/inscription', [Social\AuthController::class, 'showRegister'])->name('register');
        Route::post('compte/inscription', [Social\AuthController::class, 'register'])->name('register.store')->middleware('throttle:social-register');
        Route::get('compte/connexion', [Social\AuthController::class, 'showLogin'])->name('login');
        Route::post('compte/connexion', [Social\AuthController::class, 'login'])->name('login.store')->middleware('throttle:social-auth');
        Route::get('compte/mot-de-passe-oublie', [Social\PasswordResetController::class, 'request'])->name('password.request');
        Route::post('compte/mot-de-passe-oublie', [Social\PasswordResetController::class, 'email'])->name('password.email')->middleware('throttle:social-register');
        Route::get('compte/reinitialiser/{token}', [Social\PasswordResetController::class, 'edit'])->name('password.reset');
        Route::post('compte/reinitialiser', [Social\PasswordResetController::class, 'update'])->name('password.update')->middleware('throttle:social-auth');
    });
    Route::post('compte/deconnexion', [Social\AuthController::class, 'logout'])->name('logout');

    // Application Android (TWA, 2026-11-09) : démarrage, onboarding, connexion, liaison du domaine
    Route::get('.well-known/assetlinks.json', [Social\AppController::class, 'assetLinks'])->name('app.assetlinks');
    Route::get('app', [Social\AppController::class, 'start'])->name('app.start');
    Route::get('app/statut', [Social\AppController::class, 'status'])->name('app.status');
    Route::get('app/bienvenue', [Social\AppController::class, 'onboarding'])->name('app.onboarding');
    Route::get('app/bienvenue/terminer', [Social\AppController::class, 'onboardingDone'])->name('app.onboarding.done');
    Route::get('app/connexion', [Social\AppController::class, 'auth'])->name('app.auth');
    // Documents légaux versionnés (consultation publique) et page publique de suppression de compte
    Route::get('legal/{type}/{version?}', [Social\LegalController::class, 'show'])->name('legal.show')
        ->where(['type' => '[a-z_]+', 'version' => '[0-9A-Za-z.\-]+']);
    Route::get('compte/suppression', [Social\PageController::class, 'deletion'])->name('account.deletion');
    Route::get('aide', [Social\PageController::class, 'help'])->name('help');
    Route::post('aide/retour', [Social\PageController::class, 'feedback'])->name('feedback.store')->middleware('throttle:social-contact');

    // Consultation publique
    Route::get('fil', [Social\FeedController::class, 'home'])->name('home');
    Route::get('publications', [Social\FeedController::class, 'all'])->name('all');
    Route::get('explorer', [Social\FeedController::class, 'explore'])->name('explore');
    Route::get('recherche', [Social\FeedController::class, 'search'])->name('search');
    Route::get('evenements', [Social\FeedController::class, 'events'])->name('events');
    Route::get('evenements/{post}/agenda.ics', [Social\EventController::class, 'ics'])->name('events.ics')->whereNumber('post')->middleware('throttle:social-actions');
    Route::get('reels', [Social\FeedController::class, 'reels'])->name('reels');
    Route::get('sponsorise/{id}', [Social\AdvertiserController::class, 'click'])->name('sponsor.click')->whereNumber('id')->middleware('throttle:social-actions');
    Route::get('mutuelles', [Social\MutualController::class, 'index'])->name('mutuals');
    Route::get('etablissements', [Social\ProviderDirectoryController::class, 'index'])->name('providers')->middleware('throttle:social-search');   // lot C3a
    Route::get('etablissements/{provider}', [Social\ProviderDirectoryController::class, 'show'])->name('provider')->whereNumber('provider');
    Route::get('mutuelles/{slug}', [Social\MutualController::class, 'show'])->name('mutual');
    Route::post('mutuelles/{slug}/contact', [Social\MutualController::class, 'contact'])->name('contact')->middleware('throttle:social-contact');
    Route::get('publications/{post}', [Social\PostController::class, 'show'])->name('post')->whereNumber('post');
    Route::get('u/{account}', [Social\AccountController::class, 'show'])->name('user')->whereNumber('account');
    Route::get('groupes', [Social\GroupController::class, 'index'])->name('groups');
    Route::get('groupes/{group}', [Social\GroupController::class, 'show'])->name('group');
    // Projets (résultats) et emplois / opportunités publiés par les pages
    Route::get('decouvrir', [Social\DiscoverController::class, 'index'])->name('discover');
    Route::get('documents/{document}', [Social\DocumentController::class, 'download'])->name('document')->whereNumber('document')->middleware('throttle:social-actions');
    Route::get('projets', [Social\ProjectController::class, 'index'])->name('projects');
    Route::get('projets/{project}', [Social\ProjectController::class, 'show'])->name('project');
    Route::get('opportunites', [Social\OpportunityController::class, 'index'])->name('opportunities');
    Route::get('opportunites/{opportunity}', [Social\OpportunityController::class, 'show'])->name('opportunity');
    Route::get('a-propos', [Social\PageController::class, 'about'])->name('about');
    Route::get('confidentialite', [Social\PageController::class, 'privacy'])->name('privacy');

    // Actions réservées aux comptes connectés
    Route::middleware(['auth:member', \App\Http\Middleware\EnsureLegalAccepted::class])->group(function () {
        // Documents à valider (maquette 5), historique, « compte prêt » (maquette 6)
        Route::get('compte/conditions', [Social\LegalController::class, 'pending'])->name('legal.pending');
        Route::post('compte/conditions', [Social\LegalController::class, 'accept'])->name('legal.accept');
        Route::get('compte/mes-acceptations', [Social\LegalController::class, 'history'])->name('legal.history');
        Route::get('app/pret', [Social\AppController::class, 'ready'])->name('app.ready');
        Route::get('compte/menu', [Social\AppController::class, 'menu'])->name('app.menu');
        Route::get('compte/inviter', [Social\PageController::class, 'invite'])->name('invite');

        Route::get('fil/abonnements', [Social\FeedController::class, 'following'])->name('following');
        Route::get('enregistrements', [Social\FeedController::class, 'saved'])->name('saved');
        Route::get('connexions', [Social\AccountController::class, 'connections'])->name('connections');
        Route::get('compte/parametres', [Social\AccountController::class, 'settings'])->name('settings');
        Route::post('compte/parametres', [Social\AccountController::class, 'update'])->name('settings.update');
        Route::post('compte/mot-de-passe', [Social\AccountController::class, 'password'])->name('password')->middleware('throttle:social-auth');

        // Livraison 2 : adhésion en ligne, messagerie, notifications
        Route::get('mutuelles/{slug}/adhesion', [Social\AdhesionController::class, 'create'])->name('adhesion.create');
        Route::post('mutuelles/{slug}/adhesion', [Social\AdhesionController::class, 'store'])->name('adhesion.store')->middleware('throttle:social-publish');
        // Portail adhérent (mission « Mutuelle paramétrable », L4, 2026-11-20) : mon adhésion dans chaque mutuelle reliée.
        Route::prefix('compte/mon-adhesion')->name('member.')->controller(Social\MemberPortalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('activer', 'activate')->name('activate')->middleware('throttle:member-activation');
            Route::prefix('{mutual}')->where(['mutual' => '[a-z0-9-]+'])->group(function () {
                Route::get('/', 'dashboard')->name('dashboard');
                Route::get('profil', 'profile')->name('profile');
                Route::post('coordonnees', 'contact')->name('contact')->middleware('throttle:social-publish');
                Route::get('attestation', 'attestation')->name('attestation');
                Route::get('carte', 'card')->name('card');
                Route::get('beneficiaires', 'dependents')->name('dependents');
                Route::post('beneficiaires', 'dependentRequest')->name('dependents.request')->middleware('throttle:social-publish');
                Route::get('garanties', 'guarantees')->name('guarantees');
                Route::get('prestataires', 'providers')->name('providers');
                Route::get('prestations', 'prestations')->name('prestations');
                Route::get('prestations/{prestation}', 'prestation')->name('prestation')->whereNumber('prestation');
                Route::get('cotisations', 'contributions')->name('contributions');
                Route::get('recus/{payment}', 'receipt')->name('receipt')->whereNumber('payment');
                Route::get('reclamations', 'complaints')->name('complaints');
                Route::post('reclamations', 'complaintStore')->name('complaints.store')->middleware('throttle:social-publish');
                Route::get('reclamations/{complaint}', 'complaint')->name('complaint')->whereNumber('complaint');
                Route::post('reclamations/{complaint}/message', 'complaintReply')->name('complaint.reply')->whereNumber('complaint')->middleware('throttle:social-comment');
            });
        });
        Route::get('compte/adhesions', [Social\AdhesionController::class, 'index'])->name('adhesions');
        Route::get('compte/adhesions/{adhesion}', [Social\AdhesionController::class, 'show'])->name('adhesion');
        Route::post('compte/adhesions/{adhesion}/retirer', [Social\AdhesionController::class, 'withdraw'])->name('adhesion.withdraw');
        Route::post('compte/adhesions/{adhesion}/completer', [Social\AdhesionController::class, 'complete'])->name('adhesion.complete')->middleware('throttle:social-publish');
        Route::post('compte/adhesions/{adhesion}/message', [Social\AdhesionController::class, 'message'])->name('adhesion.message')->middleware('throttle:social-comment');
        Route::get('compte/adhesions/{adhesion}/pieces/{document}', [Social\AdhesionController::class, 'document'])->name('adhesion.document')->whereNumber('document');

        Route::get('messages', [Social\MessageController::class, 'index'])->name('messages');
        Route::get('messages/{conversation}', [Social\MessageController::class, 'show'])->name('messages.show')->whereNumber('conversation');
        Route::post('messages/{conversation}', [Social\MessageController::class, 'reply'])->name('messages.reply')->whereNumber('conversation')->middleware('throttle:social-comment');
        Route::post('mutuelles/{slug}/message', [Social\MessageController::class, 'start'])->name('messages.start')->middleware('throttle:social-publish');

        Route::post('groupes/{group}/rejoindre', [Social\GroupController::class, 'join'])->name('group.join')->middleware('throttle:social-actions');
        Route::post('groupes/{group}/quitter', [Social\GroupController::class, 'leave'])->name('group.leave');
        Route::post('groupes/{group}/publications', [Social\GroupController::class, 'post'])->name('group.post')->middleware('throttle:social-publish');
        Route::post('compte/supprimer', [Social\AccountController::class, 'destroy'])->name('account.destroy')->middleware('throttle:social-auth');

        Route::get('notifications', [Social\NotificationController::class, 'index'])->name('notifications');
        Route::get('notifications/{notification}', [Social\NotificationController::class, 'open'])->name('notifications.open')->whereNumber('notification');
        Route::post('notifications/tout-lire', [Social\NotificationController::class, 'readAll'])->name('notifications.read');
        // Lot N1 (2027.01.03) : notifications « push » sur les appareils (écran + pastille de l'icône).
        Route::post('compte/notifications/appareils', [Social\PushController::class, 'subscribe'])->name('push.subscribe')->middleware('throttle:social-publish');
        Route::post('compte/notifications/appareils/retirer', [Social\PushController::class, 'unsubscribe'])->name('push.unsubscribe')->middleware('throttle:social-publish');
        Route::post('compte/notifications/essai', [Social\PushController::class, 'test'])->name('push.test')->middleware('throttle:push-test');
        Route::post('compte/notifications/appareils/{device}/apercu', [Social\PushController::class, 'preview'])->name('push.preview')->whereNumber('device');
        Route::post('compte/notifications/appareils/{device}/supprimer', [Social\PushController::class, 'remove'])->name('push.remove')->whereNumber('device');

        // Pages créées par les membres
        Route::get('pages', [Social\OrgPageController::class, 'mine'])->name('pages.mine');
        Route::get('pages/creer', [Social\OrgPageController::class, 'create'])->name('pages.create');
        Route::post('pages', [Social\OrgPageController::class, 'store'])->name('pages.store')->middleware('throttle:social-publish');
        Route::get('pages/{slug}/modifier', [Social\OrgPageController::class, 'edit'])->name('pages.edit');
        Route::post('pages/{slug}/modifier', [Social\OrgPageController::class, 'update'])->name('pages.update');
        Route::post('pages/{slug}/supprimer', [Social\OrgPageController::class, 'destroy'])->name('pages.destroy');
        Route::post('pages/{slug}/gestionnaires', [Social\OrgPageController::class, 'addManager'])->name('pages.managers.add')->middleware('throttle:social-publish');
        Route::delete('pages/{slug}/gestionnaires/{admin}', [Social\OrgPageController::class, 'removeManager'])->name('pages.managers.remove')->whereNumber('admin');
        // « Je m'engage », « Soutenir ou devenir partenaire », candidatures (côté membre)
        Route::get('demandes/nouvelle', [Social\RequestController::class, 'create'])->name('request.create');
        Route::post('demandes', [Social\RequestController::class, 'store'])->name('request.store')->middleware('throttle:social-publish');
        Route::get('compte/demandes', [Social\RequestController::class, 'index'])->name('requests');
        Route::get('compte/demandes/{reference}', [Social\RequestController::class, 'show'])->name('request');
        Route::post('compte/demandes/{reference}/retirer', [Social\RequestController::class, 'withdraw'])->name('request.withdraw');
        Route::get('compte/demandes/{reference}/cv', [Social\RequestController::class, 'cv'])->name('request.cv');
        // Gestion d'une page : projets, opportunités, demandes reçues
        Route::prefix('pages/{slug}')->name('manage.')->controller(Social\PageManageController::class)->whereNumber(['project', 'indicator', 'update', 'opportunity'])->group(function () {
            Route::get('projets', 'projects')->name('projects');
            Route::get('projets/creer', 'createProject')->name('project.create');
            Route::post('projets', 'storeProject')->name('project.store')->middleware('throttle:social-publish');
            Route::get('projets/{project}/modifier', 'editProject')->name('project.edit');
            Route::post('projets/{project}/modifier', 'updateProject')->name('project.update');
            Route::post('projets/{project}/supprimer', 'destroyProject')->name('project.destroy');
            Route::post('projets/{project}/resultats', 'storeIndicator')->name('indicator.store');
            Route::post('projets/{project}/resultats/{indicator}', 'updateIndicator')->name('indicator.update');
            Route::post('projets/{project}/resultats/{indicator}/supprimer', 'destroyIndicator')->name('indicator.destroy');
            Route::post('projets/{project}/actualites', 'storeUpdate')->name('update.store')->middleware('throttle:social-publish');
            Route::post('projets/{project}/actualites/{update}/supprimer', 'destroyUpdate')->name('update.destroy');
            Route::post('projets/{project}/documents', 'storeDocuments')->name('document.store')->middleware('throttle:social-upload');
            Route::post('projets/{project}/documents/{document}/supprimer', 'destroyDocument')->name('document.destroy')->whereNumber('document');
            Route::get('opportunites', 'opportunities')->name('opportunities');
            Route::get('opportunites/creer', 'createOpportunity')->name('opportunity.create');
            Route::post('opportunites', 'storeOpportunity')->name('opportunity.store')->middleware('throttle:social-publish');
            Route::get('opportunites/{opportunity}/modifier', 'editOpportunity')->name('opportunity.edit');
            Route::post('opportunites/{opportunity}/modifier', 'updateOpportunity')->name('opportunity.update');
            Route::post('opportunites/{opportunity}/statut', 'availability')->name('opportunity.availability');
            Route::post('opportunites/{opportunity}/supprimer', 'destroyOpportunity')->name('opportunity.destroy');
            Route::get('demandes', 'requests')->name('requests');
            Route::get('demandes/{reference}', 'showRequest')->name('request');
            Route::post('demandes/{reference}/decision', 'decide')->name('request.decide');
            Route::get('demandes/{reference}/cv', 'requestCv')->name('request.cv');
        });
        // Lot N4 (2027.01.07) : planning éditorial d'une page créée par un membre (+ jetons Claude / ChatGPT).
        Route::prefix('pages/{slug}/planning')->name('manage.planning')->controller(Social\PageEditorialController::class)->whereNumber(['item', 'token'])->group(function () {
            Route::get('', 'index');
            Route::post('', 'store')->name('.store')->middleware('throttle:social-publish');
            Route::post('{item}/modifier', 'update')->name('.update');
            Route::post('{item}/valider', 'approve')->name('.approve');
            Route::post('{item}/refuser', 'reject')->name('.reject');
            Route::post('{item}/annuler', 'cancel')->name('.cancel');
            Route::post('jetons', 'tokenStore')->name('.tokens.store')->middleware('throttle:social-publish');
            Route::post('jetons/{token}/revoquer', 'tokenRevoke')->name('.tokens.revoke');
        });
        // Compte annonceur et publications sponsorisées
        Route::get('annonceur', [Social\AdvertiserController::class, 'index'])->name('ads');
        Route::post('annonceur', [Social\AdvertiserController::class, 'save'])->name('ads.save')->middleware('throttle:social-publish');
        Route::get('publications/{post}/sponsoriser', [Social\AdvertiserController::class, 'create'])->name('sponsor.create')->whereNumber('post');
        Route::post('publications/{post}/sponsoriser', [Social\AdvertiserController::class, 'store'])->name('sponsor.store')->whereNumber('post')->middleware('throttle:social-publish');
        Route::post('annonceur/campagnes/{id}/paiement', [Social\AdvertiserController::class, 'payment'])->name('sponsor.payment')->whereNumber('id')->middleware('throttle:social-publish');
        Route::post('annonceur/campagnes/{id}/action', [Social\AdvertiserController::class, 'action'])->name('sponsor.action')->whereNumber('id');
        Route::post('annonceur/campagnes/{id}/campay', [Social\AdvertiserController::class, 'campay'])->name('sponsor.campay')->whereNumber('id')->middleware('throttle:campay-pay');
        Route::get('annonceur/paiements/{transaction}', [Social\AdvertiserController::class, 'campayStatus'])->name('sponsor.campay.status')->whereNumber('transaction')->middleware('throttle:campay-status');
        // Mentions (@) et envoi de vidéos par morceaux
        Route::get('mentions', [Social\PostController::class, 'mentionSearch'])->name('mentions')->middleware('throttle:social-search');
        Route::post('videos/envoi', [Social\PostController::class, 'videoStart'])->name('video.start')->middleware('throttle:social-upload');
        Route::post('videos/envoi/{upload}', [Social\PostController::class, 'videoChunk'])->name('video.chunk')->whereUuid('upload')->middleware('throttle:social-upload');

        Route::post('u/{account}/suivre', [Social\AccountController::class, 'follow'])->name('user.follow')->whereNumber('account')->middleware('throttle:social-actions');
        Route::post('u/{account}/signaler', [Social\AccountController::class, 'report'])->name('user.report')->whereNumber('account')->middleware('throttle:social-report');
        Route::post('mutuelles/{slug}/signaler', [Social\MutualController::class, 'report'])->name('mutual.report')->middleware('throttle:social-report');
        Route::post('mutuelles/{slug}/suivre', [Social\MutualController::class, 'follow'])->name('follow')->middleware('throttle:social-actions');
        Route::post('mutuelles/{slug}/masquer', [Social\MutualController::class, 'mute'])->name('mute');
        Route::get('compte/evenements', [Social\EventController::class, 'mine'])->name('events.mine');

        Route::middleware('throttle:social-actions')->whereNumber(['post', 'comment'])->group(function () {
            Route::post('publications', [Social\PostController::class, 'store'])->name('post.store')->middleware('throttle:social-publish');
            Route::delete('publications/{post}', [Social\PostController::class, 'destroy'])->name('post.destroy');
            Route::post('publications/{post}/reaction', [Social\PostController::class, 'react'])->name('post.react');
            Route::post('publications/{post}/sondage', [Social\PollController::class, 'vote'])->name('poll.vote');
            Route::post('evenements/{post}/inscription', [Social\EventController::class, 'register'])->name('events.register');   // lot C1
            Route::post('evenements/{post}/desinscription', [Social\EventController::class, 'cancel'])->name('events.cancel');
            Route::post('publications/{post}/enregistrer', [Social\PostController::class, 'save'])->name('post.save');
            Route::post('publications/{post}/partager', [Social\PostController::class, 'share'])->name('post.share')->middleware('throttle:social-publish');
            Route::post('publications/{post}/signaler', [Social\PostController::class, 'report'])->name('post.report')->middleware('throttle:social-report');
            Route::post('publications/{post}/commentaires', [Social\PostController::class, 'comment'])->name('comment.store')->middleware('throttle:social-comment');
            Route::delete('commentaires/{comment}', [Social\PostController::class, 'destroyComment'])->name('comment.destroy');
            Route::post('commentaires/{comment}/signaler', [Social\PostController::class, 'reportComment'])->name('comment.report')->middleware('throttle:social-report');
        });
    });
});
