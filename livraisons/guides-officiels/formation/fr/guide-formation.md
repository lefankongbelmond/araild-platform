<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du guide de formation des administrateurs |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce guide

Ce guide sert à **former les administrateurs** qui mettront MX-CONNECT en service et le feront vivre : d'abord les administrateurs d'une **mutuelle**, puis, en modules complémentaires, les responsables d'un **établissement de soins** et d'une **organisation** (fédération, entreprise, partenaire).

Il s'adresse à deux lecteurs :

- le **formateur**, qui prépare l'environnement, anime les séances et valide les acquis ;
- le **stagiaire**, qui suit les exercices pas à pas.

Ce guide **ne répète pas** les procédures : chaque exercice renvoie à la fiche du guide de produit qui la décrit (par exemple « Livret 2, fiche C2 »). Gardez les livrets à portée de main pendant la formation.

Il décrit la version **2027.01.11** de l'application.

::: {custom-style="Attention"}
**Attention —** toute la formation se fait dans une **mutuelle de test**, avec des **données fictives**. N'utilisez jamais les données d'un adhérent réel, ni pendant les exercices ni pour « faire plus vrai ».
:::

# Partie 1 — Présentation de la formation

## 1.1 Objectifs

À la fin de la formation, l'administrateur d'une mutuelle sait :

1. se connecter en sécurité (double authentification) et expliquer les règles de sécurité à son équipe ;
2. paramétrer sa mutuelle : identité, équipe et rôles, antennes, actes, formules, prestataires conventionnés, règle de suspension ;
3. appliquer le **contrôle « 4 yeux »** : savoir qui saisit, qui valide, qui paie ;
4. conduire les circuits courants : adhésion, souscription, encaissement, prise en charge, facture d'un établissement ;
5. tenir la trésorerie et la comptabilité au quotidien : comptabiliser, arrêter la caisse, lire les états ;
6. piloter : tableau de bord, fidélisation, rapports, journal d'audit ;
7. ouvrir la mutuelle à ses adhérents et à ses partenaires : portail « Mon adhésion », réseau social, affiliations ;
8. passer de la formation à la production sans emporter de données fictives.

## 1.2 Public et prérequis

| Public | Prérequis |
|---|---|
| Administrateurs d'une mutuelle (direction, gérant, responsable administratif) | Savoir utiliser un navigateur web ; connaître les règles de la mutuelle (statuts, règlement intérieur, formules) |
| Responsables appelés à valider (contrôleur, trésorier) | Idem ; connaissance de base de la comptabilité pour le module 7 |
| Formateur | Avoir suivi la formation, pratiqué dans une mutuelle de test, lu les 4 livrets MUTUELLE et le guide général |

Chaque stagiaire apporte un **téléphone** avec une **application d'authentification** installée (Google Authenticator, Microsoft Authenticator ou équivalent).

## 1.3 Méthode

Chaque module suit le même déroulé :

1. **Objectifs** annoncés par le formateur ;
2. **Démonstration** au vidéoprojecteur, sur la mutuelle de test ;
3. **Exercices** réalisés par les stagiaires, en groupes de trois ;
4. **Points de vigilance** : erreurs fréquentes et messages de l'application ;
5. **Validation** : le formateur vérifie le résultat attendu de chaque exercice.

Les **durées** indiquées sont des **durées indicatives**, à adapter au niveau du groupe. Elles ne sont pas imposées par l'application.

## 1.4 Documents de la formation

| Document | Utilisé dans |
|---|---|
| Guide général de l'écosystème | Module 1 |
| MUTUELLE — Livret 1 : prise en main et mise en service | Modules 1, 2, 3, 10 |
| MUTUELLE — Livret 2 : adhérents et cotisations | Modules 4, 5 |
| MUTUELLE — Livret 3 : prestations et prises en charge | Module 6 |
| MUTUELLE — Livret 4 : finances, pilotage et gouvernance | Modules 7, 8 |
| COMMUNITY — Livrets 1 et 2 | Module 9 |
| PROVIDER, FEDERATION, ENTREPRISE, PARTNERS | Modules complémentaires |
| Glossaire général | Tous les modules |

# Partie 2 — Préparer la formation

## 2.1 L'environnement de formation : la mutuelle de test

La formation se déroule dans une **mutuelle marquée « mutuelle de test »** par l'administration du réseau MX-CONNECT (Livret 1, fiche A13). Dans cette mutuelle :

- un bandeau jaune **Environnement de test** s'affiche sur toutes les pages ;
- des **formules d'exemple** peuvent être chargées (marquées « Exemple ») ;
- l'administrateur peut **réinitialiser les données de test** à la fin de la formation : adhérents, cotisations, soins, trésorerie, comptabilité sont effacés ; l'équipe, les rôles, le plan comptable, les listes de référence, les prestataires, les réglages et les journaux d'audit sont conservés. Une sauvegarde complète est faite juste avant.

**Démarche** : écrivez à l'assistance MX-CONNECT pour obtenir une mutuelle de test (ou pour faire marquer comme telle une mutuelle créée pour la formation). Indiquez le nom de votre mutuelle, les dates de la formation et le nombre de stagiaires.

::: {custom-style="Attention"}
**Attention —** la réinitialisation **n'existe que** dans une mutuelle de test. Ne formez jamais dans la mutuelle de production : les données saisies y resteraient (les écritures validées ne se suppriment pas, elles s'extournent).
:::

## 2.2 Former en groupes de trois

Le principe « **celui qui saisit n'est pas celui qui valide** » est appliqué par l'application (Livret 1, section 3.2) : un stagiaire seul ne peut pas aller au bout d'une souscription, d'une prestation ou d'une annulation d'encaissement. Les stagiaires travaillent donc en **groupes de trois**, chacun avec **son propre compte** et des rôles compatibles (Livret 1, section 3.3).

| Stagiaire | Rôles à donner (Équipe et rôles) | Ce qu'il fait pendant les exercices |
|-----------------|---------------------------------------------------------|------------------------------------------------------------|
| **1 — Accueil et caisse** | Administrateur, Agent d'adhésion, Trésorier-comptable | Saisit adhérents et souscriptions, encaisse, demande les annulations, comptabilise, arrête la caisse, paie les factures |
| **2 — Contrôle** | Administrateur, Contrôleur-validateur | Valide souscriptions et prestations, décide les annulations, contrôle les factures ligne par ligne |
| **3 — Prestations** | Administrateur, Gestionnaire des prestations | Ouvre les recours, saisit les prestations ; joue aussi le **responsable de l'établissement** fictif (espace prestataire) |

Tous les stagiaires ont le rôle **Administrateur** : chacun peut ainsi pratiquer le paramétrage. Le contrôle « 4 yeux » reste appliqué **par personne** : un stagiaire administrateur ne peut toujours pas valider ce qu'il a lui-même saisi.

::: {custom-style="BonASavoir"}
**Bon à savoir —** ces combinaisons respectent les incompatibilités de l'application (Agent d'adhésion ≠ Contrôleur-validateur, Gestionnaire des prestations ≠ Contrôleur-validateur et ≠ Trésorier-comptable, Contrôleur-validateur ≠ Trésorier-comptable). En production, donnez à chacun **seulement** les rôles de son poste : le rôle Administrateur pour tous est une facilité de formation.
:::

