# MX-CONNECT — Guide de déploiement (hébergement mutualisé LWS)

Version de référence : **2027.01.06**, ZIP cumulatif `mxconnect-maj-20270106.zip`.

Ce guide sert à installer en production **toutes** les livraisons depuis la dernière installation confirmée, puis à vérifier chaque espace. Il remplace les instructions éparses des LISEZMOI. Chaque LISEZMOI reste la référence détaillée de son lot.

---

## 1. Avant de commencer (10 minutes)

1. **Sauvegarde de la base** :
   - panneau LWS → bases de données → exporter `arail2824952_3u2lww` (base centrale) ;
   - exporter aussi la base de TOGETHER si elle a une base dédiée.
2. **Sauvegarde des fichiers** : télécharger `htdocs/mconnect/mxconnect/.env` et le dossier `htdocs/mconnect/mxconnect/storage/app`, qui contient les pièces privées, les sauvegardes et les fichiers des mutuelles.
3. **Fenêtre** : choisir un moment calme. L'installation coupe le site 1 à 3 minutes pendant les migrations.
4. **Jeton d'installation** : noter le `INSTALL_TOKEN` du `.env`. S'il a été vidé par « Terminer », en mettre un nouveau d'au moins 24 caractères.

## 2. Installation

1. Extraire `mxconnect-maj-20270106.zip` **dans `htdocs/mconnect`**, en remplaçant les fichiers existants, y compris `index.php` et `.htaccess`.
   - Ne jamais toucher au `htdocs` principal d'araild.com.
   - Le ZIP ne contient ni `.env`, ni `vendor/`, ni `storage/` : rien n'est écrasé de ce côté.
2. Ouvrir `https://m.araild.com`. À la première visite, `index.php` détecte la nouvelle `VERSION` et :
   - vide les caches ;
   - applique les migrations centrales, puis celles de chaque mutuelle ;
   - relance les conversions en attente.
3. Ouvrir `https://m.araild.com/_installation?token=<INSTALL_TOKEN>`. Tous les contrôles doivent être verts, dont :
   - extensions PHP ;
   - écriture dans `storage` ;
   - envoi de fichiers ;
   - **Notifications push (OpenSSL EC)**.
4. Si une erreur apparaît, le bas de `/_installation` montre les 6 dernières, sans les secrets. Le bouton « Appliquer la mise à jour » relance les migrations.
5. Cliquer sur **Terminer** : le jeton est vidé et `/_installation` renvoie 404.

## 3. Tâche planifiée (indispensable)

Beaucoup de fonctions dépendent du **cron par URL** :
- publication planifiée ;
- notifications push restées en attente ;
- relances et rappels ;
- rapports mensuels ;
- paiements CamPay ;
- commissions ;
- effacement des adresses IP après 90 jours.

- **Adresse** : `https://m.araild.com/_cron?token=<CRON_TOKEN>`.
- **Fréquence recommandée** : **toutes les 5 minutes** (cron LWS, ou cron-job.org si LWS ne le permet pas).
- **Contrôle** : la réponse liste `[schedule:run] OK`.

| Tâche | Rythme | Rôle |
|---|---|---|
| `social:scheduled-posts` | chaque passage | publie les publications programmées et validées |
| `social:push` | chaque passage | notifications push restées en attente |
| `payments:campay-sync` | 5 min | relit les paiements Mobile Money en attente |
| `social:event-reminders`, `reports:monthly`, `partners:commissions` | toutes les heures | rappels d'événements, rapports mensuels, commissions |
| `contributions:sweep-overdue`, `contributions:remind`, `mxconnect:backup`, `mxconnect:sync-offers`, `mxconnect:billing-run`, `social:purge-device-ips` | une fois par jour | retards de cotisation, relances, sauvegardes, offres, facturation SaaS, effacement des IP |

## 4. Réglages du `.env`

Aucun nouveau réglage n'est **obligatoire**. Les réglages facultatifs utiles :

| Clé | Effet | Valeur conseillée |
|---|---|---|
| `MX_PUSH_ENABLED` | arrête toutes les notifications push sans rien désinstaller | absent (activé) |
| `TENANT_DB_MODE` | `manual` sur LWS (tables préfixées créées automatiquement) | `manual` |
| `MX_ANDROID_PACKAGE`, `MX_ANDROID_SHA256` | liaison de l'application Android (aussi réglable dans le super-admin) | voir `android/LISEZMOI.md` |
| `INSTALL_TOKEN`, `CRON_TOKEN` | accès à l'installateur et au cron | ≥ 24 caractères aléatoires, jamais partagés |

