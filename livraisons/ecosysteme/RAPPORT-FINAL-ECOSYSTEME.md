# MX-CONNECT — Rapport final de l'écosystème des 7 produits

Période : du 06/12/2026 (audit, phase 1) au 06/01/2027 (lot I2, VERSION 2027.01.06).
Livrable de référence : `mxconnect-maj-20270106.zip` (cumulatif). Déploiement : `GUIDE-DEPLOIEMENT.md`.

## 1. En une page

- **Un seul écosystème, pas 7 applications.** Les 7 produits partagent :
  - le même code et la même base centrale ;
  - les mêmes règles : isolement des données de chaque mutuelle, aucune donnée médicale hors des espaces habilités, aucun faux chiffre, aucune fonction simulée.
- **Les 7 produits sont utilisables.** Deux réserves seulement, qui dépendent de vos décisions : les cartes géographiques (décision n° 6) et les données médicales du portail prestataire, CIM-10 et examens (décision n° 5).
- **Qualité vérifiée** :
  - 295 tests automatiques Pest : 294 réussis, 1 mesure de charge lancée sur demande (réussie aussi) ;
  - balayage navigateur de tous les espaces : 184 pages et 251 affichages, aucune erreur serveur, aucun débordement horizontal, aucune erreur JavaScript ;
  - mesure de charge sur une mutuelle de 10 000 adhérents : toutes les pages répondent, la plus lente (pilotage de l'année) en 3 secondes environ sur la machine de test.
- **Avant la mise en service publique** :
  - compléter et publier les documents légaux ;
  - activer CamPay en mode réel ;
  - relire les traductions ;
  - installer l'application Android signée.

## 2. Les 7 produits

| Produit | État | Ce qui existe | Lots |
|---|---|---|---|
| **MUTUELLE** | Disponible | Adhérents, cartes QR, formules paramétrables et moteur de prise en charge, cotisations (guichet, annulation 4 yeux, droit d'adhésion, délai de grâce), prestations, accords préalables, pharmacie, hospitalisation, factures des établissements, trésorerie et comptabilité SYSCOHADA (états, clôture), pilotage, fidélisation, vie institutionnelle, renouvellements, contrats collectifs, planning éditorial | Lots 3–14, L1–L6, P1–P5, E1–E2b, A1, N3 |
| **PROVIDER** | Disponible | Espace central multi-mutuelles, vérification des droits (carte, QR, recherche encadrée), déclaration de soins, séjours, pharmacie et ruptures, bordereaux et paiements, messagerie et réclamations, avis, annuaire public, application installable PRO | Portail V2 phases 1–6, P1, P4–P6, C3a |
| **FEDERATION** | Disponible | Espace organisation, affiliation des mutuelles (accord de la mutuelle), indicateurs agrégés avec seuil de confidentialité (10), missions de supervision, rapport mensuel, API | S2, F1–F3, A3, I1 |
| **ENTREPRISE** | Disponible | Contrats collectifs dans la mutuelle choisie, espace RH (demandes d'entrée et de sortie), appels de cotisation groupés, tableau de bord RH, API | E1–E3, I1 |
| **COMMUNITY** | Disponible | Réseau social complet, événements avec inscription, questions fréquentes, annuaire des établissements, modération déléguée et anti-spam, notifications push et pastille de l'icône, publication planifiée par un assistant (Claude, ChatGPT) | C1–C3b, N1, N3 |
| **ANALYTICS** | Disponible, sauf les cartes | Pilotage de chaque mutuelle, fidélisation, statistiques comparées du réseau (médianes, quartiles, estimations expliquées), rapports mensuels par e-mail, tableau des comptes et appareils | A1–A3, N2 |
| **PARTNERS** | Disponible | Candidature et programme, code, lien et QR, contrat versionné, prospects avec consentement, rattachement des mutuelles, commissions sur factures payées (validation 4 yeux), campagnes, relevé, versements CamPay, API | PA1–PA4, CamPay, I1 |

Le socle commun (lots S1 à S4) comprend :
- les rôles du super-admin ;
- les organisations ;
- les modules et abonnements ;
- « Mes espaces » ;
- 7 langues.

## 3. Principes tenus et comment ils sont vérifiés

| Principe | Garde-fou | Vérifié par |
|---|---|---|
| Données isolées par mutuelle | Lecture DANS la mutuelle (`$mutual->run()`) ; tables préfixées testées | Suites rejouées en mode « tables préfixées » |
| Un espace n'entre jamais dans un autre | Gardes séparées (membre, réseau, établissement, organisation) | `CloisonnementSecuriteTest` (12 combinaisons) |
| Droits sur chaque page | Sources uniques : `TenantAccess`, `NetworkAccess`, `ProviderAccess`, `OrganizationAccess`, `OrganizationApi`, `PageApi`. Une route non classée est refusée. | Tests de couverture et `IntegrationGlobaleTest` |
| Aucune donnée médicale hors habilitation | Capacité `donnees-sante`, journal des consultations, notifications et API sans santé | Tests de chaque lot |
| La plateforme ne détient pas les fonds des mutuelles | Cotisations toujours au guichet de la mutuelle. CamPay seulement pour les ventes d'ARAILD. | `PaiementCamPayTest` |
| Pas de faux chiffre ni de fonction simulée | Chiffres comptés en base, seuils de confidentialité, estimations nommées comme telles | Tests de calcul « à la main » |
| Sécurité | En-têtes (CSP, X-Frame-Options…), exceptions CSRF limitées, connexions limitées, jetons d'API en empreinte | `CloisonnementSecuriteTest` |

## 4. Tests et mesures du lot I2

### 4.1 Tests automatiques
- **Suite complète : 294 tests réussis, 94 739 vérifications, 0 échec** (5 min 40 s). Le 295e test, la mesure de charge, est ignoré par défaut et lancé sur demande (§ 4.3).
- **Rejoués en mode « tables préfixées »** (comme sur LWS) : les tests du lot et un échantillon de tests des mutuelles (19 tests, 444 vérifications, 0 échec), en plus des rejeux faits à chaque lot.
- **Nouveaux tests du lot** :
  - `IntegrationGlobaleTest` (5) : compilation de toutes les vues Blade (plus de 380), syntaxe de tout le code PHP, noms de routes uniques, tâches planifiées liées à des commandes existantes, routes des API et de l'espace organisation toutes classées, icônes des menus des quatre espaces ;
  - `CloisonnementSecuriteTest` (3) : matrice 4 × 4 des espaces (12 refus), jetons d'organisation et de page non interchangeables, en-têtes de sécurité, exceptions CSRF limitées à 3 adresses, connexions toutes limitées et compteur par espace ;
  - `ChargeVolumineuseTest` (1, sur demande).

### 4.2 Balayage navigateur de tous les espaces
Copie fidèle du site LWS (Apache, PHP 8.4, MariaDB 11.8), Chromium. Un script se connecte à chaque espace avec un vrai compte (double authentification comprise), relève **tous les liens de ses menus** et ouvre chaque page.

| Espace | Pages | Affichages | Erreurs serveur | Débordements | Erreurs JavaScript |
|---|---|---|---|---|---|
| Public (accueil, communauté, applications, partenaires, développeurs, annuaire, aide…) | 14 | 28 | 0 | 0 | 0 |
| Membre du réseau social | 52 | 60 | 0 | 0 | 0 |
| Super-admin | 34 | 42 | 0 | 0 | 0 |
| Administrateur de mutuelle | 51 | 59 | 0 | 0 | 0 |
| Établissement de soins | 10 | 18 | 0 | 0 | 0 |
| Fédération | 7 | 14 | 0 | 0 | 0 |
| Entreprise | 6 | 12 | 0 | 0 | 0 |
| Partenaire | 10 | 18 | 0 | 0 | 0 |
| **Total** | **184** | **251** | **0** | **0** | **0** |

- Largeurs : 1366 px pour toutes les pages ; 360 px en plus pour les 8 premières pages de chaque espace et pour les pages publiques.
- Aucune page refusée (403/404) dans les menus : chaque lien affiché mène à une page autorisée.
- Défaut trouvé par le balayage et corrigé : l'icône des entrées « Contrats collectifs » et « Catalogue des formules » du back-office ne s'affichait pas (icône absente du gabarit). Un test vérifie désormais toutes les icônes des menus des quatre espaces.
- Comptes d'essai (établissement, fédération, entreprise, partenaire) créés pour le balayage puis supprimés.

### 4.3 Mesure de charge
Test `ChargeVolumineuseTest`, lancé sur demande (`MX_LOAD_TEST=1`) dans la base de TEST, jamais dans la base du site. Il crée une mutuelle de **10 000 adhérents** (5 % suspendus), **240 000 échéances** mensuelles (2025–2026) et **204 000 paiements**, mesure les services et les pages, puis **supprime toutes ces données** (vérifié : 0 ligne restante).

Machine de mesure : copie locale (4 processeurs, 16 Go, MariaDB 11.8 dans Docker). **Ce ne sont pas des mesures LWS.**

| Mesure (10 000 adhérents) | Tables préfixées (comme LWS) | Base dédiée |
|---|---|---|
| Chargement des données | 6,9 s | 7,0 s |
| Service de pilotage (année entière) | 2,9 s | 2,9 s |
| Service de fidélisation | 1,7 s | 1,7 s |
| Page Adhérents | 0,05 s | 0,07 s |
| Recherche d'un adhérent | 0,02 s | 0,03 s |
| Page Cotisations | 0,8 s | 0,8 s |
| Page Pilotage | 3,0 s | 2,9 s |
| Page Fidélisation | 1,6 s | 1,5 s |
| Page Renouvellements | 1,1 s | 1,1 s |

Toutes les pages répondent 200. Mémoire maximale du processus de test : 205 Mo (chargement des 240 000 lignes compris ; une page seule en demande beaucoup moins, non mesurée à part).

Lecture :
- les écrans du quotidien (adhérents, recherche, cotisations) restent rapides ;
- le pilotage et la fidélisation d'une année entière demandent 2 à 3 secondes ici ; **sur l'hébergement mutualisé, comptez plusieurs fois plus**. À vérifier après installation avec la première grosse mutuelle. Si une page dépasse 10 secondes, la piste est une mise en cache des indicateurs (déjà faite pour les statistiques du réseau et les tableaux des organisations) ;
- au-delà de 10 000 adhérents par mutuelle : non mesuré.

### 4.4 Défaut corrigé pendant ce lot
Les connexions du super-admin, du personnel des mutuelles, des établissements et des organisations partageaient **un seul compteur de 5 essais par minute et par adresse IP**, tous espaces confondus. Plusieurs personnes d'un même bureau ou d'un même cybercafé pouvaient donc se bloquer entre elles.

Le nouveau limiteur, nommé, compte **par espace** :
- 5 essais par minute pour une même adresse e-mail et une même IP ;
- 30 essais par minute pour une même IP.

Le test `CloisonnementSecuriteTest` le vérifie.

## 5. Décisions qui restent au fondateur

| N° | Sujet | Effet tant qu'elle n'est pas prise |
|---|---|---|
| 5 | Données médicales du portail prestataire (CIM-10, résultats d'examens) | Non développées : séjours et soins sans diagnostic |
| 6 | Liste officielle régions/départements/communes ; composition et prix des offres | Pas de cartes ; tarifs « sur devis » si aucun plan |
| — | Rôle exact de FENAMUSCAM | Aucun effet technique : la fédération est un compte comme les autres |
| — | Documents légaux (conditions 1.0, confidentialité 2.0, contrat partenaire 1.0) | Modèles « À COMPLÉTER » non publiés : à compléter avec un juriste |
| — | Grille de commissions des partenaires | Aucune commission calculée sans règle (aucun taux inventé) |
| — | Relecteurs des 6 langues | Langues actives seulement après relecture |

## 6. Limites connues (honnêtes)

- **Jamais vérifié en réel**, car les services sont injoignables depuis l'environnement de développement : CamPay, la réception des notifications push par Google/Apple/Mozilla, les connecteurs Claude et ChatGPT. Les trois sont vérifiés par de vrais appels HTTP sur la copie locale et par des implémentations de référence. Ils sont à essayer après installation.
- **Application Android 0.2.0-beta** : compilée en CI, avec contrôle lint, mais jamais installée sur un téléphone.
- **Pas d'authentification unique (SSO)** entre les espaces. « Mes espaces » relie les comptes sans les fusionner (décision n° 4).
- **Publication planifiée** : mutuelles seulement ; les pages créées par les membres pourront suivre.
- **Volumes au-delà de la mesure** : non mesurés. Voir l'hébergement réel au § 4.3.

## 7. Suites recommandées

1. **Installation et essais réels** (§ 6 du guide de déploiement) : push, CamPay en mode démo, connecteur Claude ou ChatGPT, APK.
2. **Documents légaux complétés et publiés**, puis activation des langues relues.
3. **Décision n° 6** (géographie, offres), puis cartes dans ANALYTICS.
4. **Si le volume grandit** : passage au VPS (Redis, files d'attente, Reverb), déjà préparé dans `deploy/`.