Le **formateur** garde son propre compte Administrateur pour les démonstrations et pour débloquer un groupe.

## 2.3 Créer les comptes des stagiaires (J-7)

**Profil** : formateur (Administrateur de la mutuelle de test). **Fiche** : Livret 1, A2.

1. Pour chaque stagiaire, **Paramètres → Équipe et rôles → Ajouter une personne** : prénom, nom, e-mail, rôles du tableau 2.2.
2. Notez le **mot de passe provisoire**, affiché une seule fois, sur une **fiche individuelle cachetée** (annexe 1). Ne l'envoyez ni par e-mail ni par WhatsApp.
3. Vérifiez la page **Rôles et droits** : chaque rôle compte le bon nombre de personnes actives.

![Équipe et rôles](../../mutuelle/captures/a-equipe.png){width=16cm}

::: {custom-style="Astuce"}
**Astuce —** utilisez des adresses e-mail que les stagiaires consultent réellement : la fonction « mot de passe oublié » pourra servir pendant la formation.
:::

## 2.4 Préparer les données de départ (J-3)

Le formateur prépare, dans la mutuelle de test, ce qui n'est pas l'objet des premiers exercices :

| Élément | Fiche | Remarque |
|---|---|---|
| Identité et langue de la mutuelle de test | Livret 1, A1 | Les reçus portent ces coordonnées |
| Au moins une **antenne** | Livret 1, A3 | Nécessaire pour enregistrer un adhérent |
| Les **actes** et leurs tarifs (liste de référence importée) | Livret 1, A4 | Les tarifs sont ceux de la mutuelle, saisis par elle |
| Le rattachement des actes aux **catégories de soins** | Livret 1, A6.1 | Une seule fois |

Les groupes créent eux-mêmes leur formule (module 3), leurs adhérents (module 4) et leur établissement (module 6).

## 2.5 Règles de nommage des données fictives

Pour que chaque groupe retrouve ses données et que rien ne soit confondu avec une donnée réelle :

- adhérents : nom **FORMATION**, prénom **G1-Adhérent1**, **G1-Adhérent2**… (G1 = groupe 1) ;
- formules : code **FORM-G1**, nom « Formule d'exercice G1 » ;
- établissement : « **Centre de formation G1 (fictif)** » ;
- dates de naissance fictives, numéros de téléphone fictifs, numéros de pièce d'identité « EXERCICE-… ».

::: {custom-style="Attention"}
**Attention —** un établissement créé avec **Créer un nouvel établissement** est enregistré dans le **registre du réseau**, commun à toutes les mutuelles. Nommez-le clairement « (fictif) », ne le publiez pas dans l'annuaire public, et demandez à l'assistance MX-CONNECT de le retirer après la formation.
:::

## 2.6 Matériel et salle

- Un ordinateur par stagiaire, avec un navigateur à jour et une connexion internet stable ;
- un vidéoprojecteur pour les démonstrations ;
- une imprimante (reçus, cartes de membre, bons) — facultative ;
- les livrets imprimés ou ouverts en PDF ;
- les fiches individuelles de mot de passe (annexe 1) et la feuille de présence (annexe 2).

# Partie 3 — Programme

## 3.1 Les modules

| Module | Thème | Durée indicative | Références |
|------------|-----------------------------------------------|------------------|-------------------------------|
| **M1** | Découvrir l'écosystème et se connecter | 2 h | Guide général ; Livret 1, parties 1–3 |
| **M2** | Paramétrer la mutuelle et son équipe | 3 h | Livret 1, A1–A3, A8, W2 |
| **M3** | Formules, garanties et simulateur | 3 h | Livret 1, A4–A7 |
| **M4** | Adhérents et souscriptions | 3 h | Livret 2, B1–B12, W4–W5 |
| **M5** | Cotisations | 3 h | Livret 2, C1–C9, W6–W7 |
| **M6** | Prestataires, prestations et factures | 4 h | Livret 1, A9 ; Livret 3, D1–D13, E1–E5 ; guide PROVIDER |
| **M7** | Trésorerie et comptabilité | 3 h | Livret 4, F1–F10, W14–W16 |
| **M8** | Pilotage, gouvernance et contrôle | 2 h | Livret 4, G1–G4, H1–H7 |
| **M9** | Portail adhérent, réseau social, affiliations | 2 h | Livret 2, B7–B9 ; COMMUNITY ; Livret 1, A10–A12 |
| **M10** | Sécurité, passage en production, évaluation | 3 h | Livret 1, parties 7 et 10, W1 |

Total indicatif : **28 heures**, soit **5 jours** de formation.

## 3.2 Planning type sur 5 jours

| Jour | Matin | Après-midi |
|---|---|---|
| Jour 1 | M1 — Découvrir et se connecter | M2 — Paramétrer la mutuelle et l'équipe |
| Jour 2 | M3 — Formules et garanties | M4 — Adhérents et souscriptions |
| Jour 3 | M5 — Cotisations | M6 (1re partie) — Prestataires et prestations |
| Jour 4 | M6 (2e partie) — Factures des établissements | M7 — Trésorerie et comptabilité |
| Jour 5 | M8 et M9 — Pilotage, gouvernance, portail et réseau | M10 — Sécurité, passage en production, évaluation |

::: {custom-style="Astuce"}
**Astuce —** les modules s'enchaînent sur les **mêmes données** (un fil rouge) : la formule du module 3 sert aux adhérents du module 4, leurs cotisations sont encaissées au module 5, leurs soins pris en charge au module 6, et tout se retrouve en comptabilité au module 7. Ne réinitialisez pas la mutuelle de test entre deux modules.
:::

<!-- SAUT -->

# Partie 4 — Les modules

## M1 — Découvrir l'écosystème et se connecter

**Objectifs** : situer MX-CONNECT MUTUELLE parmi les sept produits ; se connecter avec la double authentification ; se repérer dans le back-office ; comprendre les rôles et le contrôle « 4 yeux ».

**Durée indicative** : 2 h.

**À lire** : Guide général, parties 1 à 3 ; Livret 1, parties 1 à 3.

**Démonstration** :

1. La page d'accueil de MX-CONNECT et la page **Se connecter** (guide général) : un espace par type d'utilisateur.
2. La connexion au back-office de la mutuelle de test (`https://<identifiant>.m.araild.com`), la double authentification, la barre latérale et ses groupes de menus.
3. La page **Rôles et droits** (Livret 1, section 3.6).

