# Espace organisation — documentation technique (phase 4, lot F1, VERSION 2026.12.16)

## 1. Principe
Espace CENTRAL (`https://m.araild.com/espace-organisation`, routes `org.*`) pour les organisations de type `federation` et `employer` (table `organizations`, lot S2). Les organisations `partner` n'ont pas d'espace (MX-CONNECT PARTNERS, phase 6). Décision n° 4 : comptes PROPRES à l'espace, pas de fusion avec les autres comptes ; « Mes espaces » sert de sélecteur.

## 2. Données (migration centrale `2026_12_16_000100_create_organization_space`)
- `organization_accounts` : personne (prénom, nom, e-mail unique, téléphone, mot de passe, `mfa_secret` chiffré, `mfa_enabled`, `must_change_password`, `active`, `locale`, `last_login_at`).
- `organization_memberships` : rattachement compte ↔ organisation (`role`, `active`, `history` JSON), unique par couple.
- `organization_password_reset_tokens` : jetons « mot de passe oublié » (broker `organization_accounts`).
- Modèles `App\Models\Organization\OrganizationAccount` (garde `org`) et `OrganizationMembership`.

## 3. Droits : source unique `App\Support\OrganizationAccess`
- `ROLES[type]` : fédération `admin`, `analyst`, `supervisor` ; entreprise `admin`, `hr`, `viewer`. `admin` gère l'équipe.
- `ROUTES[route][type]` = `'*'` ou liste de rôles. **Route protégée non classée = refusée** (test de couverture dans les deux sens : `EspaceOrganisationTest`).
- `canRoute($route, $membership)`, `can($route)`, `current()`, `roleLabel()`.

## 4. Garde `OrganizationSpaceGuard`
Ordre : compte actif → `must_change_password` → `mfa_enabled` → `org_mfa_passed` (clé de session propre) → rattachements actifs d'organisations ACTIVES de type federation/employer (sinon page `organization.none`, 403) → organisation en cours (`org_membership` en session) → droit de la route. Partage `$orgMembership`, `$orgMemberships`, `$orgAccount` aux vues.

