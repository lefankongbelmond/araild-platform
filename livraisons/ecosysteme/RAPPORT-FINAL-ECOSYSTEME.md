# MX-CONNECT — Rapport final de l'écosystème des 7 produits

Période : du 06/12/2026 (audit, phase 1) au 06/01/2027 (lot I2, VERSION 2027.01.06).
Livrable de référence : `mxconnect-maj-20270106.zip` (cumulatif). Déploiement : `GUIDE-DEPLOIEMENT.md`.

## 1. En une page

- **Un seul écosystème, pas 7 applications.** Les 7 produits partagent :
  - le même code et la même base centrale ;
  - les mêmes règles : isolement des données de chaque mutuelle, aucune donnée médicale hors des espaces habilités, aucun faux chiffre, aucune fonction simulée.
- **Les 7 produits sont utilisables.** Deux réserves seulement, qui dépendent de vos décisions : les cartes géographiques (décision n° 6) et les données médicales du portail prestataire, CIM-10 et examens (décision n° 5).
- **Qualité vérifiée** :
  - {{PEST}} ;
  - balayage navigateur de tous les espaces : {{SWEEP}} ;
  - mesure de charge sur une mutuelle de 10 000 adhérents : {{LOAD}}.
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
{{PEST_DETAIL}}

### 4.2 Balayage navigateur de tous les espaces
{{SWEEP_DETAIL}}

### 4.3 Mesure de charge
{{LOAD_DETAIL}}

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