![Le back-office d'une mutuelle : barre latérale, en-tête et contenu](../../mutuelle/captures/a-interface-annotee.png){width=16cm}

**Exercice M1-1 — Première connexion**

1. Ouvrez l'adresse de la mutuelle de test donnée par le formateur.
2. Connectez-vous avec votre e-mail et le mot de passe provisoire de votre fiche.
3. Choisissez un nouveau mot de passe personnel.
4. Scannez le QR code avec votre application d'authentification, puis saisissez le code à 6 chiffres.

**Résultat attendu** : vous arrivez dans le back-office ; dans **Équipe et rôles**, la colonne **Sécurité** de votre ligne indique « Double authentification active ».

**Exercice M1-2 — Lire ses droits**

1. Ouvrez **Paramètres → Équipe et rôles → Rôles et droits**.
2. Repérez les menus ouverts à chacun de vos rôles.
3. Comparez avec le tableau du Livret 1, section 3.5.

**Résultat attendu** : chaque stagiaire sait dire quels menus son rôle ouvre et lesquels il ne peut pas ouvrir.

**Points de vigilance**

- Le code de l'application d'authentification change toutes les 30 secondes : vérifiez que l'heure du téléphone est automatique.
- Un menu fermé à un rôle est refusé **même si l'on tape son adresse** : ce n'est pas une panne.
- La page **Rôles et droits** n'affiche pas encore les colonnes « Médecin-conseil » et « Gestionnaire des cotisations » ; le tableau du Livret 1 est complet.

**Validation** : tous les stagiaires connectés avec la double authentification active.

## M2 — Paramétrer la mutuelle et son équipe

**Objectifs** : renseigner l'identité de la mutuelle ; gérer l'équipe (ajout, rôles, désactivation, réinitialisation) ; comprendre les incompatibilités de rôles ; régler le délai de grâce.

**Durée indicative** : 3 h.

**À lire** : Livret 1, fiches A1, A2, A3, A8 et circuit W2.

**Exercice M2-1 — Identité et langue** (stagiaire 1)

1. Suivez la fiche A1 : langue par défaut, téléphone, e-mail et adresse **fictifs** de la mutuelle de test.
2. Cliquez sur **Enregistrer**.

**Résultat attendu** : les coordonnées apparaîtront en en-tête des reçus (vérification au module 5).

**Exercice M2-2 — Arrivée d'un collègue fictif** (stagiaire 2)

1. Suivez la fiche A2.1 : ajoutez « G1-Collègue FORMATION » avec le rôle **Agent d'adhésion**.
2. Notez le mot de passe provisoire sur papier (ne le transmettez pas).
3. Modifiez ses rôles pour cocher aussi **Contrôleur-validateur**, puis enregistrez.

**Résultat attendu** : l'application refuse le cumul avec le message « Contrôle « 4 yeux » : une même personne ne peut pas être à la fois « Agent d'adhésion » et « Contrôleur-validateur ». »

**Exercice M2-3 — Départ du collègue** (stagiaire 3)

1. Suivez le circuit W2 : **Désactiver** le compte « G1-Collègue ».
2. Essayez de désactiver votre propre compte.

**Résultat attendu** : le collègue est désactivé ; l'application refuse la désactivation de votre propre compte (« Vous ne pouvez pas désactiver votre propre compte. »).

**Exercice M2-4 — Règle de suspension** (démonstration du formateur, puis discussion)

1. Ouvrez la règle de suspension (fiche A8).
2. Discutez : quel délai de grâce votre mutuelle a-t-il adopté dans son règlement ? La valeur se saisit seulement après une décision des instances.

**Résultat attendu** : les stagiaires distinguent le **retard** (une échéance non payée à sa date) de la **suspension des droits** (après le délai de grâce).

**Points de vigilance**

- L'e-mail d'un compte ne se modifie pas : créez un nouveau compte et désactivez l'ancien.
- Le dernier administrateur actif est protégé : nommez-en un autre avant de lui retirer le rôle.
- Ne partagez jamais un compte « accueil » ou « caisse » entre plusieurs personnes.

**Validation** : les trois exercices réalisés ; chaque stagiaire sait citer les six paires de rôles incompatibles.

## M3 — Formules, garanties et simulateur

**Objectifs** : créer une formule du catalogue avec ses garanties, plafonds et délais de carence ; la vérifier avec le simulateur ; comprendre le versionnement.

**Durée indicative** : 3 h.

**À lire** : Livret 1, fiches A4 à A7.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les valeurs ci-dessous sont des **valeurs d'exercice**, choisies pour faciliter les calculs. Elles ne constituent ni un modèle ni une recommandation : les taux, cotisations et plafonds d'une vraie formule sont décidés par les instances de la mutuelle.
:::

**Exercice M3-1 — Créer la formule d'exercice** (stagiaire 1)

1. Suivez la fiche A6.2 : **+ Nouvelle formule**, code **FORM-G1**, nom « Formule d'exercice G1 ».
2. Première version (fiche A7.1) : cotisation **1 000** (devise de la mutuelle) **Mensuelle**, droit d'adhésion **2 000**, période d'observation **30** jours.
3. Ouvrez la formule et passez son **Statut** à **En test** dans la fiche de la formule ; enregistrez.

**Résultat attendu** : la formule apparaît dans le catalogue au statut « En test » ; dans la mutuelle de test, elle sera proposée aux nouvelles souscriptions.

**Exercice M3-2 — Ajouter une garantie et un plafond** (stagiaire 2)

1. Fiche A6.3 : garantie « Consultations », catégorie de soins **Consultation médicale**, **Tous les bénéficiaires**, taux de prise en charge **80** %, ticket modérateur **20** %.
2. Fiche A6.4 : plafond « Consultations annuelles », **par année civile**, **par bénéficiaire**, nombre maximal d'actes **3**, garantie « Consultations ».

**Résultat attendu** : la garantie et le plafond figurent sur la fiche de la formule.

**Exercice M3-3 — Vérifier avec le simulateur** (stagiaire 3)

1. Fiche A6.6 : acte de consultation, montant facturé **5 000**, âge **35**, couvert depuis **60** jours ; **Simuler**.
2. Recommencez avec couvert depuis **10** jours.
3. Recommencez avec couvert depuis 60 jours et **Actes déjà faits** = **3**.

**Résultat attendu** : 1) **DROITS ACTIFS**, part de la mutuelle 4 000 et part du patient 1 000 ; 2) **DÉLAI DE CARENCE EN COURS** ; 3) **PLAFOND ÉPUISÉ** (nombre d'actes atteint).

![Le simulateur d'une formule](../../mutuelle/captures/a-formule-simulateur.png){width=16cm}

**Points de vigilance**

- Aucun taux n'est proposé par défaut : un champ vide est refusé.
- Une version déjà utilisée par une souscription n'est **jamais modifiée** : tout changement crée une nouvelle version datée (fiche A6.7).
- Seules les formules **Active** (et **En test** dans la mutuelle de test) sont proposées aux nouvelles souscriptions.

**Validation** : formule FORM-G1 en test, simulations conformes et expliquées par le groupe.

## M4 — Adhérents et souscriptions

**Objectifs** : enregistrer un adhérent et ses ayants droit ; éviter les doublons ; saisir puis valider une souscription (4 yeux) ; imprimer une carte de membre.

**Durée indicative** : 3 h.

**À lire** : Livret 2, fiches B1 à B6, B10, circuit W4.

**Exercice M4-1 — Enregistrer une famille** (stagiaire 1)

1. Fiche B1 : adhérent « FORMATION G1-Adhérent1 », données fictives, antenne de formation.
2. Fiche B2 : ajoutez un ayant droit fictif (conjoint).

**Résultat attendu** : le message « Adhérent « … » enregistré. » avec le **code adhérent** ; la fiche affiche l'ayant droit.

**Exercice M4-2 — Saisir la souscription** (stagiaire 1)

1. Fiche B5 : adhérent G1-Adhérent1, formule FORM-G1, **date d'effet le 1er jour du mois, trois mois avant la date de la formation**.
2. **Enregistrer la souscription**.

**Résultat attendu** : la souscription est au statut **Saisie** ; la cotisation tient compte du nombre de bénéficiaires.

**Exercice M4-3 — Le 4 yeux en action** (stagiaires 1 puis 2)

1. Stagiaire 1 : ouvrez la souscription que vous avez saisie. Le bouton **Valider la souscription** vous est-il proposé ?
2. Stagiaire 2 : ouvrez la même souscription, vérifiez formule, date d'effet, cotisation et bénéficiaires, puis **Valider la souscription** (fiche B6).

**Résultat attendu** : le stagiaire 1 ne peut pas valider sa propre saisie ; après la validation par le stagiaire 2, l'échéancier est créé.

**Exercice M4-4 — Carte de membre** (stagiaire 1)

1. Fiche B10 : **Gestion des adhérents → Cartes de membre**, **Voir la carte** de G1-Adhérent1, puis **Imprimer** (ou aperçu).

**Résultat attendu** : la carte au format carte bancaire, avec son QR code.

**Points de vigilance**

- Avant d'enregistrer, cherchez l'adhérent : l'application signale les doublons possibles (fiche B1).
- L'import d'un fichier (fiche B3) crée des **fiches seulement**, pas de souscription.
- Une adhésion en ligne (fiche B7) ne crée l'adhérent qu'après instruction par la mutuelle.

**Validation** : une famille enregistrée, une souscription validée par une autre personne, une carte affichée.

## M5 — Cotisations

**Objectifs** : lire un échéancier ; encaisser au guichet et remettre un reçu ; annuler un encaissement erroné (4 yeux) ; suivre les retards et les renouvellements.

**Durée indicative** : 3 h.

**À lire** : Livret 2, fiches C1 à C7, circuits W6 et W7.

**Exercice M5-1 — Lire l'échéancier** (tous)

1. **Facturation et finances → Cotisations**, recherchez G1-Adhérent1, ouvrez le **Relevé** (fiche C1).

**Résultat attendu** : le droit d'adhésion (**ADH**, s'il a été appelé — fiche C3) et des échéances mensuelles depuis la date d'effet ; les échéances passées sont **En retard**.

**Exercice M5-2 — Encaisser** (stagiaire 1)

1. Fiche C2 : encaissez le **reste à payer** des échéances échues, mode **Espèces**.
2. Imprimez (ou affichez) le **reçu**.

**Résultat attendu** : un reçu numéroté **ENC-…** portant les coordonnées saisies au module 2 ; les échéances réglées passent à **Payée**.

**Exercice M5-3 — Corriger une erreur de saisie** (stagiaires 1 puis 2)

1. Stagiaire 1 : l'adhérent verse **1 000** par Mobile Money pour l'échéance à venir ; saisissez par erreur **1 500**, mode **Mobile Money**, référence « EXERCICE-MM-1 ».
2. Stagiaire 1 : fiche C5, **Demander l'annulation (erreur de saisie)**, motif « Exercice : montant saisi en trop », montant à annuler **500**.
3. Stagiaire 2 : décidez la demande (**Valider l'annulation**).

**Résultat attendu** : le reçu porte la mention « PARTIELLEMENT ANNULÉ » ; la trésorerie enregistre une sortie du montant annulé ; le stagiaire 1 n'a pas pu décider sa propre demande.

**Exercice M5-4 — Retards et renouvellements** (stagiaire 2)

1. Fiche C6 : repérez les adhérents en retard.
2. Fiche C7 : ouvrez **Renouvellements** sur 30 jours.

**Résultat attendu** : le groupe sait dire qui doit payer, quand, et à partir de quand les droits seraient suspendus.

**Points de vigilance**

- Un encaissement supérieur au reste à payer est refusé.
- Aucun encaissement ne peut être daté d'une journée de caisse arrêtée ni d'un exercice clôturé.
- La plateforme n'encaisse jamais les cotisations : le Mobile Money est un **mode de règlement** enregistré au guichet, avec sa référence.

**Validation** : reçu ENC-… produit ; annulation partielle décidée par une autre personne.

## M6 — Prestataires, prestations et factures

**Objectifs** : conventionner un établissement ; ouvrir l'espace prestataire à son responsable ; suivre une prise en charge de la déclaration au paiement ; contrôler une facture ligne par ligne.

**Durée indicative** : 4 h (deux demi-journées).

**À lire** : Livret 1, fiche A9 et circuit W3 ; Livret 3, fiches D1 à D5, E1 à E4, circuit W9 ; guide PROVIDER, parties 2, 4 (B1, B3, C1).

**Exercice M6-1 — Conventionner l'établissement fictif** (stagiaire 2)

1. Fiche A9.1 : **Ajouter un prestataire** → **Créer un nouvel établissement** « Centre de formation G1 (fictif) » ; convention n° « EXERCICE-G1 », dates de la formation, délais fictifs.
2. Fiche A9.2 : **Ouvrir l'espace prestataire pour le responsable de l'établissement** avec l'e-mail du **stagiaire 3** (adresse différente de celle de son compte de mutuelle).

**Résultat attendu** : la convention est active ; un mot de passe provisoire est affiché une fois et remis au stagiaire 3.

**Exercice M6-2 — Côté établissement : vérifier les droits et déclarer** (stagiaire 3, dans l'espace prestataire)

1. Connectez-vous sur `https://m.araild.com/espace-prestataire` (double authentification).
2. Guide PROVIDER, fiche B1 : **Ouvrir le portail** de la mutuelle de test, vérifiez les droits de G1-Adhérent1 (code adhérent ou QR de sa carte).
3. Guide PROVIDER, fiche B3 : déclarez une consultation du jour, montant **5 000**.

**Résultat attendu** : droits actifs ; la prise en charge est enregistrée au statut **Saisie**, avec la mention **portail** côté mutuelle.

**Exercice M6-3 — Côté mutuelle : recours et validation** (stagiaires 3 puis 2)

1. Stagiaire 3, avec son compte de **mutuelle** : fiche D3, ouvrez un recours pour G1-Adhérent1 ; fiche D4, saisissez une consultation au « Centre de formation G1 (fictif) », en **Remboursement**.
2. Stagiaire 2 : fiche D5, **Valider** la prestation déclarée par l'établissement ; **Rejeter** la prestation saisie par le stagiaire 3 avec le motif « Exercice : pièce manquante ».

**Résultat attendu** : la première prestation est **Validée** ; la seconde est **Rejetée** et affiche « Motif : … » ; l'établissement voit ce motif dans son portail.

**Exercice M6-4 — La facture, du bordereau au paiement** (stagiaires 3, 2 puis 1)

1. Stagiaire 3, dans le portail : guide PROVIDER, fiche C1, envoyez le **bordereau** des prises en charge validées.
2. Stagiaire 2 : Livret 3, fiche E3, **Contrôler les lignes** et accepter la ligne.
3. Stagiaire 1 : fiche E4, **Enregistrer le paiement…**, mode **Virement bancaire**, référence « EXERCICE-VIR-1 ».

**Résultat attendu** : la facture **BOR-…** passe à **Validée, à payer** puis **Payée** ; une sortie de trésorerie est enregistrée ; l'établissement reçoit un avis dans son espace.

**Pour aller plus loin** (groupes rapides) : accord préalable (Livret 3, D7), urgence (D8), hospitalisation (D9), signaux anti-fraude (D12).

**Points de vigilance**

- La saisie d'un recours et d'une prestation est réservée au **Gestionnaire des prestations** : même un administrateur ne peut pas l'ouvrir s'il n'a pas ce rôle.
- La déclaration par l'établissement n'est possible que depuis une **vérification positive de moins de 12 heures**.
- « Validée » ne veut pas dire « payée » : le paiement est une étape distincte, faite par le trésorier.
- Le motif d'un rejet est lu par l'établissement : **jamais de diagnostic**.
- L'outil **Calcul de quote-part** (fiche D2) ne tient pas compte, dans cette version, des garanties détaillées du catalogue des formules : pour une formule du catalogue, fiez-vous au simulateur de la formule et aux montants calculés à la saisie.

**Validation** : une facture BOR-… payée ; chaque stagiaire sait dire qui a saisi, qui a validé, qui a payé.

## M7 — Trésorerie et comptabilité

**Objectifs** : lire la trésorerie ; comptabiliser les mouvements ; arrêter la caisse ; lire balance, grand livre, compte de résultat et bilan ; connaître la clôture d'exercice.

**Durée indicative** : 3 h.

**À lire** : Livret 4, fiches F1 à F10, circuits W14 à W16.

**Exercice M7-1 — Journée de caisse** (stagiaire 1)

1. Fiche F1 : ouvrez **Trésorerie** et retrouvez les mouvements des modules 5 et 6 (encaissement, annulation, paiement de facture).
2. Fiche F3 : **Comptabiliser maintenant**.
3. Fiche F4 : **Arrêté de caisse** du jour : lisez la **Caisse théorique du jour**, saisissez-la comme **Montant compté** (ou un autre montant pour voir l'écart), puis **Arrêter la caisse**.

**Résultat attendu** : « … écriture(s) comptabilisée(s) … » puis « Caisse arrêtée : aucun écart. » (ou « Caisse arrêtée : écart de … »).

**Exercice M7-2 — Lire les états** (stagiaires 2 et 3)

1. Fiche F7 : **États comptables**, onglets **Balance générale**, **Grand livre** (compte 7561, puis 571), **Compte de résultat**, **Bilan**.

**Résultat attendu** : le groupe retrouve, dans le grand livre, l'encaissement du module 5 et son annulation partielle ; la balance est équilibrée.

**Exercice M7-3 — Après l'arrêté** (stagiaire 1)

1. Essayez d'encaisser une cotisation datée du jour.

**Résultat attendu** : refus, la journée est arrêtée. Discutez : pourquoi faut-il comptabiliser **avant** d'arrêter la caisse ?

**Points de vigilance**

- La comptabilisation de la trésorerie est réservée au **Trésorier-comptable**.
- Seules les écritures **validées** entrent dans les états.
- La **clôture d'exercice** (fiche F8) verrouille l'année : ne la pratiquez pas dans la mutuelle de test sans l'accord du formateur ; elle se défait seulement par une réouverture motivée.

**Validation** : caisse arrêtée ; écritures retrouvées dans le grand livre.

## M8 — Pilotage, gouvernance et contrôle

**Objectifs** : lire le tableau de bord de pilotage et la fidélisation ; programmer le rapport mensuel ; tenir les organes, mandats et documents officiels ; utiliser le journal d'audit ; suivre risques, incidents et réclamations.

**Durée indicative** : 2 h.

**À lire** : Livret 4, fiches G1 à G4 et H1 à H7.

**Exercice M8-1 — Pilotage** (tous)

1. Fiche G1 : **Pilotage → Tableau de bord**, période « depuis le début de l'année ».
2. Retrouvez : adhésions actives, cotisations encaissées, part mutuelle validée, sinistralité.

**Résultat attendu** : les chiffres correspondent aux opérations des modules 4 à 6 (une mutuelle de test vide montre de petits chiffres : c'est normal).

**Exercice M8-2 — Qui a fait quoi ?** (stagiaire 2)

1. Fiche H4 : **Conformité → Journal d'audit** ; retrouvez la validation de la souscription (M4-3) et la décision d'annulation (M5-3).

**Résultat attendu** : chaque action porte la personne, la date et l'objet.

**Exercice M8-3 — Gouvernance** (stagiaire 3)

1. Fiche H1 : créez un organe fictif « Conseil d'administration (exercice) » et un mandat fictif.
2. Fiche H6 : déclarez un **incident** fictif « Exercice : coupure internet au guichet ».

**Résultat attendu** : l'organe, le mandat et l'incident apparaissent dans leurs listes.

**Points de vigilance**

- Le rapport mensuel (fiche G4) part par e-mail seulement si l'envoi d'e-mails est configuré sur la plateforme ; il ne contient ni nom ni donnée de santé.
- Le journal d'audit ne se modifie pas : c'est la référence en cas de contrôle.

**Validation** : le groupe sait présenter le tableau de bord en deux minutes et retrouver une action dans le journal d'audit.

## M9 — Portail adhérent, réseau social et affiliations

**Objectifs** : activer « Mon adhésion » pour un adhérent ; instruire une adhésion en ligne ; connaître la page de la mutuelle sur le réseau social ; comprendre l'abonnement, les affiliations et l'application installable.

**Durée indicative** : 2 h.

**À lire** : Livret 2, fiches B7 à B9 ; COMMUNITY, Livret 1 (partie C) et Livret 2 (partie A) ; Livret 1, fiches A10 à A12.

**Exercice M9-1 — Activer Mon adhésion** (stagiaires 1 puis 3)

1. Stagiaire 1 : fiche B9, sur la fiche de G1-Adhérent1, **Générer un code d'activation**.
2. Stagiaire 3, avec un compte **personnel** du réseau social (`https://m.araild.com`) : **Mon adhésion**, saisissez le code et la date de naissance **fictive** de G1-Adhérent1, puis **Relier mon adhésion**.

**Résultat attendu** : le compte voit la carte, les cotisations et les prestations de G1-Adhérent1.

::: {custom-style="Attention"}
**Attention —** à la fin de la formation, la réinitialisation de la mutuelle de test supprime ce lien. N'utilisez pas le compte personnel d'un stagiaire qui est aussi adhérent réel d'une autre mutuelle sans le prévenir.
:::

**Exercice M9-2 — La page de la mutuelle** (démonstration du formateur)

1. COMMUNITY, Livret 2, fiches A1 à A3 : tableau de bord **Réseau social**, page publique, publication.
2. Rappel : aucune donnée médicale, aucune donnée d'adhérent sur le réseau social.

**Résultat attendu** : les stagiaires savent qui, dans leur mutuelle, tiendra la page (rôle **Chargé de communication**).

**Exercice M9-3 — Abonnement et affiliations** (lecture)

1. Fiche A10 : **Paramètres → Tous les paramètres → Abonnement MX-CONNECT** : offre, modules inclus, mode « consultation seule ».
2. Fiche A11 : **Paramètres → Tous les paramètres → Affiliations** : une demande d'une fédération ou d'une entreprise est **acceptée ou refusée par la mutuelle**.

**Résultat attendu** : les stagiaires savent ce que voit une fédération (des agrégats, avec un seuil de 10 adhérents) et ce qu'elle ne voit pas.

**Validation** : un code d'activation utilisé ; les règles de confidentialité du réseau social rappelées par le groupe.

## M10 — Sécurité, passage en production et évaluation

**Objectifs** : appliquer les règles de sécurité ; préparer la mise en service de la vraie mutuelle ; évaluer les acquis.

**Durée indicative** : 3 h.

**À lire** : Livret 1, parties 7 et 10, circuit W1.

**Séquence 1 — Les règles de sécurité** (30 min) : le formateur fait réciter au groupe les règles de la partie 5 ci-dessous.

**Séquence 2 — Préparer la mise en service** (1 h) : chaque mutuelle remplit la check-list « Mise en service » (Livret 1, partie 10) avec ses propres décisions : personnel et rôles, formules adoptées, prestataires conventionnés, délai de grâce.

**Séquence 3 — Évaluation** (1 h 30) : questionnaire (partie 6) et mise en situation finale.

# Partie 5 — Sécurité pendant et après la formation

1. **Données fictives seulement** dans la mutuelle de test : jamais de nom, de téléphone, de pièce d'identité ni de donnée de santé d'une personne réelle.
2. **Mots de passe** : remis en main propre, jamais par e-mail ni WhatsApp ; jamais écrits sur le tableau ; jamais demandés par l'assistance MX-CONNECT.
3. **Double authentification** pour tous les comptes, dès la première connexion.
4. **Un compte par personne** ; on ne prête pas sa session à son voisin, même pour aller plus vite.
5. **Verrouiller** l'écran (ou se déconnecter) en quittant son poste.
6. **Captures et photos** de l'écran : seulement sur la mutuelle de test, sans mot de passe ni QR code de double authentification.
7. **Fin de formation** : désactiver les comptes des stagiaires qui ne travailleront pas dans la mutuelle de test ; réinitialiser les données de test ; demander le retrait de l'établissement fictif.

::: {custom-style="Sante"}
**Données de santé —** même fictifs, les exercices de prestations s'écrivent **sans diagnostic** : motifs courts et neutres. C'est une habitude à prendre dès la formation.
:::

# Partie 6 — Évaluation des acquis

## 6.1 Questionnaire (20 questions)

Une seule bonne réponse par question, sauf indication contraire.

1. Qui peut valider une souscription saisie par l'agent d'adhésion Paul ? a) Paul s'il est administrateur ; b) un contrôleur-validateur ou un autre administrateur ; c) le trésorier.
2. Une même personne peut-elle être Agent d'adhésion et Contrôleur-validateur ? a) oui ; b) non.
3. Le mot de passe provisoire d'un nouveau collègue s'affiche : a) une seule fois ; b) à chaque ouverture de sa fiche ; c) dans un e-mail automatique.
4. Une formule déjà utilisée doit changer de taux au 1er janvier. On : a) modifie la version ; b) crée une nouvelle version datée ; c) crée une nouvelle mutuelle.
5. Un adhérent couvert depuis 10 jours, période d'observation de 30 jours, consulte : a) droits actifs ; b) délai de carence en cours ; c) adhérent suspendu.
6. Qui ouvre un recours ? a) l'administrateur ; b) le gestionnaire des prestations ; c) le trésorier.
7. L'établissement peut déclarer des soins : a) à tout moment ; b) depuis une vérification positive de moins de 12 heures ; c) seulement le lendemain.
8. Une prestation « Validée » est : a) payée ; b) acceptée par la mutuelle, à régler ensuite ; c) en attente.
9. Qui enregistre le paiement d'une facture d'établissement ? a) le contrôleur qui l'a contrôlée ; b) le trésorier, ni saisissant ni contrôleur ; c) l'établissement.
10. Un encaissement de 500 de trop se corrige par : a) une suppression ; b) une demande d'annulation partielle décidée par une autre personne ; c) un nouvel encaissement négatif.
11. Après l'arrêté de caisse du jour, on peut encore encaisser à la date du jour : a) oui ; b) non.
12. Il faut comptabiliser la trésorerie : a) avant d'arrêter la caisse ; b) après ; c) une fois par an.
13. Le délai de grâce maintient : a) les droits aux soins ; b) l'échéance « à venir » ; c) la remise des pénalités.
14. Une fédération affiliée voit : a) la liste des adhérents ; b) des totaux, sans chiffres pour une mutuelle de moins de 10 adhérents couverts ; c) les prestations détaillées.
15. Le motif d'un rejet de prestation : a) peut contenir le diagnostic ; b) est lu par l'établissement, sans diagnostic ; c) n'est jamais montré.
16. Le code d'activation de « Mon adhésion » est valable : a) 24 heures ; b) 30 jours, une seule fois ; c) sans limite.
17. La plateforme MX-CONNECT encaisse-t-elle les cotisations ? a) oui, par Mobile Money ; b) non, la mutuelle les encaisse et les enregistre.
18. Le journal d'audit : a) se modifie par l'administrateur ; b) ne se modifie pas ; c) s'efface à chaque mois.
19. La réinitialisation des données existe : a) dans toute mutuelle ; b) seulement dans une mutuelle de test.
20. (Plusieurs réponses) Sont des données de santé : a) le motif d'un recours ; b) les actes réalisés ; c) le montant d'une cotisation ; d) une ordonnance.