## 5. Comptes : `App\Services\Organization\OrganizationAccountService`
- `add($org, $data, $by)` : sous verrou, compte créé si l'e-mail est inconnu (mot de passe provisoire renvoyé une fois, `must_change_password`), sinon simple rattachement ; refus si déjà rattaché ou rôle inconnu.
- `changeRole`, `toggle` : le dernier administrateur actif est protégé.
- `resetPassword($m, $byOrganization)`, `resetMfa($m, $byOrganization)` : par l'administrateur d'une organisation, REFUSÉ si le compte appartient aussi à une autre organisation (sinon prise de contrôle possible : rattacher le compte d'autrui puis le réinitialiser). Le super-admin peut toujours.
- Refus = `App\Services\OrganizationRefusal`.

## 6. Écrans
- Invité : connexion, mot de passe oublié, réinitialisation. Pas d'inscription libre.
- Connecté : mot de passe provisoire, double authentification (TOTP, même moteur que les autres espaces), tableau de bord, `org.mutuals` (fédération : liens `federation_member` actifs ou demandés, nom/localisation/statut seulement), `org.team*`, `org.settings*`, `org.switch`.
- Super-admin : fiche de l'organisation, section « Accès à l'espace organisation » : `network.organizations.access.store` / `.toggle` / `.reset` (règle `network.organizations.*` = super_admin, araild_admin), traces `access_added` / `access_reset` dans `organizations.history`.
- Gabarit `components/layouts/organization` (copie de l'espace prestataire, sans PWA).

## 7. Intégrations
- `bootstrap/app.php` : invités `org.*` → `org.login` ; connectés sur une page invitée → `org.dashboard`.
- `SetLocale` : routes `org.*` → préférence du compte `org` ; `LanguageController` l'enregistre.
- « Mes espaces » : `SpaceService::openSessions` (kind `organization`), `linkOpenSession`, `openUrl` ; `AccountLink::KINDS['organization']` ; `/se-connecter` : carte « Fédération ou entreprise ».
- Libellés des rôles dans `TranslatableLabels::extra()`.

## 8. Indicateurs du réseau (lot F2, VERSION 2026.12.17)
- Routes `org.indicators` (`/espace-organisation/indicateurs?annee=AAAA`) et `org.indicators.export` (`?format=csv`, sinon .xlsx via `App\Support\SimpleXlsx`, repli CSV si l'extension zip manque) : fédération, tous les rôles. Menu « Indicateurs du réseau ».
- `App\Services\Organization\FederationIndicatorsService::build($org, $year)` : mutuelles dont le lien `federation_member` est `active` ; pour chacune, `PilotageService::build(1er janvier, aujourd'hui ou 31/12, [])` exécuté DANS la mutuelle (`$mutual->run()`), mêmes définitions que son tableau de pilotage. Seuls des totaux sortent : adhérents couverts (actifs + suspendus), bénéficiaires, en attente ; cotisations attendues / réglées sur la période / encaissées / arriérés ; prestations validées, en attente, facturé, pris en charge, tickets modérateurs ; évolution mensuelle. Rien sur les formules, garanties, prestataires, pharmacie, plafonds ni adhérents.
- **Seuil `THRESHOLD = 10`** adhérents couverts : en dessous, ligne `state = masked`, aucun chiffre, et EXCLUE des totaux (pas de déduction par soustraction). Mutuelle illisible : `state = error`, exclue, `report()`.
- Totaux : effectifs additionnés ; montants **par devise** (`by_currency[currency_id]`), jamais additionnés entre devises ni convertis. Taux = `rate(num, den)` (une décimale, null si dénominateur nul) : recouvrement = réglé sur échéances de la période ÷ attendu ; sinistralité = pris en charge ÷ encaissé.
- Cache fichier 300 s, clé `org.fed.{id}.{année}` (`forget()`), années = courante et deux précédentes.
- Transparence : la page « Affiliations » de la mutuelle explique ce que la fédération voit et le seuil.
- Tests `IndicateursFederationTest` (2).

## 9. Missions de supervision (lot F3, VERSION 2026.12.18)
- Tables CENTRALES (migration `2026_12_18_000100_create_supervision_missions`) : `supervision_missions` (réf. `MIS-AAAA-NNNN`, organisation, mutuelle, thème, objet, période prévue, `status` open|closed|cancelled, `report`, `cancel_note`, `federation_unread`/`mutual_unread`, `history`), `supervision_recommendations` (numéro par mission, priorité low|normal|high, échéance, `status` open|in_progress|done_declared|closed|cancelled, réponse de la mutuelle, `review_note`, `history`), `supervision_messages` (`side` federation|mutual|system ; phrases système stockées en français, traduites par `displayBody()` ; pièce PDF : chemin, nom, taille, sha256).
- `App\Services\SupervisionService` (refus = `OrganizationRefusal`) : `open` (fédération active + lien `federation_member` ACTIF, numéro sous verrou), `message` (texte et/ou PDF `%PDF-` ≤ 10 Mo sur le disque CENTRAL `org_private` = `storage/app/private-organizations`, absent de `tenancy.filesystem.disks` donc lisible des deux côtés), `recommend`, `respond` (mutuelle : in_progress|done_declared, réponse ≥ 5), `review` (fédération : close seulement après done_declared, reopen motivé, cancel motivé), `close` (rapport ≥ 20, refusé s'il reste une recommandation en attente), `cancel` (motif, possible même affiliation terminée), `blocker()` (mission non en cours, fédération suspendue ou affiliation terminée = lecture seule), `markRead`, `download` (sandbox, no-store).
- Fédération : `Organization\MissionController`, routes `org.missions*` (lecture et pièces : tous les rôles de la fédération ; écriture : admin, superviseur) ; missions toujours filtrées sur l'organisation en cours (404).
- Mutuelle : `Tenant\SupervisionController`, routes `supervision.index/show/file` [A,C,U], `supervision.reply/respond` [A,C] (`/missions-federation`) ; missions toujours filtrées sur `tenant('id')` (404) ; l'auditeur ne remet pas les non-lus à zéro ; menu « Vie de la mutuelle → Missions de la fédération ».
- Vues communes `resources/views/supervision/_header`, `_recommendations`, `_thread`.
- Tests `MissionsSupervisionTest` (2).

## 10. Contrats collectifs (lot E1, VERSION 2026.12.19)
- Lien central `organization_mutual_links.kind = employer_client` (« Entreprise partenaire ») : `OrganizationService::requestAffiliation` accepte désormais une ENTREPRISE (kind déduit du type ; partenaire commercial refusé) ; même circuit que la fédération (proposition par le super-admin, accord de la mutuelle dans Affiliations). Les écrans fédération filtrent toujours `kind = federation_member`.
- Tables TENANT (migration `2026_12_19_000100_collective_contracts`, classées RESET) : `collective_contracts` (`CC-AAAA-NNN`, organisation centrale + lien, nom de l'employeur figé, formule, `employer_share_percent` 0–100, début/fin, `status` active|suspended|ended, contact RH, notes, `history`) et `collective_contract_members` (adhérent, matricule, `joined_on`, `left_on`, `status` active|left, motif).
- `App\Services\Tenant\CollectiveContractService` (refus `AccountingRefusal`) : `create` (partenariat en vigueur + entreprise active), `update` (part patronale tracée), `setStatus`, `attach` (adhérent existant non sorti, souscription VALIDÉE à la formule en vigueur à la date, un seul contrat actif par adhérent sous verrou, matricule unique parmi les actifs, date ≥ début), `import` CSV (≤ 500 lignes, ligne par ligne), `detach`, `split` (cotisation de la souscription en vigueur × % = part patronale, reste = part salariale), `activeFor` (fiche adhérent).
- Routes `collective.*` (`/contrats-collectifs`) : lecture/export A/E/C/T/U/K ; store/update/status A ; attach/import/detach A/E. Menu « Gestion des adhérents ».
- Tests `ContratsCollectifsTest` (2) ; `OrganisationsAffiliationsTest` adapté (une entreprise peut désormais être rattachée).

## 11. Espace RH de l'entreprise (lot E2a, VERSION 2026.12.20)
- Table TENANT `collective_requests` (migration `2026_12_20_000100_collective_requests`, classée RESET) : `kind` add|remove, `payload` JSON (identité déclarée par l'entreprise pour un ajout : matricule, nom, prénom, naissance, sexe, téléphone), `collective_contract_member_id` (retrait), `effective_on`, `note`, `status` pending|applied|rejected|withdrawn, `decision_note`, `requested_by_name`/`requested_by_account` (compte central de l'organisation), `decided_by`/`decided_at`.
- `CollectiveContractService` : `request` (contrat en vigueur ; ajout refusé si matricule actif ou ajout déjà en attente ; retrait : salarié actif, une seule demande en attente, date ≥ entrée), `withdrawRequest` (UPDATE atomique), `decideRequest` (transaction + verrou ; ajout appliqué = `attach` avec le code adhérent saisi par la mutuelle — l'adhérent et sa souscription sont créés par les écrans habituels ; retrait appliqué = `detach` ; refus motivé ≥ 5), `coverageStatus` (covered | suspended | not_covered, SANS motif : adhérent sorti/radié ou sans souscription en vigueur → non couvert ; adhérent suspendu ou échéance au-delà du délai de grâce `ArrearsPolicy::suspending` → suspendu).
- Central : `App\Services\Organization\EmployerSpaceService` (lien `employer_client` ACTIF exigé sinon 404 ; lecture DANS la mutuelle via `run()`, jamais de code adhérent ni de donnée de santé en sortie ; erreur d'une mutuelle → liste `errors` + `report()`), `Organization\EmployerController`. Routes `org.contracts` / `org.contracts.show` (`/espace-organisation/contrats/{mutual}/{contract}`) = entreprise tous rôles ; `org.contracts.request` / `org.contracts.withdraw` = entreprise admin/hr. Mutuelle : `collective.requests.decide` [A, E], panneau « Demandes de l'entreprise » sur la fiche du contrat, badge sur la liste.
- Piège corrigé pendant le lot : `Mutual::...->get(['id','name'])` produit un modèle PARTIEL dont `run()` ne trouve plus la configuration de la base (aucune ligne lue, sans erreur) → toujours charger le modèle complet avant `run()`.
- Tests `EspaceRhEntrepriseTest` (2).

## 12. Appels de cotisation groupés (lot E2b, VERSION 2026.12.21)
- Tables TENANT (migration `2026_12_21_000100_collective_calls`, classées RESET) : `collective_calls` (`APG-AAAA-NNNNN`, contrat, `period_from/period_to`, `scope` full|employer, `pay_by`, `called_minor` figé, `status` issued|cancelled — « partiel » et « réglé » sont CALCULÉS, `note`, `cancel_note`, `history`), `collective_call_lines` (salarié, adhérent, `schedule_id`, matricule, libellé et date de l'échéance, `called_minor`, parts employeur/salarié figées), `collective_call_payments` (montant, date, mode bank|mobile_money|cash, référence obligatoire, `collection_refs` = encaissements créés).
- `App\Services\Tenant\CollectiveCallService` : `issue` (contrat verrouillé, salariés actifs, échéances non soldées hors droit d'adhésion dont la date tombe dans la période ≤ 12 mois, jamais dans deux appels non annulés ; `full` = reste dû, `employer` = min(reste, % × échéance)) ; `state` (réglé RELU dans les `contribution_payments` non annulés dont la `collection_ref` appartient à l'appel → l'annulation « 4 yeux » d'un encaissement rouvre la ligne) ; `recordPayment` (verrou de l'appel, montant ≤ reste réglable = ligne restante plafonnée au reste de l'échéance, répartition la plus ancienne d'abord via `ContributionCollectionService::collect` limité à l'échéance : un encaissement ENC-… par salarié et par échéance, reçu, mouvement de trésorerie, mêmes contrôles de date/exercice/arrêté ; tout ou rien) ; `cancel` (aucun réglé, motif ≥ 5).
- Mutuelle : `CollectiveCallController`, routes `collective.calls.show/export` [A,E,C,T,U,K], `store` [A,T,K], `pay` [T,K], `cancel` [A,T] ; panneau « Appels de cotisation à l'employeur » sur la fiche du contrat, page `tenant/collective/call`.
- Entreprise : `EmployerSpaceService::call` (lu DANS la mutuelle, sans code adhérent ; CSV commun `CollectiveCallController::csv($withCode = false)`), routes `org.contracts.call` / `org.contracts.call.export` (entreprise, tous rôles), vue `organization/contracts/call`.
- Tests `AppelCotisationGroupeTest` (2).

## 13. Tableau de bord RH de l'entreprise (lot E3, VERSION 2026.12.22) — phase 4 terminée
- `App\Services\Organization\EmployerIndicatorsService::build($org, $year)` : liens `employer_client` EN VIGUEUR, modèle `Mutual` COMPLET, lecture DANS chaque mutuelle (`run()`) des seules données déjà montrées à l'entreprise : contrats (actifs/suspendus/terminés), salariés des contrats non terminés et `coverageStatus` (couvert / suspendu / non couvert, sans motif), entrées et sorties de l'année, parts par échéance (`split`), demandes (en attente ; appliquées/refusées dans l'année), appels NON annulés dont la période commence dans l'année (`CollectiveCallService::state` : appelé, réglé, reste, retard = `pay_by` dépassée et reste > 0) et mois d'échéance des lignes. AUCUNE donnée de santé (ni prestations ni consommation). Montants `by_currency`, jamais additionnés entre devises ; mutuelle illisible → `state=error` + `report()`. Cache 120 s `org.hr.{id}.{année}` ; années courante + 2 (autre valeur → année en cours).
- `Organization\HrIndicatorsController` : routes `org.hr` (`/espace-organisation/tableau-rh`) et `org.hr.export` (xlsx `SimpleXlsx` 3 feuilles Synthèse / Par mutuelle / Par mois ; `?format=csv`, repli CSV) = entreprise, tous rôles ; menu « Tableau de bord RH ». Tableau de bord de l'espace (entreprise) : 4 chiffres clés de l'année (couverts, couverture suspendue, demandes en attente, appels en retard).
- Tests `TableauDeBordRhTest` (2).

## 14. Programme partenaire (phase 6, lot PA1, VERSION 2026.12.30)
- Tables CENTRALES (migration `2026_12_30_000100_create_partner_program`) : `partner_applications` (candidatures publiques : contact, structure, `kind` individual|company|association|other, statut new|approved|rejected, `decision_note`, `decided_by_name`, `decided_at`, `organization_id`), `partner_profiles` (un par organisation partenaire, `code` unique `MX` + 6 caractères sans O/I/0/1, statut active|paused, `history`), `partner_visits` (compteur par organisation et par JOUR, unique), `partner_leads` (demande de démonstration → organisation, `demo_request_id` unique).
- `App\Services\Partner\PartnerProgramService` : `apply`, `approve` (transaction + verrou : organisation `type=partner`, premier accès admin via `OrganizationAccountService::add`, code), `reject` (motif ≥ 5, une seule décision ; refus = `OrganizationRefusal`), `enable` (idempotent, organisation partenaire seulement), `setStatus`, `profileForCode` (code actif d'une organisation active), `capture` (cookie `mx_ref` 90 jours, premier code valide gardé ; cookie `mx_ref_day` → une visite par navigateur et par jour ; aucune IP), `attachDemo` (`insertOrIgnore`), `stats`, `leads` (date, état, tranche d'adhérents — JAMAIS nom, e-mail, téléphone, organisation).
- Middleware `CaptureReferral` (ajouté au groupe `web`, après la réponse, GET avec `?ref` sur un domaine central ; une erreur est reportée sans gêner le visiteur). `HomeController::demo` rattache la demande au code du cookie.
- Public : `PartnerProgramController`, routes `partners.program` (`/partenaires`) et `partners.apply` (POST, limiteur nommé `partner-apply` 5/h par adresse, piège à robots `website`, consentement). Lien « Devenir partenaire » dans le pied de page de l'accueil ; carte « Fédération, entreprise ou partenaire » sur `/se-connecter`.
- Super-admin : `Network\PartnerController`, routes `network.partners.*` (`/reseau/partenaires` ; règle `NetworkAccess` S/A/COM ; menu Commercial « Partenaires ») : candidatures par état, acceptation (mot de passe provisoire affiché une fois), refus motivé, activation du code d'une organisation partenaire existante, suspension/réactivation ; demandes de démo marquées « Apportée par le partenaire … ».
- Espace organisation : `Organization::SPACE_TYPES` = federation, employer, partner ; `OrganizationAccess::ROLES['partner']` = admin (Responsable du partenariat), agent (Agent commercial) ; route `org.partner` (`/espace-organisation/programme`, `Organization\PartnerSpaceController`, tous rôles partenaire) : code, lien, QR (`QrCode::size(200)`), visites, demandes ; tableau de bord : 2 chiffres clés. Le résumé mensuel par e-mail reste réservé aux fédérations et entreprises.
- Tests `ProgrammePartenaireTest` (2).

## 15. Suite
Phase 6 : PA2 (contrat et prospects), PA3 (commissions sur factures payées), PA4 (campagnes et rapports).
