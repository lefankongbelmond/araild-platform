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

## 8. Suite (phase 4)
F2 tableau de bord agrégé de la fédération (seuil de confidentialité), F3 missions de supervision, E1–E3 entreprise (contrat collectif dans la mutuelle, espace RH, tableau de bord RH).