## 6.2 Corrigé

| Q | Réponse | Référence |
|---|---|---|
| 1 | b | Livret 1, 3.2 ; Livret 2, B6 |
| 2 | b | Livret 1, 3.3 |
| 3 | a | Livret 1, A2.1 |
| 4 | b | Livret 1, A6.7 et glossaire « Version de garantie » |
| 5 | b | Livret 1, A6.5 |
| 6 | b | Livret 3, D3 |
| 7 | b | Guide PROVIDER, B1–B3 |
| 8 | b | Livret 3, D5 et E4 |
| 9 | b | Livret 3, E4 |
| 10 | b | Livret 2, C5 |
| 11 | b | Livret 4, F4 |
| 12 | a | Livret 4, F3 |
| 13 | a | Livret 1, A8 |
| 14 | b | Guide FEDERATION, A3 |
| 15 | b | Livret 3, D5 |
| 16 | b | Livret 2, B9 |
| 17 | b | Guide général, principes communs |
| 18 | b | Livret 4, H4 |
| 19 | b | Livret 1, A13 |
| 20 | a, b, d | Livret 1, 3.4 |

**Seuil proposé** : 16 bonnes réponses sur 20.

## 6.3 Mise en situation finale

Chaque groupe déroule, **sans aide du formateur**, le circuit complet d'un nouvel adhérent fictif « FORMATION G1-Adhérent2 » :

