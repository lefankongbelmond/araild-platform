# MX-CONNECT — Espace prestataire central : documentation technique

Portail prestataire V2, phase 2. Version **2026.11.16**.
Décision du fondateur : **espace central** (option B de l'audit). Chaque personne a un seul compte et un rôle dans son établissement ; un établissement travaille avec plusieurs mutuelles.

## 1. Architecture

```
m.araild.com/espace-prestataire  (garde « provider », base CENTRALE)
  ├─ comptes, établissements, rattachements, documents, index des affiliations
  ├─ tableau de bord : lecture DANS chaque mutuelle, une à la fois ($mutual->run())
  └─ « Ouvrir » → jeton à usage unique (60 s)
        ↓
<mutuelle>.m.araild.com/prestataire/entree/{jeton}  (contexte tenant)
  └─ ouvre la session « web » du compte Prestataire de soins de la personne dans cette mutuelle
     → portail existant (vérifier, déclarer, factures) inchangé, filtré par les droits de l'établissement
```

**Principes respectés**
- **Isolation des mutuelles** : aucune donnée d'adhérent ni de soins en base centrale. Les lectures se font mutuelle par mutuelle, dans `run()`. Jamais de requête d'une mutuelle sur les tables d'une autre.
- **Pas de second système d'authentification incompatible** :
  - la garde `provider` suit le même modèle que les gardes `network` et `member` (session Laravel, mots de passe hachés, TOTP Google2FA) ;
  - dans la mutuelle, la session reste celle de la garde `web` existante.
- **Un acteur réel par saisie** : à la 1re entrée, la mutuelle reçoit un compte `users` au nom de la personne, avec `provider_account_id`, le rôle `provider` et `care_provider_id`. Ainsi :
  - `rights_checks.user_id`, `prestations.captured_by` et le contrôle « 4 yeux » fonctionnent sans changement ;
  - la mutuelle peut désactiver ce compte dans « Équipe et rôles ».
- **Ce compte de mutuelle ne s'ouvre jamais par mot de passe** :
  - mot de passe aléatoire de 48 caractères ;
  - `AuthController::login` le refuse et renvoie vers l'espace prestataire ;
  - adresse technique `espace-prestataire-{compte}-{établissement}@prestataires.mx-connect.invalid`.
- **Double authentification** : obligatoire dans l'espace central. Elle est considérée comme faite à l'entrée dans la mutuelle (`mfa_passed`). La clé de session centrale `provider_mfa_passed` est propre à l'espace prestataire et n'est jamais partagée avec le super-admin.

## 2. Schéma (migrations additives, aucune donnée supprimée)

### Centrale `2026_11_16_000100_create_provider_space_tables`

| Table / colonnes | Rôle |
|---|---|
| `care_providers` + `registration_status` (approved/pending), `approval_number`, `approval_expires_on`, `specialties` (json), `address`, `latitude`, `longitude`, `phone2`, `email`, `opening_hours` (json), `bank_details` (**chiffré**, `encrypted:array`, exclu de l'audit), `manager_name` | Fiche de l'établissement |
| `provider_accounts` (email unique, `password`, `mfa_secret` chiffré, `mfa_enabled`, `must_change_password`, `active`, `last_login_at`) | Personnes (garde `provider`) |
| `provider_memberships` (compte, établissement, `role`, `job_title`, `permissions` json `{grant,deny}`, `active`) — unique (compte, établissement) | Rôle dans l'établissement |
| `provider_documents` (type, titre, référence, dates, `mutual_id`, `path` disque privé, taille ; SoftDeletes) | Agréments, conventions, pièces |
| `provider_affiliations` (établissement, mutuelle, `status` requested/approved/suspended/rejected/withdrawn, message, `decision_note`, `history`) — unique (établissement, mutuelle) | Demandes d'affiliation et index des conventions |
| `provider_handoffs` (`token_hash` sha256 unique, cible, `expires_at`, `used_at`, IP) | Jetons d'entrée à usage unique |
| `provider_password_reset_tokens` | « Mot de passe oublié » (broker `provider_accounts`) |

### Chaque mutuelle `tenant/2026_11_16_000100_provider_space_links`
- `users.provider_account_id`
- `provider_conventions` : `signed_on`, `transmission_days`, `payment_days`, `billing_terms`, `history` (json)
- Remplissage de l'index central `provider_affiliations` pour les conventions existantes : `approved` si la convention est active, `suspended` sinon.

**La convention dans la base de la mutuelle fait foi.** L'index central est tenu à jour par `ProviderSpaceService::syncFromConvention` à chaque création, modification ou suspension, et à chaque acceptation d'une demande.

## 3. Droits

### 3.1 Établissement — `App\Support\ProviderAccess` (source unique)
- `ROLES` : admin, doctor, nurse, midwife, pharmacist, lab_tech, cashier, billing, manager.
- `PERMISSIONS` : rights.verify, care.declare, claims.view, invoices.view, invoices.bill, finance.view, conventions.view, affiliation.request, profile.edit, bank.edit, documents.manage, staff.manage.
- Droits effectifs = droits du rôle + `grant` − `deny`. `staff.manage` reste lié au rôle Administrateur (`ROLE_BOUND`).
- `ROUTES` : droit exigé par chaque route `pro.*`. Une route non classée est refusée. Un test vérifie que chaque route de l'espace a une règle.
- Middleware `ProviderSpaceGuard`, dans cet ordre :
  1. compte actif ;
  2. mot de passe provisoire ;
  3. double authentification (activation, puis code) ;
  4. établissement en cours (session `provider_membership`) ;
  5. droit de la route.
- Vues : `@droit('perm')` ou `ProviderAccess::allowed()`.

### 3.2 Dans le portail de chaque mutuelle
`TenantAccess::can()` exige en plus, pour un compte rattaché, le droit de l'établissement (`ProviderSpaceService::PORTAL_ROUTE_PERMS`) :

| Routes du portail | Droit exigé |
|---|---|
| `portal.index`, `portal.verify` | rights.verify |
| `portal.declare*` | care.declare |
| `portal.claims` | claims.view |
| `portal.invoices`, `portal.invoices.document` | invoices.view |
| `portal.invoices.store`, `portal.invoices.document.store` | invoices.bill |

`TenantAccountGuard` ferme la session si la personne ou son rattachement est désactivé dans l'établissement. Les droits sont relus une fois par requête.

## 4. Routes

### Centrales (`central.only`, préfixe `espace-prestataire`, noms `pro.*`)
- **Invité** : `login`, `login.store`, `register`, `register.store`, `forgot`, `forgot.send`, `reset`, `reset.update`.
- **Connecté** : `logout`, `password`, `password.update`, `mfa.enroll`, `mfa.confirm`, `mfa.challenge`, `mfa.verify`.
- **Espace** (`ProviderSpaceGuard`) :
  - `dashboard`, `switch` ;
  - `go/{verify|claims|invoices}`, `open/{target}/{mutual}` ;
  - `mutuals`, `mutuals.show`, `affiliations.store`, `affiliations.withdraw` ;
  - `profile`, `profile.update`, `bank.update` ;
  - `staff`, `staff.store`, `staff.update`, `staff.reset` ;
  - `documents`, `documents.store`, `documents.download`, `documents.destroy` ;
  - `settings`, `settings.update`, `settings.password`.

### Mutuelle
- `GET prestataire/entree/{jeton}` → `portal.entry` : hors authentification, 20 essais par minute.
- `providers.access` : ouvrir l'accès du responsable.
- `providers.affiliations.approve` et `providers.affiliations.reject` : couverts par la règle `providers.*`, réservée à l'administrateur.

## 5. Jeton d'entrée
- 64 caractères aléatoires. Seule l'empreinte sha256 est stockée.
- Valable 60 s, lié à une mutuelle et à un établissement.
- Consommé de façon atomique (`UPDATE … WHERE used_at IS NULL AND expires_at > NOW()`).
- Contrôles à l'entrée :
  - compte et rattachement actifs, droit de la destination ;
  - établissement actif ;
  - convention présente dans la mutuelle ;
  - compte de la mutuelle actif.
- Toute session déjà ouverte sur le sous-domaine est fermée d'abord. Puis `session()->regenerate()`, et redirection immédiate pour que le jeton ne reste pas dans l'historique.
- Refus : page 403 avec le motif et un lien « Retour à l'espace prestataire ».

## 6. Tableau de bord — `ProviderDashboardService`
Pour chaque mutuelle conventionnée et non suspendue, lecture dans `run()`, mise en cache 120 s par établissement et par mutuelle.

**Indicateurs**
- **Patients** : adhérents distincts dont les droits ont été vérifiés avec succès (`rights_checks`).
- **Prises en charge** : par statut (`captured` et `controlled` = en attente).
- **Consultations** : actes dont la catégorie contient « consult », ou dont le libellé commence par « consultation ».
- **Factures** : acceptées = `processed` + `prepared` + `paid` ; payées = `paid`, avec `decided_at` posé par le trésorier.
- **Délai moyen** : de la demande au paiement enregistré.
- **Taux de rejet** : rejetées / (acceptées + rejetées).

**Montants**
- Groupés **par code devise**, sans aucune conversion.
- « À facturer » suit la règle du portail : une prise en charge déjà facturée, même rejetée, ne se refacture pas avant la phase 5.

**Alertes** : chaque alerte part d'une donnée réelle, sans seuil ni délai inventé.
- Côté mutuelle : convention suspendue, échue ou à échéance dans 60 jours ; factures en retard (seulement si `payment_days` est fixé) ; rejets sur 30 jours ; paiements sur 14 jours.
- Côté central : établissement en attente ; agrément ou documents qui expirent dans 60 jours ; convention acceptée ou demande refusée sur 30 jours.

Une mutuelle injoignable est signalée sans bloquer les autres.

## 7. Sécurité
- **Documents** :
  - vrai PDF (`%PDF-`), 5 Mo au plus, disque privé `local`, dossier `provider-documents/{établissement}` ;
  - téléchargement forcé avec `CSP: sandbox`, `no-store` et `nosniff` ;
  - servis seulement à l'établissement propriétaire.
- **Coordonnées bancaires** : chiffrées avec APP_KEY, exclues du journal d'audit (seul le fait est journalisé), visibles seulement avec le droit `bank.edit`.
- **Notes internes de la convention** : jamais montrées à l'établissement. Seuls ces champs sont transmis : n°, signature, dates, délais, contact, conditions de facturation.
- **Journal d'audit** : les modèles de l'espace sont auditables, et la garde `provider` est ajoutée au résolveur d'utilisateur de l'audit.
- **Limites d'essais** : connexion 5 par minute, inscription 5 par 10 minutes, ouverture du portail 30 par minute, entrée 20 par minute.

## 8. Tests
`tests/Feature/PortailV2Phase2Test.php` contient 9 tests, joués dans une vraie base de mutuelle et en mode tables préfixées (`MX_TEST_STORAGE=prefix`) :
1. inscription d'un établissement, refus motivé puis acceptation, création de la convention ;
2. mot de passe provisoire, double authentification, cloisonnement des routes par droit, compte désactivé ;
3. entrée par jeton, saisie attribuée à la personne, connexion par mot de passe refusée, droits du caissier ;
4. jeton expiré ou réutilisé, droit retiré, rattachement désactivé, accès coupé par la mutuelle ;
5. personnel : mot de passe provisoire, droits ajoutés et retirés, dernier administrateur, réinitialisation, personne rattachée à deux établissements ;
6. tableau de bord sur données réelles (montants, facture en retard, paiement réel, médecin sans montants) ;
7. accès du responsable ouvert par la mutuelle, notes internes privées, coordonnées bancaires chiffrées ;
8. documents (faux PDF refusé, en-têtes, autre établissement : 404) ;
9. couverture des droits des routes.

## 9. Limites connues de la phase 2
- Les soins se saisissent toujours dans le portail de chaque mutuelle. Viendront plus tard :
  - recherche et vérification multi-mutuelles depuis l'espace central (phase 3) ;
  - tarifs propres à l'établissement (phase 4) ;
  - factures à lignes, bordereaux et renvoi après rejet (phase 5) ;
  - messagerie et notifications (phase 6) ;
  - rendez-vous, mode hors ligne et rapports exportables (phase 7).
- Les inscriptions en ligne ne sont pas encore modérées par le super-admin. Seule l'acceptation par une mutuelle reconnaît un établissement.
- Pas de géolocalisation automatique : la politique de sécurité bloque `geolocation`, les coordonnées GPS se saisissent à la main.
- Les anciens comptes « Prestataire de soins » par mutuelle restent en place. Aucune fusion automatique avec l'espace central.

---

# Phase 3 — Identification et vérification des droits (version 2026.11.17)

## 10. Côté mutuelle (portail `/prestataire`)

### 10.1 Identification
`App\Services\Tenant\BeneficiaryLookupService` :
- **`identify()`** : code adhérent, ou QR signé (`DigitalCardService::verifyToken`, qui exige la bonne mutuelle et une signature valide).
- **`search()`** : recherche encadrée.
  - Mode **nom** : nom + date de naissance **complète**, prénom en début de mot facultatif. Couvre `members` et `dependents`.
  - Mode **téléphone** : 8 derniers chiffres + année de naissance. Couvre `members` uniquement.
  - Au plus **5 résultats** ; au-delà, rien n'est affiché et la personne doit préciser.
  - Code de carte masqué (`•••••777`).
  - Journal `beneficiary_searches` : utilisateur, établissement, critères, nombre de résultats.
  - Limiteur nommé `portal-search` : 10 par minute, compteur propre.
- **`pick()`** : choix d'un résultat par jeton chiffré (`Crypt`), lié à l'utilisateur, à l'établissement et à 15 minutes. Impossible de vérifier un adhérent en devinant son identifiant.

### 10.2 Statut des droits — `App\Support\RightsStatus`
Le statut est dérivé des motifs de `RightsVerificationService`, qui reste la source unique des contrôles :

| Statut | Conditions |
|---|---|
| `unknown` | code ou carte inconnus, ou carte falsifiée |
| `expired` | adhérent sorti ou radié, ayant droit retiré, aucune garantie en cours |
| `suspended` | adhérent suspendu, cotisations en retard |
| `pending` | adhésion saisie non validée, période d'observation |
| `network` | établissement hors réseau de la garantie |
| `active` | aucun motif bloquant |

Un ayant droit retiré ajoute le motif `dependent_removed`.

### 10.3 Situation et estimation — `App\Services\Tenant\CoverageService`
- **`situation()`** :
  - garantie et fin de validité de la version, taux de couverture, ticket modérateur ;
  - cotisations : retard (échéances `overdue`, ou `to_pay` échues) et dernière échéance réglée (hors droit d'adhésion) ;
  - plafonds avec reste annuel (même calcul que la déclaration : parts validées et en attente réservées) ;
  - exclusions, réseau.
- **`lastCheck()`** : vérification précédente du même bénéficiaire par le même établissement.
- **`history()`** : prises en charge de **cet établissement uniquement** sur 12 mois (10 au plus). Affiché seulement si la route `portal.claims` est autorisée.
- **`estimate()`** : rien n'est enregistré.
  - S'appuie sur `ClaimAssessmentService::detail()`, ajouté : même calcul que `assess()`, avec la part théorique et le reste du plafond avant les soins. `assess()` est inchangé.
  - Acte exclu : tout le montant est non couvert.
  - Comparaison au tarif conventionnel (`act_types.tariff_minor`), affichée seulement si la mutuelle l'a fixé.

### 10.4 Signal anti-fraude
`FraudDetectionService`, règle 5 : montant déclaré supérieur au tarif conventionnel → alerte `financial / watch / above_tariff`. C'est un **signal à examiner**, jamais une correction ni un refus.

### 10.5 Routes
| Route | Méthode et chemin | Limite | Droit d'établissement |
|---|---|---|---|
| `portal.search` | `POST prestataire/rechercher` | `portal-search` | rights.verify |
| `portal.pick` | `POST prestataire/rechercher/choix` | 30 par minute | rights.verify |
| `portal.estimate` | `POST prestataire/estimer/{check}` | 30 par minute | rights.verify |

Toutes sont couvertes par la règle `portal.*` de `TenantAccess`. La caméra est autorisée sur ces pages pour la lecture du QR.

### 10.6 Migration TENANT `2026_11_17_000100_portal_identification`
- `rights_checks.dependent_id` et `rights_checks.method` (code, qr, search) ;
- table `beneficiary_searches` ;
- **resynchronisation** de l'index central `provider_affiliations` depuis `provider_conventions`. Elle corrige un défaut de la 2026.11.16 : une convention créée par la mutuelle était indexée « suspendue », car la valeur par défaut `active` n'était pas relue. `syncFromConvention` relit désormais la valeur en base, et `ProviderController::store` passe `active => true`.

## 11. Côté espace central
- `POST espace-prestataire/rechercher` (`pro.lookup`, droit `rights.verify`, limiteur `provider-lookup` à 20 par minute) → `ProviderSpaceService::lookup()` :
  - un **QR** désigne sa mutuelle (jeton `mutuelle.adhérent.signature`) ;
  - un **code** est cherché dans chaque mutuelle **conventionnée en place**, une à la fois avec `run()`, en testant seulement son existence.
- **Résultat** :
  - une seule mutuelle → jeton d'entrée avec `payload` (le code), puis le portail s'ouvre avec le code pré-rempli (session `portal_prefill`). La vérification est faite et journalisée **dans la mutuelle** ;
  - plusieurs mutuelles → l'utilisateur choisit ;
  - aucune → « Bénéficiaire non identifié ».
- **Journal central** `provider_lookups` : empreinte sha256 du code (jamais le code en clair), nombre et liste des mutuelles trouvées, IP.
- **Migration centrale** `2026_11_17_000100_add_provider_lookups` : `provider_handoffs.payload`, table `provider_lookups`.
- La recherche par nom ou téléphone reste **dans chaque mutuelle**. Elle n'est jamais faite à travers toutes les mutuelles.

## 12. Tests de la phase 3
`tests/Feature/PortailV2Phase3Test.php` contient 5 tests. Les aides de l'espace prestataire ont été déplacées dans `tests/Pest.php`.
1. Les 6 statuts, l'identité, la situation et la vérification précédente.
2. Recherche :
   - deux critères exigés ;
   - ayant droit trouvé, code masqué ;
   - choix protégé (autre utilisateur ou jeton falsifié : 410) ;
   - téléphone + année, ayant droit retiré, aucun résultat ;
   - journal.
3. Estimation : taux, plafond restant, part non couverte, acte exclu, tarif dépassé, rien d'enregistré, historique limité à l'établissement.
4. Signal « montant supérieur au tarif ».
5. Recherche centrale :
   - code → portail pré-rempli ;
   - QR → mutuelle lue dans le jeton ;
   - carte inconnue → non identifié, journal par empreinte ;
   - agent de facturation refusé.

## 13. Limites de la phase 3
- Aucune photo d'adhérent n'est enregistrée dans MX-CONNECT : rien ne s'affiche (pas de photo fictive).
- Pas de recherche par pièce d'identité : `members.id_document` est chiffré, pour la détection des doublons seulement.
- Les ayants droit n'ont pas de numéro propre : on les trouve par la carte de l'adhérent ou par nom + date de naissance.
- La part patient reste « total − part mutuelle ». Le ticket modérateur est affiché, mais n'est pas appliqué séparément, comme dans le calcul des déclarations.

---

# Phase 6 (partie 1), VERSION 2026.11.25 : avis des mutuelles aux établissements

## 14. Fonctionnement

- **Émission** : `App\Support\ProviderNotifier::notify($careProviderId, $kind, $title, $body, $target, $permission)`.
  - Elle est appelée DANS la mutuelle (contexte tenant) au moment de la décision.
  - Elle écrit dans la table CENTRALE `provider_notifications`, préfixée du nom de la mutuelle.
  - Un échec d'écriture est consigné et n'empêche jamais la décision.

| Décision de la mutuelle | Où | `kind` | Droit d'établissement | Destination |
|---|---|---|---|---|
| Prise en charge validée | `PrestationController::validatePrestation` | `claim_validated` | `claims.view` | Prises en charge |
| Prise en charge rejetée (avec le motif) | `PrestationController::reject` | `claim_rejected` | `claims.view` | Prises en charge |
| Facture payée | `ClaimSettlementController::payInvoice` | `invoice_paid` | `invoices.view` | Factures |
| Facture rejetée (avec le motif) | `InvoiceRegisterController::reject` | `invoice_rejected` | `invoices.view` | Factures |
| Accord préalable accordé ou refusé | `PreauthorizationService::decide` | `preauth_approved` / `preauth_rejected` | `claims.view` | Accords préalables |
| Affiliation acceptée | `ProviderController::approveAffiliation` | `affiliation_approved` | `conventions.view` | Mes mutuelles |
| Affiliation refusée (avec le motif) | `ProviderController::rejectAffiliation` | `affiliation_rejected` | `affiliation.request` | Mes mutuelles |

- **Contenu** : numéro, code adhérent, date des soins, montants dans la devise de la mutuelle, motif de la mutuelle. **Jamais de donnée médicale** : ni l'acte, ni le diagnostic, ni l'information clinique d'un accord préalable. Un test le vérifie.
- **Lecture** : `pro.notifications` (`/espace-prestataire/avis`), entrée « Avis des mutuelles » du menu, et cloche avec le nombre de non-lus dans l'en-tête.
  - `ProviderNotifier::visibleFor($membership)` ne garde que les avis de l'établissement en cours dont le droit est accordé à la personne. Par exemple, un médecin ne voit pas les paiements.
  - Un autre établissement ne voit jamais ces avis.
  - La visite de la page marque les avis comme lus **pour cette personne** (`provider_memberships.notifications_seen_id`).
- **Bouton d'un avis** : il ouvre la destination dans le portail de la mutuelle par le jeton d'entrée habituel (`pro.open`). La nouvelle cible `preauth` mène à `portal.preauth`, avec le droit `claims.view`.

**Migration CENTRALE** `2026_11_25_000100_create_provider_notifications` :
- table `provider_notifications` ;
- colonne `provider_memberships.notifications_seen_id`.

**Tests** : `tests/Feature/AvisPrestataireTest.php` (2). Ils couvrent les 7 décisions, le contenu sans donnée médicale, le filtrage par droit et par établissement, et la lecture propre à chaque personne.

**Langue des avis (multilingue M4, 2026-12-03)** :
- La mutuelle passe le titre et le texte sous forme traduisible : `Msg::of('Prise en charge n° :id validée', ['id' => …])`, ou une liste de `Msg` dont les morceaux sont joints par « · ». Une valeur peut elle-même être un `Msg` (`Msg::of('n° :id', …)`) ou `['__' => 'Libellé']`.
- `ProviderNotifier::notify` enregistre le texte français dans `title`/`body` et la forme traduisible, avec le nom de la mutuelle, dans la colonne JSON `i18n`.
- L'écran « Avis des mutuelles » affiche `displayTitle()`/`displayBody()` : chaque personne de l'établissement lit l'avis dans **sa** langue. Un avis antérieur, sans `i18n`, s'affiche tel qu'il a été enregistré.
- Migration CENTRALE `2026_12_03_000100_add_i18n_to_provider_notifications` (colonne `i18n`, nullable). Test : `tests/Feature/MultilinguePrestataireTest.php`.

**Reste de la phase 6** :
- messagerie par dossier entre le prestataire et la mutuelle ;
- tableau des signaux ;
- envoi par e-mail ou SMS des avis.

Aujourd'hui, les avis sont visibles dans l'espace seulement.


# Phase 5, VERSION 2026.11.26 : facturation et paiements

## 15. Modèle

Tout se passe dans la base de **chaque mutuelle**. La migration TENANT `2026_11_26_000100_provider_billing` est additive :
- `provider_invoice_lines` : une ligne par prestation facturée (`prestation_id`, `care_claim_id`, `care_date`, `amount_minor` = part de la mutuelle au moment de l'envoi, `status` pending/accepted/rejected, `decision_note`, `decided_by`, `decided_at`) ;
- `invoice_events` : historique d'une facture (`sent`, `document`, `checked`, `rejected`, `paid`), avec l'agent, le montant et une note ;
- `provider_invoices` : `kind` (claim = une prise en charge, batch = bordereau), `reference` (BOR-AAAA-NNNNN, numéro = id), `billed_minor` (montant demandé), `checked_by`/`checked_at`, `payment_reference`, `paid_on`, `payment_mode`.

Le bordereau **est** la facture (`kind = batch`) : pas de table `invoice_batches` séparée, contrairement au plan initial. `amount_minor` devient le montant **validé** (somme des lignes acceptées) au contrôle ; `billed_minor` garde le montant demandé.

Les anciennes factures, **sans ligne**, gardent leur fonctionnement : elles se paient directement. `ProviderInvoice::hasLines()` les distingue.

## 16. Service `App\Services\Tenant\ProviderBillingService`

| Méthode | Rôle |
|---|---|
| `billable($providerId)` | Prestations facturables : `validated`, part mutuelle > 0, absentes de toute ligne active (`pending`/`accepted` sur une facture non rejetée), hors prises en charge couvertes par une ancienne facture sans ligne non rejetée. Une ligne rejetée libère la prestation (renvoi). |
| `submit(...)` | Transaction ; `lockForUpdate` des prestations, puis nouvelle lecture de `billable` : deux envois simultanés ne facturent jamais deux fois la même prestation. Crée la facture, ses lignes, l'événement `sent`, la pièce PDF (refusée = rien n'est enregistré). |
| `decideLines(...)` | Jamais par la personne qui a saisi la facture. Verrou sur la facture ; ligne acceptée seulement si la prestation est toujours validée ; ligne rejetée seulement avec un motif (≥ 5 caractères). Plus aucune ligne en attente → `processed` (montant = lignes acceptées) ou `rejected` (aucune). Avis `invoice_checked` ou `invoice_rejected`, sans motif ni acte. |
| `reject(...)` | Rejet de toute la facture : lignes actives rejetées (redeviennent facturables). |
| `payBlocker()` / `pay(...)` | Facture à lignes : payable seulement une fois `processed`. Paiement : mode (virement, Mobile Money, espèces), **référence obligatoire**, date ni future, ni dans un exercice clôturé, ni sur une journée arrêtée ; jamais par la personne qui a saisi ou contrôlé. Transaction + verrou ; `TreasuryMovement` outflow `provider_invoice` daté du paiement, `linked_reference` = BOR-… ; événement `paid` ; avis `invoice_paid` avec la référence. |

Les refus métier sont des `AccountingRefusal` (message affiché tel quel).

## 17. Écrans et routes

**Portail (rôle provider)** :
- `portal.invoices` : prestations à facturer (cases à cocher, mention « Renvoi » et motif précédent) et liste des factures ;
- `portal.invoices.batch` (POST `prestataire/factures/bordereau`, droit d'établissement `invoices.bill`) ;
- `portal.invoices.show` (détail imprimable = bordereau, `invoices.view`) ;
- `portal.invoices.export` (CSV des lignes, `invoices.view`) ;
- l'ancien `portal.invoices.store` (une prise en charge) passe par le même service.

**Mutuelle** (`TenantAccess`) :
- `invoices.index` : onglets « À contrôler » (factures à lignes non contrôlées), « Validées, à payer » (dont les anciennes factures sans ligne), « Payées », « Rejetées » ; onglet par défaut selon ce que la personne a à faire ;
- `invoices.show` [A, C, B, T, U] : lignes, historique, paiement. L'acte n'est affiché qu'avec `capacite.donnees-sante` ;
- `invoices.lines.decide` [A, C] : une ligne, ou « accepter toutes les lignes en attente » ;
- `invoices.pay` [T] ;
- `invoices.document` [A, C, B, D], journalisé par `HealthAccessLog` ;
- `invoices.export` : `?lignes=1` donne une ligne par prestation, **sans l'acte**.
- Ancienne route `claims.invoice.pay` : même service (référence obligatoire). La fiche du recours renvoie désormais vers le détail de la facture.
- `claims.invoice.create` (facture saisie par la mutuelle) crée une facture à lignes, contrôlée par une autre personne.

`TestDataResetService` : `provider_invoice_lines` et `invoice_events` sont classées RESET.

## 18. Tests

`tests/Feature/FacturationPrestataireTest.php` (4 tests), qui passent aussi en tables préfixées :
- bordereau de 3 lignes, refus d'une seconde facturation (bordereau ou ancien bouton) ;
- droits : auditeur et trésorier ne contrôlent pas ; paiement refusé avant contrôle ;
- rejet partiel motivé, validation au montant accepté, avis sans acte, renvoi de la ligne rejetée ;
- paiement : référence obligatoire, date future refusée, une seule fois, mouvement de trésorerie, avis avec la référence ;
- rejet de toute la facture puis nouvel envoi ;
- facture saisie par la mutuelle (« 4 yeux »), exports CSV (registre sans l'acte, portail limité à l'établissement).

Cinq tests antérieurs ont été adaptés au nouveau circuit : contrôle des lignes avant paiement, et référence du paiement.

## 19. Limites de la phase 5

- **Pas de paiement partiel** d'une facture validée : elle est payée en une fois.
- **Pas d'annulation d'un paiement enregistré** : à corriger en comptabilité (extourne) si une erreur survient.
- **Ancienne facture sans ligne** couvrant une prise en charge : les prestations de cette prise en charge validées plus tard ne sont pas facturables en ligne tant que la facture n'est pas rejetée.
- **PDF du bordereau** : par l'impression du navigateur, pas côté serveur.
- **Bordereau** : 200 prestations au plus par envoi.

---

# Écosystème, phase 3, lot P1 (VERSION 2026.12.10) : messagerie par dossier et réclamation sur facture

## 20. Modèle et règles

- Tables de la **mutuelle** (migration TENANT `2026_12_10_000100_case_threads`, classées RESET pour la réinitialisation de la mutuelle test) :
  - `case_threads` : un fil par dossier.
    - Liens : `care_provider_id`, `subject_type` (`invoice` aujourd'hui), `subject_id`.
    - Nature : `kind` = `message` (question) ou `dispute` (réclamation, avec `category` et `disputed_minor`).
    - Suivi : `status`, `decision_note`, `decided_by` et `decided_at` ; `provider_unread` et `mutual_unread` pour les non-lus.
    - Référence `FIL-AAAA-NNNNN`.
  - `case_messages` : les messages du fil.
    - `side` = `provider`, `mutual` ou `system`.
    - Une phrase `system` est enregistrée en français et traduite à l'affichage (`CaseMessage::SYSTEM`).
- Service `App\Services\Tenant\CaseThreadService` :
  - `open` : par l'établissement, sur SA facture. Pour une réclamation : motif obligatoire, montant contesté positif et au plus égal au montant de la facture, **une seule réclamation en cours par facture** (vérifiée sous verrou de la facture) ;
  - `reply` : des deux côtés, fil en cours seulement ;
  - `decide` : **par la mutuelle** (A, C), refus motivé (5 caractères au moins), une seule fois ;
  - `withdraw` : par l'établissement ;
  - `close` : la mutuelle clôt un fil « message » ; une réclamation se termine par une décision.
- **Une décision ne modifie jamais la facture.** Les corrections (rejet de ligne, paiement) se font avec les outils existants de la facture.
- **Avis à l'établissement** (`ProviderNotifier`, cible `cases`, droit `invoices.view`) : à chaque réponse et à chaque décision.
  - L'avis ne contient que la référence du fil et celle de la facture, jamais le texte des messages : aucun risque de donnée médicale.
  - Aucun avis n'est envoyé quand l'établissement écrit lui-même.
- **Cloisonnement** : un établissement ne voit et n'écrit que sur les fils de ses factures (404 sinon).
- La messagerie reste ouverte même si la convention est suspendue : contester doit rester possible.

## 21. Écrans, routes et droits

| Côté | Route | Droit |
|---|---|---|
| Établissement | `portal.cases` (`/prestataire/messages`), `portal.cases.show` | `invoices.view` |
| Établissement | `portal.cases.store` (`/prestataire/factures/{id}/messages`), `portal.cases.reply`, `portal.cases.withdraw` | `invoices.bill` |
| Mutuelle | `cases.index` (`/factures-prestataires/messages`), `cases.show` | A, C, B, T, U |
| Mutuelle | `cases.reply`, `cases.close` | A, C, B, T |
| Mutuelle | `cases.decide` | A, C |

- **Menus** : « Messages et réclamations » (portail) et « Messages des établissements » (Facturation et finances).
- **Factures** :
  - la fiche d'une facture affiche ses fils ;
  - côté établissement, elle propose le formulaire « Poser une question / Faire une réclamation » ;
  - le registre des factures affiche le nombre de messages non lus.
- **Module** : les routes `cases.*` appartiennent au module « Prestations et tiers payant » (`ProductCatalog`).
- **Lecture** : l'auditeur lit les fils sans les marquer comme lus.

## 22. Tests

`MessagerieDossierTest` (3, vraie base de mutuelle) :
- **Échange simple** :
  - l'auditeur lit sans répondre et sans marquer comme lu ;
  - réponse du gestionnaire, puis avis à l'établissement sans le texte ;
  - le fil passe en lu à l'ouverture, puis la mutuelle le clôt et plus aucune écriture n'est possible.
- **Réclamation** :
  - refus sans motif ou avec un montant supérieur à la facture ; une seule réclamation en cours ;
  - le gestionnaire ne peut pas décider ; refus sans motif bloqué ; une réclamation ne se clôt pas ;
  - refus motivé, facture inchangée, avis envoyé ;
  - nouvelle réclamation possible ensuite, puis retrait.
- **Cloisonnement** entre deux établissements (404 en lecture et en écriture).

## 23. Hospitalisation et séjour (écosystème, phase 3, lot P4 — 13/12/2026)

Migration TENANT `2026_12_13_000100_hospital_stays` (ajouts seulement) :

- table `hospital_stays` : `reference` `SEJ-AAAA-NNNNN`, `care_provider_id`, `member_id`, `dependent_id`, `kind` full|day, `admitted_on`, `discharged_on`, `status` open|discharged|cancelled, `emergency`, `cancel_note`, `source`, `opened_by`, `closed_by` ; classée **RESET** dans `TestDataResetService` ;
- colonne `prestations.hospital_stay_id` (nullable, indexée).

**Aucune donnée médicale** : ni diagnostic, ni motif, ni service.

Service `App\Services\Tenant\HospitalStayService` (refus = `AccountingRefusal`) :

| Méthode | Règle |
|---|---|
| `open` | Entrée ni future ni à plus de 30 jours (portail) ; UN séjour en cours par personne et par établissement (verrou sur l'adhérent) |
| `discharge` | Séjour en cours ; sortie ≥ entrée, pas future, pas avant un soin déjà déclaré ; hospitalisation de jour : sortie = jour d'entrée |
| `cancel` | Séjour en cours sans soin non rejeté ; motif ≥ 5 caractères ; jamais supprimé |
| `attachProblem` | Soin rattachable : séjour non annulé, même personne, même établissement, date entre l'entrée et la sortie (ou aujourd'hui) ; portail : au plus 30 jours après la sortie |
| `overlaps` | Autres séjours non annulés de la même personne dans un AUTRE établissement, aux dates qui se chevauchent : signal montré à la mutuelle seulement |

**Plafond « par séjour »** :

- **Défaut A9 corrigé.** Ancien calcul (`ClaimAssessmentService`) : un plafond `per_stay` déduit désormais les parts mutuelle déjà accordées ou réservées (`captured`, `controlled`, `validated`) sur le même séjour, filtrées par acte si le plafond est propre à un acte. Les soins sans séjour gardent le comportement d'origine (plafond entier).
- **Moteur** (`CoverageEngine`) : nouvelle portée `CoverageLimit::SCOPES['stay']`. La consommation porte sur les soins du même séjour (`hospital_stay_id`). Sans séjour, rien n'est consommé : chaque prise en charge compte comme un séjour à part.
- **Transmission.** `ClaimCaptureService::capture` reçoit `hospital_stay_id` ; il le passe au calcul (`assess(..., $stayId)` ou `evaluate(..., ['hospital_stay_id' => …])`) et l'enregistre sur la prestation.

**Portail** (`ProviderPortalController`, droits d'établissement dans `PORTAL_ROUTE_PERMS`) :

- `portal.stays` (`/prestataire/sejours`) et `portal.stays.show` : claims.view ;
- `portal.stays.create` et `.store` (`/prestataire/sejours/ouvrir/{check}`, depuis une vérification positive de moins de 12 h), `.declare` (`/prestataire/sejours/{id}/soins`), `.discharge`, `.cancel` : care.declare.

La déclaration simple et les soins d'un séjour partagent `declareCare()` : double saisie probable → confirmation ; droits refusés → rien n'est enregistré. Un séjour d'un autre établissement → 404.

**Mutuelle** (`Tenant\HospitalStayController`) :

| Route | URL | Droit |
|---|---|---|
| `stays.index`, `stays.show` | `/hospitalisations` | A, C, B, D (une hospitalisation est une donnée de santé ; consultation tracée par `HealthAccessLog`) |
| `stays.discharge`, `stays.cancel` | idem | A, B (corrections) |

Module `benefits` (`stays.`). Menus : « Hospitalisations » dans Gestion des adhérents (mutuelle) et dans le portail.

**Tests** : `tests/Feature/HospitalisationSejourTest.php` (3) :

- parcours du portail : refus d'une entrée future, un séjour en cours seulement, soin daté avant l'entrée refusé ;
- plafond par séjour : 12 000 puis 8 000 sur 20 000 ; hors séjour, plafond entier ;
- sortie : refusée avant l'entrée ou avant un soin, acceptée ensuite ;
- cloisonnement entre établissements ;
- moteur : portée `stay` (20 000 puis 10 000 sur 30 000, hors séjour 20 000) et hospitalisation de jour ;
- côté mutuelle : chevauchement signalé à la mutuelle seulement, droits (trésorier et auditeur refusés), annulation motivée, sortie par le gestionnaire.

## 24. Ruptures de stock (écosystème, phase 3, lot P5 — 14/12/2026)

Migration TENANT `2026_12_14_000100_stock_outages` (table nouvelle, classée **RESET**) : `care_provider_id`, `medicine_id`, `started_on`, `expected_on`, `ended_on`, `status` open|resolved, `note` (≤ 200 caractères, information pratique, jamais médicale), `declared_by`, `resolved_by`.

Service `App\Services\Tenant\StockOutageService` (refus = `AccountingRefusal`) :

| Méthode | Règle |
|---|---|
| `declare` | Médicament de la liste de la mutuelle ; début ni futur ni à plus de 30 jours ; retour prévu ≥ début ; UNE rupture en cours par établissement et par médicament (verrou sur le médicament) |
| `updateExpected` | Rupture en cours ; retour prévu ≥ début (ou vide) |
| `resolve` | Rupture en cours ; retour en stock ≥ début, pas futur |
| `wasOut($provider, $medicine, $date)` | Le médicament était-il déclaré en rupture par cet établissement à cette date ? |
| `openByMedicine` | Ruptures en cours groupées par médicament, nombre d'établissements, nombre de pharmacies conventionnées ACTIVES (registre central, type `pharmacy`) |

**Signal** : `PharmacyService::dispense` lève `dispensed_during_stockout` (catégorie financier, niveau « à surveiller ») quand une pharmacie délivre un médicament qu'elle a elle-même déclaré en rupture à cette date. C'est un signal à examiner, jamais un blocage. Libellé `mxconnect.alert.code_dispensed_during_stockout` (fr, en).

**Routes** :

- portail : `portal.stock` (`/prestataire/ruptures`), `.store`, `.expected` (`/{id}/retour-prevu`), `.resolve` (`/{id}/fin`) → droit d'établissement care.declare (`PORTAL_ROUTE_PERMS`) ; une rupture d'un autre établissement → 404 ;
- mutuelle : `stock.index` (`/ruptures-de-stock`, onglets en cours et historique) → A, C, B, D, U (aucune donnée de santé). Module `benefits` (`stock.`). Menus « Ruptures de stock ».

**Tests** : `tests/Feature/RupturesStockTest.php` (2) :

- déclaration : début futur ou à plus de 30 jours refusé, retour prévu antérieur refusé, une seule rupture en cours ;
- « retour prévu dépassé » ;
- vue mutuelle par médicament : 2 établissements, « sur 1 pharmacie » ;
- cloisonnement entre établissements ;
- retour prévu modifié ; fin refusée avant le début, puis acceptée une seule fois ; historique ;
- droits : l'auditeur consulte, le trésorier est refusé ;
- signal lors d'une délivrance pendant la rupture, jamais pour un autre médicament ni après la fin.
