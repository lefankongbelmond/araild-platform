<?php

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use App\Http\Controllers\Tenant\AntennaController;
use App\Http\Controllers\Tenant\ActTypeController;
use App\Http\Controllers\Tenant\MedicineController;
use App\Http\Controllers\Tenant\GuaranteeController;
use App\Http\Controllers\Tenant\MemberController;
use App\Http\Controllers\Tenant\SubscriptionController;
use App\Http\Controllers\Tenant\ContributionController;
use App\Http\Controllers\Tenant\PaymentInitiationController;
use App\Http\Controllers\Tenant\CareClaimController;
use App\Http\Controllers\Tenant\PrestationController;
use App\Http\Controllers\Tenant\ClaimSettlementController;
use App\Http\Controllers\Tenant\AlertController;
use App\Http\Controllers\Tenant\TreasuryController;
use App\Http\Controllers\Tenant\AccountingController;
use App\Http\Controllers\Tenant\AuditController;
use App\Http\Controllers\Tenant\MemberImportController;
use App\Http\Controllers\Tenant\SolvencyController;
use App\Http\Controllers\Tenant\DataQualityController;
use App\Http\Controllers\Tenant\RiskController;
use App\Http\Controllers\Tenant\IncidentController;
use App\Http\Controllers\Tenant\ComplaintController;
use App\Http\Controllers\MemberApi\MemberAuthController;
use App\Http\Controllers\MemberApi\MemberApiController;
use App\Http\Controllers\MemberApi\PwaController;
use App\Http\Controllers\Tenant\AuthController;