Ne **jamais** mettre `CAMPAY_TEST_BASE_URL` en production : cette adresse ne sert qu'à la copie locale, et elle est de toute façon ignorée hors `APP_ENV=local`.

## 5. Actions qui demandent le fondateur (rien n'est simulé)

| Sujet | Où | Pourquoi |
|---|---|---|
| **Documents légaux** (conditions 1.0, confidentialité 2.0) | Super-admin → Application Android → Documents légaux | Ce sont encore des MODÈLES « À COMPLÉTER ». Il faut les compléter (avec un juriste), puis les publier. La confidentialité doit annoncer les appareils et IP (N2), les notifications push (N1) et la publication par assistant (N3). |
| **Contrat partenaire 1.0** | Super-admin → Partenaires → Contrat | Modèle « À COMPLÉTER » : sa publication est refusée tant que le texte n'est pas fini. |
| **Grille de commissions** | Super-admin → Partenaires → Commissions | Aucun taux par défaut : rien n'est calculé sans règle. |
| **CamPay** | Super-admin → Paiements → CamPay | Saisir les identifiants (mode démo, puis réel), puis activer les usages un par un (factures, boosters, versements). |
| **SMTP** | `/_installation` | Indispensable pour les e-mails : rapports mensuels, mots de passe, notifications. |
| **Application Android 0.2.0-beta** | GitHub Actions + `android/LISEZMOI.md` | Ajouter les secrets de signature pour produire l'AAB signé ; empreinte SHA-256 dans le super-admin. |
| **Langues** pt, es, ar, sw, ha | Super-admin → Configuration → Langues | Traductions faites mais « à relire » : activer chaque langue après relecture. |

## 6. Vérifications après installation (30 minutes)

Cocher chaque ligne. En cas d'écart, voir le LISEZMOI du lot indiqué.

**Public et réseau social**
- [ ] `/`, `/communaute`, `/applications`, `/etablissements`, `/aide`, `/partenaires`, `/developpeurs/api` s'ouvrent sans erreur.
- [ ] Connexion d'un membre. Paramètres → Notifications sur vos appareils → **Activer**, puis **notification d'essai** (N1).
- [ ] Paramètres → Profil : pays et sexe facultatifs (N2).

**Mutuelle (mutueltest)**
- [ ] Connexion de l'administrateur avec double authentification ; tableau de bord ; Pilotage ; Fidélisation.
- [ ] Réseau social → **Planning éditorial** : programmer une publication ; créer et révoquer un jeton (N3).
- [ ] Paramètres → Abonnement : état de l'abonnement ; paiement CamPay seulement s'il est activé.

**Super-admin**
- [ ] `/reseau/mutuelles`, Statistiques du réseau, Organisations, Partenaires.
- [ ] App Center → **Comptes et appareils** : filtres, export, journal des téléchargements (N2).

**Établissements de soins, organisations**
- [ ] `/espace-prestataire` : tableau de bord, vérification des droits, factures.
- [ ] `/espace-organisation` : fédération (indicateurs, missions), entreprise (contrats, tableau RH), partenaire (programme, commissions).

**Tâches**
- [ ] Le cron par URL répond `OK`.
- [ ] Une publication programmée 10 minutes plus tard part à l'heure (à quelques minutes près).

## 7. Retour arrière

1. Remettre les fichiers de l'ancienne version : le ZIP précédent, extrait de la même façon.
2. **Base** : les migrations ne suppriment aucune donnée existante, elles ajoutent des tables et des colonnes. L'ancienne version fonctionne donc avec la base à jour : il est rarement nécessaire de la restaurer.
   - **Si l'ancienne version doit reprendre les données exactes d'avant** : réimporter la sauvegarde du § 1.
   - ⚠ **Ce qui est perdu** : tout ce qui a été saisi après l'installation.
3. Vider les caches par `/_installation` → « Appliquer la mise à jour ».

## 8. Copie locale fidèle (équipe technique)

`devtools/copie-lws/` reproduit l'hébergement LWS : Apache, `RewriteBase /`, PHP 8.4, fonctions système désactivées. Voir son LISEZMOI.

Suites à rejouer avant chaque livraison :
- `vendor/bin/pest` (295 tests au 06/01/2027, dont la mesure de charge lancée seulement avec `MX_LOAD_TEST=1`), puis `MX_TEST_STORAGE=prefix vendor/bin/pest` pour les tests en tables préfixées ;
- `php artisan view:cache && php artisan route:cache && php artisan config:cache` doivent réussir. Le test `IntegrationGlobaleTest` les surveille aussi.
