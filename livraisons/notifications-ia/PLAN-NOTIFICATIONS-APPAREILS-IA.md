# MX-CONNECT — Notifications sur l'appareil, tableau de bord des appareils, publication par IA

Demande du fondateur (décembre 2026) :

1. que les utilisateurs du réseau social reçoivent les notifications **sur l'icône installée** sur l'écran ;
2. dans l'**App Center du super-admin**, voir la liste de tous les comptes avec le type d'appareil, l'adresse
   de la dernière connexion, le type de réseau, le sexe, le pays, la ville… dans un tableau de bord
   **filtrable et téléchargeable** ;
3. **connecter Claude ou ChatGPT** à MX-CONNECT Community pour qu'il crée et publie des contenus
   automatiquement **selon un planning**.

Découpage en trois lots, livrés l'un après l'autre (une version du site par lot).

| Lot | Contenu | Version | État |
|---|---|---|---|
| **N1** | Notifications « push » sur le téléphone / l'ordinateur + pastille de l'icône | 2027.01.03 | **livré** |
| **N2** | Tableau de bord « Comptes et appareils » de l'App Center (filtres, export Excel/CSV) | 2027.01.04 | **livré** |
| **N3** | Publication planifiée par IA (Claude, ChatGPT) : planning éditorial, jetons, API, MCP | 2027.01.05 | **livré** (mutuelles ; pages des membres : plus tard) |

---

## N1 — Notifications sur l'appareil (livré, 2027.01.03)

- **Web Push standard** (le même mécanisme que Facebook ou X sur le web) : fonctionne dans Chrome, Edge,
  Firefox, Samsung Internet (Android, Windows, macOS, Linux), dans l'application Android MX-CONNECT
  (0.2.0-beta, délégation TWA) et sur iPhone/iPad **iOS 16.4 ou plus récent une fois MX-CONNECT installé
  sur l'écran d'accueil** (limite d'Apple).
- Aucune bibliothèque ni compte Firebase : le serveur signe ses envois (clés VAPID créées
  automatiquement, clé privée chiffrée avec APP_KEY) et **chiffre chaque message de bout en bout**
  (RFC 8291) : Google, Mozilla, Apple ou Microsoft transportent un contenu qu'ils ne peuvent pas lire.
- Rien n'est demandé sans un clic : bouton « Activer les notifications sur cet appareil » dans
  Paramètres → Notifications sur vos appareils (et proposition discrète en haut de la page Notifications).
- Pastille : nombre de non lues sur l'icône de l'application installée (Windows, macOS, ChromeOS, iOS) ;
  sur Android, le lanceur affiche un point ou un nombre selon le téléphone.
- Un seul message par appareil même si plusieurs notifications arrivent en même temps ; contenu = celui
  de la cloche (jamais de donnée médicale) ; option « Masquer le texte » par appareil (écran verrouillé).
- Interrupteur général : `MX_PUSH_ENABLED=false` dans `.env`.

## N2 — Tableau de bord « Comptes et appareils » (livré, 2027.01.04)

Ce qui sera montré, et d'où viennent les chiffres (aucun chiffre inventé) :

| Colonne | Source | Remarque |
|---|---|---|
| Compte, date d'inscription, statut | `public_accounts` | existe |
| Ville | `public_accounts.city` | déjà saisie par la personne (facultative) |
| **Pays, sexe** | **nouvelles** colonnes facultatives du profil, déclarées par la personne | « Je préfère ne pas le dire » proposé ; jamais déduit |
| Type d'appareil, système, navigateur | agent utilisateur à la connexion (`App\Support\DeviceLabel`, déjà écrit en N1) | indicatif |
| Mode : site web / application installée / application Android | mesure déjà faite par l'App Center | |
| Type de réseau (Wi-Fi, 4G, 3G…) | API « Network Information » du navigateur, **seulement si le navigateur la fournit** (Chrome Android) | « inconnu » sinon (Safari, Firefox) |
| Dernière connexion, adresse IP | enregistrées à chaque connexion | IP visible du super-admin et de l'administrateur sécurité seulement, **effacée après 90 jours** |
| Appareils avec notifications activées | `push_subscriptions` (N1) | |

Filtres (dernière activité, pays, ville, sexe, appareil, système, mode, réseau, notifications, statut) ; export
Excel/CSV journalisé (qui a téléchargé quoi, quand, avec ou sans IP). Accès : super-administrateur, administrateur
ARAILD et administrateur sécurité (ni modérateurs ni analystes) ; adresse IP : super-administrateur et sécurité seulement. **Obligations** : ces données personnelles doivent être annoncées dans la
politique de confidentialité (le modèle 2.0 est encore « À COMPLÉTER ») et respecter la loi camerounaise sur
la protection des données personnelles (à faire valider par un juriste) ; pas de localisation GPS.

## N3 — Publication planifiée par Claude ou ChatGPT (livré, 2027.01.05 — guide : `GUIDE-PUBLICATION-PAR-ASSISTANT.md`)

**Principe : l'IA ne reçoit jamais de mot de passe.** Une page (mutuelle ou page de membre) crée dans son
back-office un **jeton d'API « Publication »** (portée limitée à SA page, révocable, durée choisie) ; l'IA
s'en sert pour déposer des publications **programmées** dans le **planning éditorial** de la page.

- **Planning éditorial** (back-office de la page) : calendrier des publications prévues (date/heure, texte,
  photo), statut *proposée par l'IA → validée → publiée* ; par défaut **une personne valide** chaque
  publication avant sa mise en ligne (réglable : publication directe pour les jetons de confiance).
  La tâche planifiée publie à l'heure prévue (cron toutes les 5 min sur LWS).
- **ChatGPT** : un « GPT personnalisé » avec une **Action** qui lit la description OpenAPI de l'API de
  publication (même mécanisme que l'API des organisations, lot I1) et s'authentifie avec le jeton.
- **Claude** : un **serveur MCP** distant (`/mcp`) exposant des outils `planifier_publication`,
  `lister_planning`, `annuler_publication`, à ajouter comme connecteur personnalisé dans Claude
  (claude.ai, Claude Desktop, Claude Code) avec le jeton.
- **Sans intervention humaine dans la conversation** : une tâche planifiée de Claude (ou un GPT avec
  tâches) peut, chaque semaine, rédiger et déposer les publications de la semaine suivante dans le planning.
- Option : génération par MX-CONNECT lui-même via l'API Anthropic **uniquement si une clé est fournie**
  (jamais simulée).
- Les publications rédigées par une IA portent la mention « Rédigé avec l'aide de l'IA » ; aucune donnée
  médicale ; anti-spam et modération (C3b) s'appliquent comme pour toute publication.