1. enregistrement de l'adhérent et d'un ayant droit ;
2. souscription saisie puis validée par une autre personne ;
3. encaissement du droit d'adhésion et des échéances échues, reçu ;
4. vérification des droits et déclaration d'une consultation par l'établissement fictif ;
5. validation de la prestation, bordereau, contrôle des lignes, paiement ;
6. comptabilisation et arrêté de caisse ;
7. lecture du résultat dans le tableau de bord de pilotage.

Le formateur observe et remplit la grille 6.4.

## 6.4 Grille de validation des acquis

| Compétence | Acquis | En cours | Non acquis |
|-------------------------------------------------------------|:-----:|:-----:|:-----:|
| Se connecte avec la double authentification et protège ses accès | ☐ | ☐ | ☐ |
| Gère l'équipe et respecte les incompatibilités de rôles | ☐ | ☐ | ☐ |
| Crée et vérifie une formule avec le simulateur | ☐ | ☐ | ☐ |
| Enregistre un adhérent sans doublon et fait valider sa souscription | ☐ | ☐ | ☐ |
| Encaisse, remet un reçu et corrige une erreur par la procédure d'annulation | ☐ | ☐ | ☐ |
| Suit une prise en charge de la vérification des droits au paiement | ☐ | ☐ | ☐ |
| Comptabilise et arrête la caisse dans le bon ordre | ☐ | ☐ | ☐ |
| Lit le tableau de bord et retrouve une action dans le journal d'audit | ☐ | ☐ | ☐ |
| Active « Mon adhésion » et applique les règles de confidentialité | ☐ | ☐ | ☐ |
| Sait préparer la mise en service de sa mutuelle | ☐ | ☐ | ☐ |