/*
 | TENANT routes — served on each mutual's subdomain. The middleware switches the
 | default DB connection to that mutual's database for the whole request, so all
 | Eloquent queries below are physically confined to that mutual (isolation).
 */

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    \App\Http\Middleware\EnsureMutualActive::class,   // mutuelle suspendue : espace fermé (2026-11-02)
    \App\Http\Middleware\SetTenantLocale::class,      // langue : compte, cookie, mutuelle, navigateur (2026-11-27)
])->group(function () {

    // Choix de la langue de l'interface (personnel, prestataires ; avant ou après connexion).
    Route::get('interface/langue/{code}', \App\Http\Controllers\Shared\LanguageController::class)
        ->where('code', '[a-z]{2}')->name('tenant.lang.switch')->middleware('throttle:30,1');

    // --- Connexion du personnel de la mutuelle (guard 'web', base tenant) ---
    Route::middleware('guest:web')->group(function () {
        Route::get('connexion', [AuthController::class, 'showLogin'])->name('tenant.login');
        Route::post('connexion', [AuthController::class, 'login'])->middleware('throttle:space-login');
    });
    // Entrée depuis l'espace prestataire central (jeton à usage unique, 60 s) — 2026-11-16.
    Route::get('prestataire/entree/{token}', \App\Http\Controllers\Tenant\ProviderEntryController::class)
        ->where('token', '[A-Za-z0-9]{64}')->name('portal.entry')->middleware('throttle:20,1');

    Route::middleware('auth:web')->group(function () {
        Route::post('deconnexion', [AuthController::class, 'logout'])->name('tenant.logout');
        Route::get('mfa/activation', [AuthController::class, 'enroll'])->name('tenant.mfa.enroll');
        Route::post('mfa/activation', [AuthController::class, 'confirm'])->name('tenant.mfa.confirm');
        Route::get('mfa/verification', [AuthController::class, 'challenge'])->name('tenant.mfa.challenge');
        Route::post('mfa/verification', [AuthController::class, 'verify'])->name('tenant.mfa.verify');
    });

    // Mutual back-office (roles resolved inside the tenant DB).
    // Ordre : compte désactivé / mot de passe provisoire, puis double authentification, puis
    // matrice des droits (2026-10-31) : TenantRouteAccess applique App\Support\TenantAccess à CHAQUE route,
    // puis abonnement MX-CONNECT (2026-12-08) : TenantSubscriptionGuard (modules, lecture seule, plafond).
    Route::middleware(['auth:web', \App\Http\Middleware\TenantAccountGuard::class, 'mfa', \App\Http\Middleware\TenantRouteAccess::class, \App\Http\Middleware\TenantSubscriptionGuard::class])->group(function () {

        // --- Signaler un incident ou un risque (tout le personnel) ---
        Route::get('signaler', [\App\Http\Controllers\Tenant\SignalController::class, 'create'])->name('signal.create');

        // --- Prestataires conventionnés (registre) ---
        Route::prefix('parametres/prestataires')->name('providers.')->controller(\App\Http\Controllers\Tenant\ProviderController::class)
            ->whereNumber('convention')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('ajouter', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{convention}', 'show')->name('show');
                Route::get('{convention}/modifier', 'edit')->name('edit');
                Route::post('{convention}/modifier', 'update')->name('update');
                Route::post('{convention}/activation', 'toggle')->name('toggle');
                Route::post('{convention}/acces-responsable', 'grantAccess')->name('access');
                // Demandes d'affiliation venues de l'espace prestataire central (2026-11-16).
                Route::post('demandes/{affiliation}/accepter', 'approveAffiliation')->name('affiliations.approve')->whereNumber('affiliation');
                Route::post('demandes/{affiliation}/refuser', 'rejectAffiliation')->name('affiliations.reject')->whereNumber('affiliation');
            });

        // --- Portail des prestataires de soins (rôle « provider » uniquement) ---
        Route::prefix('prestataire')->name('portal.')->controller(\App\Http\Controllers\Tenant\ProviderPortalController::class)
            ->whereNumber(['check', 'claim'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('verifier', 'verify')->name('verify')->middleware('throttle:30,1');
                // Phase 3 (2026-11-17) : recherche encadrée sans carte, choix d'un résultat, estimation avant soins.
                Route::post('rechercher', 'search')->name('search')->middleware('throttle:portal-search');
                Route::post('rechercher/choix', 'pick')->name('pick')->middleware('throttle:30,1');
                Route::post('estimer/{check}', 'estimate')->name('estimate')->middleware('throttle:30,1');
                Route::get('declarer/{check}', 'declare')->name('declare');
                Route::post('declarer/{check}', 'storeDeclaration')->name('declare.store');
                Route::get('prises-en-charge', 'claims')->name('claims');
                Route::get('factures', 'invoices')->name('invoices');
                Route::post('factures/{claim}', 'requestPayment')->name('invoices.store');
                // Phase 5 (2026-11-26) : bordereau à lignes, détail imprimable, export CSV.
                Route::post('factures/bordereau', 'storeBatch')->name('invoices.batch')->middleware('throttle:30,1');
                Route::get('factures/export.csv', 'exportInvoices')->name('invoices.export');
                Route::get('factures/{invoice}', 'showInvoice')->name('invoices.show')->whereNumber('invoice');
                Route::post('factures/{invoice}/piece', 'attachDocument')->name('invoices.document.store')->whereNumber('invoice');
                Route::get('factures/{invoice}/piece', 'document')->name('invoices.document')->whereNumber('invoice');
                // Messagerie par dossier et réclamation sur facture (lot P1, 2026-12-10)
                Route::get('messages', 'cases')->name('cases');
                Route::post('factures/{invoice}/messages', 'caseStore')->name('cases.store')->whereNumber('invoice')->middleware('throttle:20,1');
                Route::get('messages/{case}', 'caseShow')->name('cases.show')->whereNumber('case');
                Route::post('messages/{case}', 'caseReply')->name('cases.reply')->whereNumber('case')->middleware('throttle:30,1');
                Route::post('messages/{case}/retrait', 'caseWithdraw')->name('cases.withdraw')->whereNumber('case');
                // Ruptures de stock (lot P5, 2026-12-14)
                Route::get('ruptures', 'stock')->name('stock');
                Route::post('ruptures', 'stockStore')->name('stock.store')->middleware('throttle:30,1');
                Route::post('ruptures/{outage}/retour-prevu', 'stockExpected')->name('stock.expected')->whereNumber('outage');
                Route::post('ruptures/{outage}/fin', 'stockResolve')->name('stock.resolve')->whereNumber('outage');
                // Hospitalisation et séjour (lot P4, 2026-12-13)
                Route::get('sejours', 'stays')->name('stays');
                Route::get('sejours/ouvrir/{check}', 'stayCreate')->name('stays.create');
                Route::post('sejours/ouvrir/{check}', 'stayStore')->name('stays.store')->middleware('throttle:30,1');
                Route::get('sejours/{stay}', 'stayShow')->name('stays.show')->whereNumber('stay');
                Route::post('sejours/{stay}/soins', 'stayDeclare')->name('stays.declare')->whereNumber('stay')->middleware('throttle:30,1');
                Route::post('sejours/{stay}/sortie', 'stayDischarge')->name('stays.discharge')->whereNumber('stay');
                Route::post('sejours/{stay}/annulation', 'stayCancel')->name('stays.cancel')->whereNumber('stay');
                // L3 (2026-11-19) : accords préalables et délivrances en pharmacie.
                Route::get('accords', 'preauths')->name('preauth');
                Route::get('accords/demander/{check}', 'preauthCreate')->name('preauth.create');
                Route::post('accords/demander/{check}', 'preauthStore')->name('preauth.store')->middleware('throttle:30,1');
                Route::post('accords/{preauth}/retirer', 'preauthCancel')->name('preauth.cancel')->whereNumber('preauth');
                Route::get('pharmacie/{check}', 'pharmacy')->name('pharmacy');
                Route::post('pharmacie/{check}', 'pharmacyStore')->name('pharmacy.store')->middleware('throttle:30,1');
            });

        // --- Mon mot de passe + Équipe et rôles (2026-10-30) ---
        Route::get('mon-mot-de-passe', [\App\Http\Controllers\Tenant\AccountController::class, 'edit'])->name('account.password');
        Route::post('mon-mot-de-passe', [\App\Http\Controllers\Tenant\AccountController::class, 'update'])->name('account.password.update')->middleware('throttle:5,1');
        Route::post('mes-espaces', [\App\Http\Controllers\Tenant\AccountController::class, 'spaces'])->name('account.spaces')->middleware('throttle:10,1');
        Route::prefix('equipe')->name('team.')->controller(\App\Http\Controllers\Tenant\TeamController::class)->whereNumber('user')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('roles-et-droits', 'roles')->name('roles');
            Route::get('ajouter', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{user}/modifier', 'edit')->name('edit');
            Route::post('{user}/modifier', 'update')->name('update');
            Route::post('{user}/activation', 'toggle')->name('toggle');
            Route::post('{user}/mot-de-passe', 'resetPassword')->name('password');
            Route::post('{user}/double-authentification', 'resetMfa')->name('mfa');
        });

        // --- Réseau social : page publique et publications de la mutuelle ---
        Route::prefix('reseau-social')->name('social-presence.')->controller(\App\Http\Controllers\Tenant\SocialPresenceController::class)
            ->whereNumber(['post', 'comment', 'message'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('page', 'editProfile')->name('profile');
                Route::post('page', 'updateProfile')->name('profile.update');
                Route::post('page/gestionnaires', 'addManager')->name('managers.add');
                Route::delete('page/gestionnaires/{admin}', 'removeManager')->name('managers.remove')->whereNumber('admin');
                Route::get('publications/creer', 'create')->name('create');
                Route::post('publications', 'store')->name('store');
                Route::get('publications/{post}/modifier', 'edit')->name('edit');
                Route::put('publications/{post}', 'update')->name('update');
                Route::post('publications/{post}/statut', 'status')->name('status');
                Route::delete('publications/{post}', 'destroy')->name('destroy');
                Route::get('publications/{post}/commentaires', 'comments')->name('comments');
                Route::get('publications/{post}/inscrits', 'attendees')->name('attendees');   // lot C1
                Route::post('commentaires/{comment}/masquer', 'hideComment')->name('comments.hide');
                Route::get('messages', 'messages')->name('messages');
                Route::post('messages/{message}/statut', 'messageStatus')->name('messages.status');
            });

        // --- Réseau social (lot C2, 2026-12-24) : questions fréquentes publiques de la mutuelle ---
        Route::prefix('reseau-social/questions')->name('social-presence.faq.')->controller(\App\Http\Controllers\Tenant\FaqController::class)
            ->whereNumber('entry')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('{entry}/modifier', 'edit')->name('edit');
                Route::put('{entry}', 'update')->name('update');
                Route::delete('{entry}', 'destroy')->name('destroy');
                Route::post('{entry}/deplacer', 'move')->name('move');
            });

        // --- Réseau social (lot N3, 2027-01-05) : planning éditorial et publication par un assistant ---
        Route::prefix('reseau-social/planning')->name('social-presence.planning')->controller(\App\Http\Controllers\Tenant\EditorialController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store')->name('.store');
                Route::post('{item}', 'update')->name('.update')->whereNumber('item');
                Route::post('{item}/valider', 'approve')->name('.approve')->whereNumber('item');
                Route::post('{item}/refuser', 'reject')->name('.reject')->whereNumber('item');
                Route::post('{item}/annuler', 'cancel')->name('.cancel')->whereNumber('item');
                Route::post('jetons', 'tokenStore')->name('.tokens.store');
                Route::post('jetons/{token}/revoquer', 'tokenRevoke')->name('.tokens.revoke')->whereNumber('token');
            });

        // --- Réseau social (lot C3b, 2026-12-26) : signalements délégués à la mutuelle ---
        Route::get('reseau-social/signalements', [\App\Http\Controllers\Tenant\SocialReportController::class, 'index'])->name('social-presence.reports');
        Route::post('reseau-social/signalements/{report}/masquer', [\App\Http\Controllers\Tenant\SocialReportController::class, 'hide'])->name('social-presence.reports.hide')->whereNumber('report');

        // --- Réseau social (livraison 3) : groupes animés par la mutuelle ---
        Route::prefix('reseau-social/groupes')->name('social-groups.')->controller(\App\Http\Controllers\Tenant\GroupAdminController::class)
            ->whereNumber(['group', 'member', 'post'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('creer', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{group}/modifier', 'edit')->name('edit');
                Route::put('{group}', 'update')->name('update');
                Route::post('{group}/archiver', 'archive')->name('archive');
                Route::get('{group}/membres', 'members')->name('members');
                Route::post('{group}/membres/{member}', 'decideMember')->name('members.decide');
                Route::get('{group}/publications', 'posts')->name('posts');
                Route::post('{group}/publications/{post}/moderer', 'togglePost')->name('posts.toggle');
            });

        // --- Réseau social (livraison 2) : adhésions en ligne et messagerie ---
        Route::prefix('adhesions-en-ligne')->name('online-adhesions.')->controller(\App\Http\Controllers\Tenant\OnlineAdhesionController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{reference}', 'show')->name('show');
                Route::post('{reference}/statut', 'decide')->name('decide');
                Route::get('{reference}/pieces/{document}', 'document')->name('document')->whereNumber('document');
                Route::post('{reference}/preremplir', 'prefill')->name('prefill');
                Route::post('{reference}/relier', 'link')->name('link');
            });
        // --- Réseau social (2026-10-26) : projets, emplois et opportunités, demandes reçues ---
        Route::prefix('projets-opportunites')->name('engagement.')->controller(\App\Http\Controllers\Tenant\EngagementController::class)
            ->whereNumber(['project', 'indicator', 'opportunity'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('demandes/{reference}', 'showRequest')->name('requests.show');
                Route::post('demandes/{reference}/decision', 'decide')->name('requests.decide');
                Route::get('demandes/{reference}/cv', 'cv')->name('requests.cv');
                Route::get('projets/creer', 'createProject')->name('projects.create');
                Route::post('projets', 'storeProject')->name('projects.store');
                Route::get('projets/{project}/modifier', 'editProject')->name('projects.edit');
                Route::post('projets/{project}/modifier', 'updateProject')->name('projects.update');
                Route::post('projets/{project}/supprimer', 'destroyProject')->name('projects.destroy');
                Route::post('projets/{project}/resultats', 'storeIndicator')->name('indicators.store');
                Route::post('projets/{project}/resultats/{indicator}', 'updateIndicator')->name('indicators.update');
                Route::post('projets/{project}/resultats/{indicator}/supprimer', 'destroyIndicator')->name('indicators.destroy');
                Route::post('projets/{project}/actualites', 'storeUpdate')->name('updates.store');
                Route::post('projets/{project}/documents', 'storeDocuments')->name('documents.store');
                Route::post('projets/{project}/documents/{document}/supprimer', 'destroyDocument')->name('documents.destroy')->whereNumber('document');
                Route::get('opportunites/creer', 'createOpportunity')->name('opportunities.create');
                Route::post('opportunites', 'storeOpportunity')->name('opportunities.store');
                Route::get('opportunites/{opportunity}/modifier', 'editOpportunity')->name('opportunities.edit');
                Route::post('opportunites/{opportunity}/modifier', 'updateOpportunity')->name('opportunities.update');
                Route::post('opportunites/{opportunity}/statut', 'availability')->name('opportunities.availability');
                Route::post('opportunites/{opportunity}/supprimer', 'destroyOpportunity')->name('opportunities.destroy');
            });
        Route::prefix('messagerie')->name('conversations.')->controller(\App\Http\Controllers\Tenant\ConversationController::class)
            ->whereNumber('conversation')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{conversation}', 'show')->name('show');
                Route::post('{conversation}', 'reply')->name('reply');
                Route::post('{conversation}/statut', 'toggle')->name('toggle');
            });

        // --- Module 4: mutual parameters ---
        // Paramètres en cartes + fiche « Identité et langue » (multilingue M3a, 2026-11-30)
        Route::get('parametres', [\App\Http\Controllers\Tenant\SettingsController::class, 'index'])->name('settings.index');
        Route::get('parametres/identite', [\App\Http\Controllers\Tenant\SettingsController::class, 'identity'])->name('settings.identity');
        Route::put('parametres/identite', [\App\Http\Controllers\Tenant\SettingsController::class, 'updateIdentity'])->name('settings.identity.update');
        // Affiliations à une fédération (écosystème, lot S2 — 2026-12-07)
        Route::get('parametres/affiliations', [\App\Http\Controllers\Tenant\AffiliationController::class, 'index'])->name('affiliations.index');
        Route::post('parametres/affiliations/{link}/decision', [\App\Http\Controllers\Tenant\AffiliationController::class, 'decide'])->name('affiliations.decide')->whereNumber('link');
        // Abonnement MX-CONNECT de la mutuelle : offre, modules, plafond, factures (lot S3 — 2026-12-08)
        Route::get('parametres/abonnement', [\App\Http\Controllers\Tenant\SubscriptionInfoController::class, 'show'])->name('settings.subscription');
        // Règlement d'une facture d'abonnement par Mobile Money (CamPay, VERSION 2026.12.31).
        Route::post('parametres/abonnement/factures/{invoice}/payer', [\App\Http\Controllers\Tenant\SubscriptionPaymentController::class, 'pay'])->name('settings.subscription.pay')->whereNumber('invoice')->middleware('throttle:campay-pay');
        Route::get('parametres/abonnement/paiements/{transaction}', [\App\Http\Controllers\Tenant\SubscriptionPaymentController::class, 'status'])->name('settings.subscription.payment')->whereNumber('transaction')->middleware('throttle:campay-status');
        Route::post('parametres/affiliations/{link}/fin', [\App\Http\Controllers\Tenant\AffiliationController::class, 'end'])->name('affiliations.end')->whereNumber('link');
        Route::get('parametres/antennes', [AntennaController::class, 'index'])->name('antennas.index');
        Route::post('parametres/antennes', [AntennaController::class, 'store'])->name('antennas.store');
        Route::put('parametres/antennes/{antenna}', [AntennaController::class, 'update'])->name('antennas.update');
        Route::delete('parametres/antennes/{antenna}', [AntennaController::class, 'destroy'])->name('antennas.destroy');

        Route::get('parametres/actes', [ActTypeController::class, 'index'])->name('act-types.index');
        Route::post('parametres/actes', [ActTypeController::class, 'store'])->name('act-types.store');
        Route::put('parametres/actes/{act_type}', [ActTypeController::class, 'update'])->name('act-types.update');

        Route::get('parametres/medicaments', [MedicineController::class, 'index'])->name('medicines.index');
        Route::post('parametres/medicaments', [MedicineController::class, 'store'])->name('medicines.store');
        Route::put('parametres/medicaments/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
        Route::delete('parametres/medicaments/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');

        // --- Gestion avancée : référentiels, facturation, budget, cartes, notifications ---
        Route::get('parametres/referentiels/{kind}', [\App\Http\Controllers\Tenant\CatalogImportController::class, 'show'])->name('catalog.import')->where('kind', 'actes|medicaments|garanties');
        Route::post('parametres/referentiels/{kind}', [\App\Http\Controllers\Tenant\CatalogImportController::class, 'store'])->name('catalog.import.store')->where('kind', 'actes|medicaments|garanties');
        Route::get('facturation', [\App\Http\Controllers\Tenant\BillingController::class, 'dashboard'])->name('billing.dashboard');
        Route::get('facturation/quote-part', [\App\Http\Controllers\Tenant\BillingController::class, 'quote'])->name('billing.quote');
        Route::post('facturation/quote-part', [\App\Http\Controllers\Tenant\BillingController::class, 'computeQuote'])->name('billing.quote.compute');
        Route::get('budget', [\App\Http\Controllers\Tenant\BudgetController::class, 'index'])->name('budget.index');
        Route::post('budget', [\App\Http\Controllers\Tenant\BudgetController::class, 'create'])->name('budget.create');
        Route::post('budget/{budget}/lignes', [\App\Http\Controllers\Tenant\BudgetController::class, 'storeLine'])->name('budget.lines.store');
        Route::put('budget/{budget}/lignes', [\App\Http\Controllers\Tenant\BudgetController::class, 'updateLines'])->name('budget.lines.update');
        Route::delete('budget/{budget}/lignes/{line}', [\App\Http\Controllers\Tenant\BudgetController::class, 'destroyLine'])->name('budget.lines.destroy');
        Route::post('budget/{budget}/adoption', [\App\Http\Controllers\Tenant\BudgetController::class, 'adopt'])->name('budget.adopt');
        Route::get('cartes', [\App\Http\Controllers\Tenant\MemberCardController::class, 'index'])->name('cards.index');
        Route::get('cartes/impression', [\App\Http\Controllers\Tenant\MemberCardController::class, 'batch'])->name('cards.batch');
        Route::post('cartes/imprimees', [\App\Http\Controllers\Tenant\MemberCardController::class, 'markPrinted'])->name('cards.printed');
        Route::get('notifications-membres', [\App\Http\Controllers\Tenant\MemberNotificationController::class, 'index'])->name('member-notifications.index');
        Route::post('notifications-membres', [\App\Http\Controllers\Tenant\MemberNotificationController::class, 'store'])->name('member-notifications.store');
        Route::get('notifications-membres/{notification}', [\App\Http\Controllers\Tenant\MemberNotificationController::class, 'show'])->name('member-notifications.show')->whereNumber('notification');
        Route::get('notifications-membres/{notification}/sms.csv', [\App\Http\Controllers\Tenant\MemberNotificationController::class, 'export'])->name('member-notifications.export')->whereNumber('notification');

        Route::get('garanties', [GuaranteeController::class, 'index'])->name('guarantees.index');
        Route::get('garanties/creer', [GuaranteeController::class, 'create'])->name('guarantees.create');
        Route::post('garanties', [GuaranteeController::class, 'store'])->name('guarantees.store');
        Route::get('garanties/{guarantee}', [GuaranteeController::class, 'show'])->name('guarantees.show');
        Route::post('garanties/{guarantee}/version', [GuaranteeController::class, 'newVersion'])->name('guarantees.version');
        Route::post('garanties/{guarantee}/reseau', [GuaranteeController::class, 'network'])->name('guarantees.network');
        Route::post('garanties/{guarantee}/conditions', [GuaranteeController::class, 'terms'])->name('guarantees.terms');

        // Catalogue des formules et garanties détaillées + dérogations (2026-11-18).
        $fc = \App\Http\Controllers\Tenant\FormulaCatalogController::class;
        Route::get('formules', [$fc, 'index'])->name('formulas.index');
        Route::get('formules/categories', [$fc, 'categories'])->name('formulas.categories');
        Route::post('formules/categories', [$fc, 'storeCategory'])->name('formulas.categories.store');
        Route::post('formules/categories/actes', [$fc, 'mapActs'])->name('formulas.categories.map');
        Route::post('formules/exemples', [$fc, 'examples'])->name('formulas.examples');
        // Changements de formule d'un groupe d'adhérents (Partie 5.2, 2026-11-23)
        $fm = \App\Http\Controllers\Tenant\FormulaMigrationController::class;
        Route::get('formules/changements', [$fm, 'index'])->name('formula-migrations.index');
        Route::get('formules/changements/nouveau', [$fm, 'create'])->name('formula-migrations.create');
        Route::post('formules/changements', [$fm, 'store'])->name('formula-migrations.store');
        Route::get('formules/changements/{migration}', [$fm, 'show'])->name('formula-migrations.show')->whereNumber('migration');
        Route::post('formules/changements/{migration}/valider', [$fm, 'approve'])->name('formula-migrations.approve')->whereNumber('migration');
        Route::post('formules/changements/{migration}/refuser', [$fm, 'reject'])->name('formula-migrations.reject')->whereNumber('migration');
        Route::post('formules/changements/{migration}/retirer', [$fm, 'cancel'])->name('formula-migrations.cancel')->whereNumber('migration');
        Route::post('formules/changements/{migration}/appliquer', [$fm, 'apply'])->name('formula-migrations.apply')->whereNumber('migration');
        // MUTUELLE TEST : réinitialisation des données d'essai (2026-11-22)
        Route::get('mutuelle-test', [\App\Http\Controllers\Tenant\TestEnvironmentController::class, 'index'])->name('test-env.index');
        Route::post('mutuelle-test/reinitialiser', [\App\Http\Controllers\Tenant\TestEnvironmentController::class, 'reset'])->name('test-env.reset');
        Route::get('formules/{guarantee}', [$fc, 'show'])->name('formulas.show')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/fiche', [$fc, 'update'])->name('formulas.update')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/parametres', [$fc, 'params'])->name('formulas.params')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/simuler', [$fc, 'simulate'])->name('formulas.simulate')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/garanties', [$fc, 'storeRule'])->name('formulas.rules.store')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/garanties/{rule}', [$fc, 'updateRule'])->name('formulas.rules.update')->whereNumber(['guarantee', 'rule']);
        Route::post('formules/{guarantee}/garanties/{rule}/retirer', [$fc, 'destroyRule'])->name('formulas.rules.destroy')->whereNumber(['guarantee', 'rule']);
        Route::post('formules/{guarantee}/plafonds', [$fc, 'storeLimit'])->name('formulas.limits.store')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/plafonds/{limit}', [$fc, 'updateLimit'])->name('formulas.limits.update')->whereNumber(['guarantee', 'limit']);
        Route::post('formules/{guarantee}/plafonds/{limit}/retirer', [$fc, 'destroyLimit'])->name('formulas.limits.destroy')->whereNumber(['guarantee', 'limit']);
        Route::post('formules/{guarantee}/carences', [$fc, 'storeWaiting'])->name('formulas.waiting.store')->whereNumber('guarantee');
        Route::post('formules/{guarantee}/carences/{waiting}/retirer', [$fc, 'destroyWaiting'])->name('formulas.waiting.destroy')->whereNumber(['guarantee', 'waiting']);

        // Portail adhérent (2026-11-20) : code d'activation, retrait de l'accès, demandes des adhérents.
        $mp = \App\Http\Controllers\Tenant\MemberPortalAdminController::class;
        Route::post('adherents/{member}/portail/code', [$mp, 'code'])->name('members.portal.code')->whereNumber('member');
        Route::post('adherents/{member}/portail/retirer', [$mp, 'revoke'])->name('members.portal.revoke')->whereNumber('member');
        Route::get('demandes-adherents', [$mp, 'index'])->name('member-requests.index');
        Route::post('demandes-adherents/{memberRequest}', [$mp, 'decide'])->name('member-requests.decide')->whereNumber('memberRequest');
        Route::post('reclamations/{complaint}/message', [\App\Http\Controllers\Tenant\ComplaintController::class, 'reply'])->name('complaints.reply')->whereNumber('complaint');

        // Accords préalables (2026-11-19).
        $pa = \App\Http\Controllers\Tenant\PreauthorizationController::class;
        Route::get('accords-prealables', [$pa, 'index'])->name('preauth.index');
        Route::post('accords-prealables', [$pa, 'store'])->name('preauth.store');
        Route::get('accords-prealables/{preauth}', [$pa, 'show'])->name('preauth.show')->whereNumber('preauth');
        Route::post('accords-prealables/{preauth}/decision', [$pa, 'decide'])->name('preauth.decide')->whereNumber('preauth');

        // Pharmacie (2026-11-19).
        $ph = \App\Http\Controllers\Tenant\PharmacyController::class;
        Route::get('pharmacie', [$ph, 'index'])->name('pharmacy.index');
        Route::get('pharmacie/politique', [$ph, 'policy'])->name('pharmacy.policy');
        Route::post('pharmacie/politique', [$ph, 'updatePolicy'])->name('pharmacy.policy.update');
        Route::post('pharmacie/medicaments', [$ph, 'updateMedicines'])->name('pharmacy.medicines');

        $ce = \App\Http\Controllers\Tenant\CoverageExceptionController::class;
        Route::get('derogations', [$ce, 'index'])->name('derogations.index');
        Route::post('derogations', [$ce, 'store'])->name('derogations.store');
        Route::post('derogations/{exception}/accorder', [$ce, 'approve'])->name('derogations.approve')->whereNumber('exception');
        Route::post('derogations/{exception}/refuser', [$ce, 'reject'])->name('derogations.reject')->whereNumber('exception');
        Route::post('derogations/{exception}/retirer', [$ce, 'revoke'])->name('derogations.revoke')->whereNumber('exception');

        // --- Module 5: members + dependents ---
        Route::get('adherents', [MemberController::class, 'index'])->name('members.index');

        // --- Module 11: member migration import ---
        Route::get('adherents/import', [MemberImportController::class, 'form'])->name('members.import.form');
        Route::post('adherents/import', [MemberImportController::class, 'import'])->name('members.import');
        Route::get('adherents/import/modele', [MemberImportController::class, 'template'])->name('members.import.template');
        Route::get('adherents/creer', [MemberController::class, 'create'])->name('members.create');
        Route::post('adherents', [MemberController::class, 'store'])->name('members.store');
        Route::get('adherents/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::put('adherents/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('adherents/{member}/suspension', [MemberController::class, 'suspend'])->name('members.suspend');
        Route::post('adherents/{member}/reactivation', [MemberController::class, 'reactivate'])->name('members.reactivate');
        Route::post('adherents/{member}/personnes-a-charge', [MemberController::class, 'addDependent'])->name('members.dependents.add');
        Route::delete('adherents/{member}/personnes-a-charge/{dependent}', [MemberController::class, 'removeDependent'])->name('members.dependents.remove');

        // --- Module 6: subscriptions (maker-checker) + digital card ---
        Route::get('souscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('souscriptions/creer', [SubscriptionController::class, 'create'])->name('subscriptions.create');
        Route::post('souscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('souscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('souscriptions/{subscription}/validation', [SubscriptionController::class, 'validateSubscription'])->name('subscriptions.validate');
        Route::get('adherents/{member}/carte', [SubscriptionController::class, 'card'])->name('members.card');

        // --- Module 7: contributions (arrears, cash payment, receipt) ---
        Route::get('cotisations', [ContributionController::class, 'index'])->name('contributions.index');
        Route::post('cotisations/{schedule}/paiement', [ContributionController::class, 'recordPayment'])->name('contributions.pay');
        // Relevé par adhérent, encaissement au guichet, export, échéanciers glissants (2026-11-06)
        Route::get('cotisations/export.csv', [ContributionController::class, 'export'])->name('contributions.export');
        Route::post('cotisations/actualiser', [ContributionController::class, 'refresh'])->name('contributions.refresh');
        Route::get('cotisations/regle-de-suspension', [ContributionController::class, 'policy'])->name('contributions.policy');
        Route::post('cotisations/regle-de-suspension', [ContributionController::class, 'updatePolicy'])->name('contributions.policy.update');
        Route::get('cotisations/adherent/{member}', [ContributionController::class, 'member'])->name('contributions.member');
        Route::post('cotisations/adherent/{member}/encaissement', [ContributionController::class, 'collect'])->name('contributions.collect');
        Route::get('recus/{payment}', [ContributionController::class, 'receipt'])->withTrashed()->name('contributions.receipt');
        // Annulation d'un encaissement (4 yeux) et droit d'adhésion (2026-11-07)
        Route::post('cotisations/encaissements/{ref}/annulation', [ContributionController::class, 'requestCancellation'])
            ->where('ref', 'ENC-[0-9]{8}-[A-Z0-9]{5}')->name('contributions.cancel.request');
        Route::post('cotisations/annulations/{cancellation}/validation', [ContributionController::class, 'approveCancellation'])->name('contributions.cancel.approve');
        Route::post('cotisations/annulations/{cancellation}/refus', [ContributionController::class, 'rejectCancellation'])->name('contributions.cancel.reject');
        Route::post('cotisations/adherent/{member}/droit-adhesion', [ContributionController::class, 'callFee'])->name('contributions.fee');

        // --- Module 8: Mobile Money initiation (facilitation) ---
        Route::post('cotisations/{schedule}/mobile-money', [PaymentInitiationController::class, 'initiate'])->name('payments.initiate');

        // --- Module 9: care claims chain (recours -> prestations -> settlement) ---
        Route::get('recours', [CareClaimController::class, 'index'])->name('claims.index');
        Route::get('recours/creer', [CareClaimController::class, 'create'])->name('claims.create');
        Route::post('recours', [CareClaimController::class, 'store'])->name('claims.store');
        Route::get('recours/{claim}', [CareClaimController::class, 'show'])->name('claims.show');
        Route::post('recours/{claim}/cloturer', [CareClaimController::class, 'close'])->name('claims.close');

        Route::post('recours/{claim}/prestations', [PrestationController::class, 'store'])->name('claims.prestations.store');
        Route::post('recours/{claim}/prestations/{prestation}/validation', [PrestationController::class, 'validatePrestation'])->name('claims.prestations.validate');
        Route::post('recours/{claim}/prestations/{prestation}/rejet', [PrestationController::class, 'reject'])->name('claims.prestations.reject');

        Route::post('recours/{claim}/remboursement', [ClaimSettlementController::class, 'requestReimbursement'])->name('claims.reimbursement.request');
        Route::post('recours/{claim}/remboursement/{reimbursement}/paiement', [ClaimSettlementController::class, 'payReimbursement'])->name('claims.reimbursement.pay');
        Route::post('recours/{claim}/facture', [ClaimSettlementController::class, 'createInvoice'])->name('claims.invoice.create');
        Route::post('recours/{claim}/facture/{invoice}/paiement', [ClaimSettlementController::class, 'payInvoice'])->name('claims.invoice.pay');
        Route::get('recours/{claim}/facture/{invoice}/piece', [ClaimSettlementController::class, 'invoiceDocument'])->name('claims.invoice.document');

        // --- Registre des factures des prestataires (2026-11-03) ---
        // --- Rapports d'activité (2026-11-03) ---
        // Tableau de bord de pilotage (2026-11-20) : même droit que les rapports (règle « reports.* »).
        Route::get('pilotage', [\App\Http\Controllers\Tenant\PilotageController::class, 'index'])->name('reports.dashboard');
        Route::get('pilotage/export.xlsx', [\App\Http\Controllers\Tenant\PilotageController::class, 'export'])->name('reports.dashboard.export');
        // Renouvellement et fidélisation (écosystème, lot A1 — 2026-12-27) : même règle « reports.* ».
        Route::get('pilotage/fidelisation', [\App\Http\Controllers\Tenant\RetentionController::class, 'index'])->name('reports.retention');
        Route::get('pilotage/fidelisation/export.xlsx', [\App\Http\Controllers\Tenant\RetentionController::class, 'export'])->name('reports.retention.export');
        // Rapport mensuel par e-mail (écosystème, lot A3 — 2026-12-29) : abonnement personnel, même règle « reports.* ».
        Route::post('pilotage/rapport-mensuel', [\App\Http\Controllers\Tenant\MonthlyReportController::class, 'toggle'])->name('reports.subscription');
        Route::post('pilotage/rapport-mensuel/essai', [\App\Http\Controllers\Tenant\MonthlyReportController::class, 'test'])->name('reports.subscription.test')->middleware('throttle:monthly-report-test');
        Route::get('rapports', [\App\Http\Controllers\Tenant\ReportController::class, 'index'])->name('reports.index');
        Route::get('rapports/export.csv', [\App\Http\Controllers\Tenant\ReportController::class, 'export'])->name('reports.export');
        Route::get('factures-prestataires', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'index'])->name('invoices.index');
        Route::get('factures-prestataires/export.csv', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'export'])->name('invoices.export');
        Route::post('factures-prestataires/{invoice}/rejet', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'reject'])->name('invoices.reject');
        // Phase 5 (2026-11-26) : détail, contrôle ligne par ligne, paiement confirmé, pièce.
        Route::get('factures-prestataires/{invoice}', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'show'])->name('invoices.show')->whereNumber('invoice');
        Route::post('factures-prestataires/{invoice}/lignes', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'decideLines'])->name('invoices.lines.decide')->whereNumber('invoice');
        Route::post('factures-prestataires/{invoice}/paiement', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'pay'])->name('invoices.pay')->whereNumber('invoice');
        Route::get('factures-prestataires/{invoice}/piece', [\App\Http\Controllers\Tenant\InvoiceRegisterController::class, 'document'])->name('invoices.document')->whereNumber('invoice');
        // Vie institutionnelle et documents officiels (lot P2, 2026-12-11)
        // Missions de supervision de la fédération (lot F3, 2026-12-18) : tables centrales filtrées sur la mutuelle.
        Route::get('missions-federation', [\App\Http\Controllers\Tenant\SupervisionController::class, 'index'])->name('supervision.index');
        Route::get('missions-federation/{mission}', [\App\Http\Controllers\Tenant\SupervisionController::class, 'show'])->name('supervision.show')->whereNumber('mission');
        Route::post('missions-federation/{mission}/messages', [\App\Http\Controllers\Tenant\SupervisionController::class, 'reply'])->name('supervision.reply')->whereNumber('mission')->middleware('throttle:30,1');
        Route::post('missions-federation/recommandations/{recommendation}', [\App\Http\Controllers\Tenant\SupervisionController::class, 'respond'])->name('supervision.respond')->whereNumber('recommendation');
        Route::get('missions-federation/{mission}/pieces/{message}', [\App\Http\Controllers\Tenant\SupervisionController::class, 'file'])->name('supervision.file')->whereNumber(['mission', 'message']);
        Route::get('vie-institutionnelle', [\App\Http\Controllers\Tenant\GovernanceController::class, 'index'])->name('governance.index');
        Route::post('vie-institutionnelle/organes', [\App\Http\Controllers\Tenant\GovernanceController::class, 'storeBody'])->name('governance.bodies.store');
        Route::get('vie-institutionnelle/organes/{body}', [\App\Http\Controllers\Tenant\GovernanceController::class, 'show'])->name('governance.show')->whereNumber('body');
        Route::post('vie-institutionnelle/organes/{body}', [\App\Http\Controllers\Tenant\GovernanceController::class, 'updateBody'])->name('governance.bodies.update')->whereNumber('body');
        Route::post('vie-institutionnelle/organes/{body}/mandats', [\App\Http\Controllers\Tenant\GovernanceController::class, 'storeMandate'])->name('governance.mandates.store')->whereNumber('body');
        Route::post('vie-institutionnelle/mandats/{mandate}/fin', [\App\Http\Controllers\Tenant\GovernanceController::class, 'endMandate'])->name('governance.mandates.end')->whereNumber('mandate');
        Route::post('vie-institutionnelle/organes/{body}/reunions', [\App\Http\Controllers\Tenant\GovernanceController::class, 'storeMeeting'])->name('governance.meetings.store')->whereNumber('body');
        Route::get('vie-institutionnelle/reunions/{meeting}', [\App\Http\Controllers\Tenant\GovernanceController::class, 'meeting'])->name('governance.meetings.show')->whereNumber('meeting');
        Route::post('vie-institutionnelle/reunions/{meeting}/tenue', [\App\Http\Controllers\Tenant\GovernanceController::class, 'held'])->name('governance.meetings.held')->whereNumber('meeting');
        Route::post('vie-institutionnelle/reunions/{meeting}/annulation', [\App\Http\Controllers\Tenant\GovernanceController::class, 'cancel'])->name('governance.meetings.cancel')->whereNumber('meeting');
        Route::get('vie-institutionnelle/reunions/{meeting}/proces-verbal', [\App\Http\Controllers\Tenant\GovernanceController::class, 'minutes'])->name('governance.meetings.minutes')->whereNumber('meeting');
        Route::get('documents-officiels', [\App\Http\Controllers\Tenant\OfficialDocumentController::class, 'index'])->name('official-docs.index');
        Route::post('documents-officiels', [\App\Http\Controllers\Tenant\OfficialDocumentController::class, 'store'])->name('official-docs.store');
        Route::get('documents-officiels/{document}', [\App\Http\Controllers\Tenant\OfficialDocumentController::class, 'download'])->name('official-docs.download')->whereNumber('document');
        // Ruptures de stock déclarées par les établissements (lot P5, 2026-12-14)
        Route::get('ruptures-de-stock', [\App\Http\Controllers\Tenant\StockOutageController::class, 'index'])->name('stock.index');
        // Hospitalisations (lot P4, 2026-12-13)
        Route::get('hospitalisations', [\App\Http\Controllers\Tenant\HospitalStayController::class, 'index'])->name('stays.index');
        Route::get('hospitalisations/{stay}', [\App\Http\Controllers\Tenant\HospitalStayController::class, 'show'])->name('stays.show')->whereNumber('stay');
        Route::post('hospitalisations/{stay}/sortie', [\App\Http\Controllers\Tenant\HospitalStayController::class, 'discharge'])->name('stays.discharge')->whereNumber('stay');
        Route::post('hospitalisations/{stay}/annulation', [\App\Http\Controllers\Tenant\HospitalStayController::class, 'cancel'])->name('stays.cancel')->whereNumber('stay');
        // Renouvellements à venir (lot P3, 2026-12-12)
        // Contrats collectifs des entreprises partenaires (lot E1, 2026-12-19).
        $cc = \App\Http\Controllers\Tenant\CollectiveContractController::class;
        Route::get('contrats-collectifs', [$cc, 'index'])->name('collective.index');
        Route::post('contrats-collectifs', [$cc, 'store'])->name('collective.store');
        Route::get('contrats-collectifs/{contract}', [$cc, 'show'])->name('collective.show')->whereNumber('contract');
        Route::post('contrats-collectifs/{contract}', [$cc, 'update'])->name('collective.update')->whereNumber('contract');
        Route::post('contrats-collectifs/{contract}/statut', [$cc, 'status'])->name('collective.status')->whereNumber('contract');
        Route::post('contrats-collectifs/{contract}/salaries', [$cc, 'attach'])->name('collective.attach')->whereNumber('contract');
        Route::post('contrats-collectifs/{contract}/import', [$cc, 'import'])->name('collective.import')->whereNumber('contract')->middleware('throttle:10,1');
        Route::get('contrats-collectifs/{contract}/export', [$cc, 'export'])->name('collective.export')->whereNumber('contract');
        Route::post('contrats-collectifs/salaries/{worker}/sortie', [$cc, 'detach'])->name('collective.detach')->whereNumber('worker');
        Route::post('contrats-collectifs/demandes/{collectiveRequest}/decision', [$cc, 'decideRequest'])->name('collective.requests.decide')->whereNumber('collectiveRequest');
        $ca = \App\Http\Controllers\Tenant\CollectiveCallController::class;   // appels groupés (lot E2b, 2026-12-21)
        Route::post('contrats-collectifs/{contract}/appels', [$ca, 'store'])->name('collective.calls.store')->whereNumber('contract')->middleware('throttle:20,1');
        Route::get('contrats-collectifs/appels/{call}', [$ca, 'show'])->name('collective.calls.show')->whereNumber('call');
        Route::get('contrats-collectifs/appels/{call}/export', [$ca, 'export'])->name('collective.calls.export')->whereNumber('call');
        Route::post('contrats-collectifs/appels/{call}/versements', [$ca, 'pay'])->name('collective.calls.pay')->whereNumber('call');
        Route::post('contrats-collectifs/appels/{call}/annulation', [$ca, 'cancel'])->name('collective.calls.cancel')->whereNumber('call');
        Route::get('renouvellements', [\App\Http\Controllers\Tenant\RenewalController::class, 'index'])->name('renewals.index');
        Route::get('renouvellements/export.csv', [\App\Http\Controllers\Tenant\RenewalController::class, 'export'])->name('renewals.export');
        Route::post('renouvellements/rappels', [\App\Http\Controllers\Tenant\RenewalController::class, 'remind'])->name('renewals.remind');
        // Messages et réclamations des établissements (lot P1, 2026-12-10)
        Route::get('factures-prestataires/messages', [\App\Http\Controllers\Tenant\CaseThreadController::class, 'index'])->name('cases.index');
        Route::get('factures-prestataires/messages/{case}', [\App\Http\Controllers\Tenant\CaseThreadController::class, 'show'])->name('cases.show')->whereNumber('case');
        Route::post('factures-prestataires/messages/{case}', [\App\Http\Controllers\Tenant\CaseThreadController::class, 'reply'])->name('cases.reply')->whereNumber('case');
        Route::post('factures-prestataires/messages/{case}/decision', [\App\Http\Controllers\Tenant\CaseThreadController::class, 'decide'])->name('cases.decide')->whereNumber('case');
        Route::post('factures-prestataires/messages/{case}/cloture', [\App\Http\Controllers\Tenant\CaseThreadController::class, 'close'])->name('cases.close')->whereNumber('case');

        // Anti-fraud alerts
        Route::get('alertes', [AlertController::class, 'index'])->name('alerts.index');
        Route::post('alertes/{alert}/traitement', [AlertController::class, 'clear'])->name('alerts.clear');
        Route::post('alertes/traitement-groupe', [AlertController::class, 'bulk'])->name('alerts.bulk');
        Route::get('alertes/export', [AlertController::class, 'export'])->name('alerts.export');

        // --- Module 10: treasury + SYSCOHADA accounting ---
        Route::get('tresorerie', [TreasuryController::class, 'dashboard'])->name('treasury.dashboard');
        Route::get('tresorerie/mouvements', [TreasuryController::class, 'movements'])->name('treasury.movements');
        Route::post('tresorerie/mouvements', [TreasuryController::class, 'storeMovement'])->name('treasury.movements.store');

        Route::get('comptabilite/plan', [AccountingController::class, 'chart'])->name('accounting.chart');
        Route::get('comptabilite/journal', [AccountingController::class, 'journal'])->name('accounting.journal');
        Route::post('comptabilite/poster-tresorerie', [AccountingController::class, 'postTreasury'])->name('accounting.post-treasury');
        Route::get('comptabilite/arrete-caisse', [AccountingController::class, 'closeForm'])->name('accounting.close.form');
        Route::post('comptabilite/arrete-caisse', [AccountingController::class, 'close'])->name('accounting.close');
        // États comptables SYSCOHADA (2026-11-04) : lecture seule, imprimables, CSV
        Route::get('comptabilite/balance', [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'balance'])->name('accounting.balance');
        Route::get('comptabilite/grand-livre', [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'ledger'])->name('accounting.ledger');
        Route::get('comptabilite/compte-de-resultat', [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'income'])->name('accounting.income');
        Route::get('comptabilite/bilan', [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'sheet'])->name('accounting.sheet');
        // Opérations diverses (saisie ≠ validation), extournes, plan comptable, clôture (2026-11-05)
        Route::get('comptabilite/operations', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'index'])->name('accounting.entries.index');
        Route::post('comptabilite/operations', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'store'])->name('accounting.entries.store');
        Route::post('comptabilite/ecritures/{entry}/validation', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'validateEntry'])->name('accounting.entries.validate');
        Route::post('comptabilite/ecritures/{entry}/rejet', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'reject'])->name('accounting.entries.reject');
        Route::post('comptabilite/ecritures/{entry}/extourne', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'reverse'])->name('accounting.entries.reverse');
        Route::post('comptabilite/plan', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::post('comptabilite/plan/comptes-usuels', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'importAccounts'])->name('accounting.accounts.import');
        Route::put('comptabilite/plan/{account}', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'updateAccount'])->name('accounting.accounts.update');
        Route::delete('comptabilite/plan/{account}', [\App\Http\Controllers\Tenant\AccountingOperationController::class, 'destroyAccount'])->name('accounting.accounts.destroy');
        Route::get('comptabilite/cloture', [\App\Http\Controllers\Tenant\FiscalClosingController::class, 'index'])->name('accounting.closing.index');
        Route::post('comptabilite/cloture/{year}', [\App\Http\Controllers\Tenant\FiscalClosingController::class, 'close'])->whereNumber('year')->name('accounting.closing.close');
        Route::post('comptabilite/cloture/{year}/reouverture', [\App\Http\Controllers\Tenant\FiscalClosingController::class, 'reopen'])->whereNumber('year')->name('accounting.closing.reopen');
        Route::get('comptabilite/etats/export.csv', [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'export'])->name('accounting.statements.export');

        // --- Module 11: audit trail viewer ---
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');

        // --- Phase 2 / Module 12: actuarial & solvency + data quality ---
        Route::get('solvabilite', [SolvencyController::class, 'dashboard'])->name('solvency.dashboard');
        Route::get('qualite-donnees', [DataQualityController::class, 'index'])->name('quality.index');

        // --- Phase 2 / Module 13: governance registers ---
        Route::get('risques', [RiskController::class, 'index'])->name('risks.index');
        Route::post('risques', [RiskController::class, 'store'])->name('risks.store');
        Route::get('risques/{risk}', [RiskController::class, 'show'])->name('risks.show');
        Route::post('risques/{risk}/statut', [RiskController::class, 'updateStatus'])->name('risks.status');

        Route::get('incidents', [IncidentController::class, 'index'])->name('incidents.index');
        Route::post('incidents', [IncidentController::class, 'store'])->name('incidents.store');
        Route::get('incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
        Route::post('incidents/{incident}/statut', [IncidentController::class, 'updateStatus'])->name('incidents.status');

        Route::get('reclamations', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::post('reclamations', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::get('reclamations/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
        Route::post('reclamations/{complaint}/statut', [ComplaintController::class, 'updateStatus'])->name('complaints.status');
    });

    // --- App Center (2026-11-13) : MX-CONNECT MUTUELLE installable depuis le sous-domaine (public) ---
    Route::get('installer', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'show'])->name('mutual-app.install');
    Route::get('app-mutuelle.webmanifest', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'manifest'])->name('mutual-app.manifest');
    Route::get('installer/icone.png', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'icon'])->name('mutual-app.icon');
    Route::post('installer/evenement', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'event'])->name('mutual-app.event')->middleware('throttle:60,1');
    Route::get('installer/fichiers/{name}', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'file'])->name('mutual-app.file')->where('name', '[a-z0-9.\-]+');
    Route::get('installer/hors-ligne', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'offline'])->name('mutual-app.offline');
    Route::get('app-mutuelle-sw.js', [\App\Http\Controllers\AppCenter\MutualInstallController::class, 'worker'])->name('mutual-app.worker');

    // --- Module 11: member PWA shell + manifest (public) ---
    Route::get('espace-membre', [PwaController::class, 'shell'])->name('pwa.shell');
    Route::get('espace-membre/manifest.json', [PwaController::class, 'manifest'])->name('pwa.manifest');
    Route::get('espace-membre/fil', [PwaController::class, 'feed'])->name('pwa.feed');

    // --- Module 11: member API (Sanctum) ---
    Route::prefix('api/member')->middleware('throttle:member-api')->name('member.api.')->group(function () {
        Route::post('login', [MemberAuthController::class, 'login'])->name('login')->withoutMiddleware(['auth', 'mfa']);
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout',   [MemberAuthController::class, 'logout'])->name('logout');
            Route::get('me',        [MemberApiController::class, 'me'])->name('me');
            Route::get('card',      [MemberApiController::class, 'card'])->name('card');
            Route::get('schedules', [MemberApiController::class, 'schedules'])->name('schedules');
            Route::get('claims',    [MemberApiController::class, 'claims'])->name('claims');
            Route::post('schedules/{schedule}/pay', [MemberApiController::class, 'pay'])->name('pay');

            // --- Phase 5: member social feed (real-time via Reverb) ---
            Route::get('feed',                     [\App\Http\Controllers\MemberApi\FeedController::class, 'index'])->name('feed.index');
            Route::post('feed',                    [\App\Http\Controllers\MemberApi\FeedController::class, 'store'])->name('feed.store');
            Route::post('feed/{post}/like',        [\App\Http\Controllers\MemberApi\FeedController::class, 'like'])->name('feed.like');
            Route::post('feed/{post}/comment',     [\App\Http\Controllers\MemberApi\FeedController::class, 'comment'])->name('feed.comment');

            // Broadcasting auth for member channels — tenant-aware, Sanctum-guarded.
            Route::post('broadcasting/auth', fn (\Illuminate\Http\Request $request) => \Illuminate\Support\Facades\Broadcast::auth($request))->name('broadcasting.auth');
        });
    });

    // Provider-facing card verification (rights verdict only, no medical data).
    // Signed token in the query string; no auth required so a provider can scan it.
    Route::get('carte/verification', [SubscriptionController::class, 'verifyCard'])->name('members.card.verify');

    // Aggregator webhook target (idempotent, signature-verified).
    Route::post('webhooks/paiement/{provider}', [\App\Http\Controllers\PaymentWebhookController::class, 'handle'])
        ->middleware('throttle:webhooks')->name('payments.webhook')->withoutMiddleware(['auth', 'mfa']);
});