Un stagiaire est **validé** quand toutes les compétences de son poste sont « Acquis » et que le questionnaire atteint le seuil.

# Partie 7 — Modules complémentaires

Ces modules s'adressent aux administrateurs des autres espaces. Ils supposent le module M1. Ils se font avec des **comptes de formation** créés par la mutuelle (établissement) ou par l'administration du réseau (organisations).

## P — Administrateur d'un établissement de soins (3 h)

**À lire** : guide PROVIDER, parties 1 à 3, fiches A1 à A8, B1 à B8, C1 à C4.

| Séquence | Contenu | Exercice |
|---|---|---|
| P1 | Deux espaces : l'espace prestataire et le portail de chaque mutuelle ; entrée par **Ouvrir le portail** (lien à usage unique, 60 secondes) | Se connecter, ouvrir le portail de la mutuelle de test |
| P2 | Les 9 rôles et 12 droits de l'établissement (partie 3) | Ajouter un collègue fictif (fiche A5) avec le rôle **Caissier / accueil** ; vérifier ce qu'il voit |
| P3 | Vérifier les droits, déclarer, accords préalables, hospitalisations, pharmacie, ruptures | Fiches B1, B3 ; « pour aller plus loin » B5, B7, B8 |
| P4 | Facturer : bordereau, contrôle, paiement, messages et réclamations | Fiches C1 à C3 |

**Validation** : un bordereau envoyé et suivi jusqu'à « Payée » ; le stagiaire sait expliquer pourquoi il ne voit pas l'historique des autres établissements.

## O — Administrateur d'une organisation (2 h par type)

**À lire** : le guide du type d'organisation (FEDERATION, ENTREPRISE ou PARTNERS), parties 2 et 3, et la partie « Équipe et accès ».

| Type | Points clés de la formation |
|---|---|
| **Fédération** | Indicateurs du réseau (seuil de 10 adhérents, montants par devise) ; missions de supervision et recommandations ; exports |
| **Entreprise** | Contrats collectifs et salariés ; demandes d'ajout et de retrait (décidées par la mutuelle) ; appels de cotisation groupés réglés directement à la mutuelle ; tableau de bord RH sans donnée de santé |
| **Partenaire** | Code, lien et QR de recommandation ; prospects avec consentement ; commissions et relevé (selon le contrat signé, non reproduit dans les guides) |

Pour tous : premier accès sans inscription libre, mot de passe provisoire, double authentification, ajout de l'équipe, rapport mensuel, API (jeton affiché une seule fois).

**Validation** : le stagiaire présente son tableau de bord et explique les données qu'il ne voit pas, et pourquoi.

## C — Chargé de communication (2 h)

**À lire** : COMMUNITY, Livret 2.

Page de la mutuelle, publications et événements, questions fréquentes, groupes, signalements, adhésions en ligne (avec l'agent d'adhésion), planning éditorial et jetons d'assistant (affichés une seule fois, relecture conseillée).

# Partie 8 — Après la formation : passer en production

**Circuit** :

1. **Formateur** : réinitialise les données de la mutuelle de test (Livret 1, A13), avec un motif « Fin de formation du … ».
2. **Formateur** : désactive les comptes de formation qui ne servent plus ; demande à l'assistance le retrait des établissements fictifs.
3. **Administrateur de la mutuelle** : déroule le circuit W1 « Mise en service d'une mutuelle » (Livret 1) dans la **vraie** mutuelle : identité, équipe (rôles du poste réel seulement), antennes, actes, formules adoptées par les instances, prestataires, règle de suspension.
4. **Administrateur** : crée les comptes réels et remet les mots de passe provisoires en main propre.
5. **Premières semaines** : un « référent MX-CONNECT » de la mutuelle centralise les questions et contacte l'assistance avec les informations demandées (voir Contacts).

::: {custom-style="Attention"}
**Attention —** ne recopiez pas les valeurs d'exercice (taux, cotisations, plafonds) dans la vraie mutuelle. Chaque valeur d'une formule réelle doit venir d'une décision des instances.
:::

# Partie 9 — Cas pratiques du formateur

**Cas 1 — « Le bouton Valider n'apparaît pas »**
Un stagiaire cherche à valider la souscription qu'il vient de saisir. *Explication* : c'est le contrôle « 4 yeux ». *Conduite* : faites valider par le stagiaire « Contrôle » et revenez sur la section 3.2 du Livret 1.

**Cas 2 — Un stagiaire a changé de téléphone pendant la formation**
Il ne reçoit plus les codes. *Conduite* : avec votre compte administrateur, **Équipe et rôles → Réinitialiser la double authentification** (Livret 1, A2.4) ; il scanne un nouveau QR code à sa prochaine connexion.

**Cas 3 — Un groupe ne peut pas déclarer les soins depuis le portail**
*Causes possibles* : la vérification des droits date de plus de 12 heures, la souscription n'est pas validée, les échéances échues ne sont pas payées et le délai de grâce est dépassé, ou la date de soin est dans la période d'observation. *Conduite* : lisez le motif affiché par la vérification des droits.

**Cas 4 — Un stagiaire veut saisir les données d'un vrai adhérent « pour voir »**
*Conduite* : refusez, même dans la mutuelle de test. Rappelez la partie 5 et faites utiliser une fiche « FORMATION ».

**Cas 5 — La journée de caisse a été arrêtée trop tôt**
Le groupe ne peut plus encaisser à la date du jour. *Conduite* : expliquez que c'est voulu ; poursuivez les exercices d'encaissement le lendemain, ou datez-les d'une journée non arrêtée qui n'est pas dans le futur. En production, l'arrêté se fait en fin de journée, après la comptabilisation.

**Cas 6 — Le simulateur ne donne pas le résultat attendu**
*Causes possibles* : garantie rattachée à une autre catégorie de soins, acte non rattaché à sa catégorie (Livret 1, A6.1), garantie ou plafond décoché « actif ». *Conduite* : relisez la fiche de la formule avec le groupe ; c'est un excellent exercice de contrôle.

# Partie 10 — Questions fréquentes du formateur

**1. Peut-on former dans la vraie mutuelle si elle est encore vide ?**
Non. Les écritures et les reçus produits resteraient. Utilisez une mutuelle de test.

**2. Combien de stagiaires par session ?**
L'application ne fixe pas de limite. Un groupe de trois par poste de travail partagé ou trois postes par groupe ; au-delà de quatre groupes, prévoyez un second formateur.

**3. Les stagiaires peuvent-ils partager un compte ?**
Non : le contrôle « 4 yeux » et le journal d'audit reposent sur un compte par personne.

**4. Pourquoi tous les stagiaires sont-ils administrateurs ?**
Pour que chacun pratique le paramétrage. En production, chacun n'a que les rôles de son poste.

**5. Que se passe-t-il si un stagiaire oublie son mot de passe ?**
Il utilise « mot de passe oublié » (e-mail) ou le formateur crée un **nouveau mot de passe** provisoire (Livret 1, A2.4).

**6. La réinitialisation efface-t-elle l'équipe ?**
Non : l'équipe, les rôles, les listes de référence, les prestataires, les réglages et les journaux d'audit sont conservés.

**7. Peut-on réinitialiser plusieurs fois ?**
Oui, dans une mutuelle de test, avec un motif à chaque fois ; une sauvegarde est faite avant chaque réinitialisation.

**8. Les formules d'exemple sont-elles de vraies formules ?**
Non. Elles sont marquées « Exemple » et ne contiennent que les valeurs définies pour l'exemple ; elles ne remplacent pas une décision des instances.

**9. Peut-on faire le module 6 sans établissement fictif ?**
Partiellement : la mutuelle peut saisir les prestations elle-même (Livret 3, D3–D5). La facture en ligne et le point de vue de l'établissement demandent l'espace prestataire.

**10. L'établissement fictif reste-t-il après la réinitialisation ?**
Oui, les prestataires sont conservés. Demandez son retrait du registre du réseau à l'assistance.

**11. Les stagiaires reçoivent-ils des e-mails pendant la formation ?**
Seulement si l'envoi d'e-mails est configuré sur la plateforme (mot de passe oublié, rapport mensuel, notifications).

**12. Peut-on former sur téléphone ?**
Les écrans s'adaptent au téléphone, mais un ordinateur est recommandé pour les modules 3, 6 et 7 (tableaux larges).

**13. Faut-il une connexion internet ?**
Oui. Aucun écran de gestion ne fonctionne hors ligne.

**14. La formation peut-elle se faire en anglais ?**
L'interface existe en anglais ; chaque stagiaire choisit sa langue. Les guides en anglais suivront la version française.

**15. Qui délivre l'attestation de formation ?**
L'organisateur de la formation, avec le modèle de l'annexe 4. Ce n'est pas une certification délivrée par l'application.

**16. Comment adapter la formation à une petite mutuelle de trois personnes ?**
Les trois personnes forment le groupe ; donnez-leur dès la formation des rôles proches de leurs postes réels, en respectant les incompatibilités.

# Partie 11 — Check-lists du formateur

**J-7**

- ☐ Mutuelle de test obtenue (bandeau « Environnement de test » visible)
- ☐ Comptes des stagiaires créés, rôles du tableau 2.2
- ☐ Fiches individuelles de mot de passe préparées et cachetées
- ☐ Livrets imprimés ou envoyés en PDF

**J-1**

- ☐ Identité, antenne, actes et catégories de soins en place
- ☐ Votre propre compte administrateur testé
- ☐ Salle : postes, connexion, vidéoprojecteur
- ☐ Rappel aux stagiaires : apporter un téléphone avec une application d'authentification

**Chaque jour**

- ☐ Feuille de présence signée
- ☐ Résultats attendus des exercices vérifiés groupe par groupe
- ☐ Questions non résolues notées pour l'assistance

**Fin de formation**

- ☐ Questionnaire et mise en situation corrigés, grille remplie
- ☐ Données de test réinitialisées (motif saisi)
- ☐ Comptes de formation désactivés si inutiles
- ☐ Retrait des établissements fictifs demandé
- ☐ Fiche d'évaluation de la formation recueillie (annexe 3)

<!-- SAUT -->

# Annexes

## Annexe 1 — Fiche individuelle d'accès (à remettre sous pli)

| | |
|---|---|
| Stagiaire | ............................................................ |
| Groupe / rôle d'exercice | ............................................................ |
| Adresse de la mutuelle de test | https://..............................m.araild.com |
| Identifiant (e-mail) | ............................................................ |
| Mot de passe provisoire | (à recopier par le formateur, à changer à la première connexion) |

Ne photographiez pas cette fiche. Détruisez-la après votre première connexion.

## Annexe 2 — Feuille de présence

| Nom et prénom | Mutuelle / organisation | Jour 1 | Jour 2 | Jour 3 | Jour 4 | Jour 5 |
|---|---|---|---|---|---|---|
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |

## Annexe 3 — Évaluation de la formation par les stagiaires

| Question | 1 (faible) à 5 (excellent) |
|---|---|
| Les objectifs ont été annoncés et atteints | ☐1 ☐2 ☐3 ☐4 ☐5 |
| Les exercices étaient proches de mon travail | ☐1 ☐2 ☐3 ☐4 ☐5 |
| Les livrets sont clairs | ☐1 ☐2 ☐3 ☐4 ☐5 |
| Je me sens prêt(e) à utiliser MX-CONNECT | ☐1 ☐2 ☐3 ☐4 ☐5 |

Ce que je retiens : ............................................................

Ce qu'il faudrait améliorer : ............................................................

## Annexe 4 — Modèle d'attestation de suivi

> L'organisateur soussigné atteste que **[Prénom Nom]**, **[fonction]** à **[mutuelle ou organisation]**, a suivi la formation « Administrateur MX-CONNECT » du **[date]** au **[date]** (durée : **[nombre]** heures), modules **[liste]**, et a validé les compétences de la grille d'évaluation.
>
> Fait à **[lieu]**, le **[date]**. Signature et cachet de l'organisateur.

<!-- SAUT -->

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
