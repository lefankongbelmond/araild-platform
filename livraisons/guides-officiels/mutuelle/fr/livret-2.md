<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du livret 2 |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** ce livret suppose que la mutuelle est déjà paramétrée (formules, équipe, règle de suspension) : voir le **Livret 1 — Prise en main et mise en service**. La connexion, la double authentification et l'interface y sont aussi décrites.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

<!-- INCLURE ../../commun/fr/a-propos.md -->

# Partie 1 — Présentation du livret 2

## 1.1 Ce que couvre ce livret

Ce livret décrit le cœur du travail quotidien d'une mutuelle : **faire entrer les adhérents, tenir leurs informations à jour, et encaisser leurs cotisations**.

| Chapitre | Contenu |
|---|---|
| **B — Adhérents et adhésions** | Fiche adhérent, ayants droit, import, suspension, souscriptions et validation, adhésions en ligne, demandes des adhérents, portail adhérent, cartes de membre, notifications, changements de formule |
| **C — Cotisations** | Échéancier, encaissement au guichet, droit d'adhésion, reçus et relevés, annulation d'un encaissement, retards et relances, renouvellements, contrats collectifs d'entreprise, appels de cotisation groupés |

## 1.2 Qui utilise ce livret

- **Agent d'adhésion** : inscriptions, ayants droit, souscriptions, adhésions en ligne, cartes.
- **Contrôleur-validateur** : validation des souscriptions et des annulations d'encaissement.
- **Trésorier-comptable** et **Gestionnaire des cotisations** : guichet, échéanciers, relevés, appels groupés.
- **Administrateur** : supervision, changements de formule, contrats collectifs.

## 1.3 Les règles à garder en tête

1. **Un adhérent n'est couvert qu'avec une souscription validée.** La fiche seule ne donne aucun droit.
2. **Celui qui saisit une souscription ne la valide pas** (contrôle « 4 yeux »).
3. **Une cotisation n'est encaissée qu'au guichet de la mutuelle**, ou enregistrée quand l'argent a déjà été reçu (virement, Mobile Money, versement d'un employeur). La plateforme n'encaisse jamais rien elle-même.
4. **Un encaissement ne se supprime pas** : on demande son annulation, qu'une autre personne valide.
5. **Une échéance impayée suspend les droits aux soins** après le délai de grâce fixé par la mutuelle (Livret 1, fiche A8).

# Partie 2 — Accès

L'accès à l'espace de gestion, la double authentification, l'interface et l'installation de l'application sont décrits dans le **Livret 1, Partie 2**.

Deux raccourcis sont utiles pour ce livret :

- la **recherche d'adhérent** en haut de chaque page (nom, code ou téléphone) ouvre directement la fiche ;
- depuis la fiche d'un adhérent, le lien **Cotisations : relevé et encaissement** ouvre son relevé.

# Partie 3 — Rôles et permissions pour ce livret

Extrait du tableau complet des droits (Livret 1, section 3.5). Abréviations : **Adm.** Administrateur · **Agent** Agent d'adhésion · **Contr.** Contrôleur-validateur · **Prest.** Gestionnaire des prestations · **Trés.** Trésorier-comptable · **Cotis.** Gestionnaire des cotisations · **Méd.** Médecin-conseil · **Com.** Chargé de communication · **Audit.** Auditeur / contrôle interne.

<!-- INCLURE matrice-livret2.md -->

::: {custom-style="BonASavoir"}
**Bon à savoir —** les rôles incompatibles (Livret 1, section 3.3) garantissent la séparation des tâches : l'agent d'adhésion ne peut pas être contrôleur ; le gestionnaire des cotisations ne peut pas être contrôleur ; le trésorier ne peut pas être contrôleur.
:::

# Partie 4 — Chapitre B : adhérents et adhésions

## B1 — Enregistrer un adhérent

**Objectif** : créer la fiche d'une personne qui adhère à la mutuelle.

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Prérequis** : la pièce d'identité de l'adhérent ; les antennes créées (Livret 1, fiche A3).

**Chemin** : **Adhérents → + Nouvel adhérent**.

![Liste des adhérents (données fictives)](../captures/b-adherents.png){width=16cm}

**Procédure**

1. Cliquez sur **+ Nouvel adhérent**.
2. Renseignez **Nom**, **Prénom**, **Date de naissance** et **Sexe**.
3. Renseignez le **Téléphone** et le numéro de la **Pièce d'identité**.
4. Choisissez l'**Antenne** et, s'il y a lieu, le **Groupe**.
5. Renseignez l'**Adresse**.
6. Cliquez sur **Enregistrer l'adhérent**.

![Formulaire Nouvel adhérent](../captures/b-adherent-nouveau.png){width=15cm}

**Informations à renseigner**

| Champ | Règle |
|---|---|
| Nom, Prénom | Tels qu'ils figurent sur la pièce d'identité |
| Date de naissance | Elle sert aux limites d'âge des formules et à l'activation du portail adhérent |
| Téléphone | Sert aux relances (WhatsApp, export SMS) et à la détection des doublons |
| Pièce d'identité | **Chiffrée** dans la base ; sert à la détection des doublons |
| Antenne | Point d'accueil de l'adhérent ; sert aux filtres et aux tableaux de bord |

**Résultat attendu** : le message « Adhérent « … » enregistré. » s'affiche avec le **code adhérent** attribué automatiquement. La fiche s'ouvre.

**Contrôles** : le code adhérent apparaît dans la liste ; le statut est **Actif**.

**Erreurs fréquentes et doublons**

| Message | Signification | Solution |
|---|---|---|
| « Doublon détecté — enregistrement bloqué » | Un adhérent a déjà le **même téléphone ou la même pièce d'identité** | Ouvrez la fiche existante au lieu d'en créer une nouvelle. |
| « Doublon probable » | Un adhérent a déjà le **même nom et la même date de naissance** | Vérifiez. S'il s'agit d'une autre personne (homonyme), cochez « Je confirme qu'il ne s'agit pas d'un doublon. » puis enregistrez. |

::: {custom-style="Attention"}
**Attention —** la fiche adhérent **ne donne aucun droit aux soins**. Enregistrez ensuite sa **souscription** (fiche B5), qui sera validée par une autre personne (fiche B6).
:::

## B2 — Ajouter ou retirer un ayant droit (personne à charge)

**Objectif** : couvrir le conjoint, les enfants ou d'autres personnes à charge de l'adhérent.

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Chemin** : **Adhérents → Ouvrir** (fiche de l'adhérent) → **Ajouter une personne à charge**.

![Fiche d'un adhérent : identité, personnes à charge, portail adhérent](../captures/b-adherent-fiche-bas.png){width=16cm}

**Procédure**

1. Ouvrez la fiche de l'adhérent.
2. Dans **Ajouter une personne à charge**, renseignez **Nom**, **Prénom**, **Date de naissance**, **Sexe**.
3. Choisissez le lien : **Conjoint(e)**, **Enfant**, **Ascendant** ou **Autre**.
4. Cochez **Élève ou étudiant(e)** si la formule prévoit une garantie « Élève ».
5. Cliquez sur **Ajouter une personne à charge**.

**Résultat attendu** : « Personne à charge ajoutée. » La personne apparaît dans **Personnes à charge**.

**Retirer** : bouton **Retirer** sur la ligne de la personne. Elle n'est plus couverte pour les soins suivants ; son historique est conservé.

::: {custom-style="BonASavoir"}
**Bon à savoir —** la date d'arrivée de l'ayant droit est enregistrée : c'est le point de départ de **son** délai de carence. La formule peut limiter le nombre de bénéficiaires (Livret 1, fiche A6.2).
:::

**Recommandations** : demandez un justificatif (acte de naissance, acte de mariage) avant l'ajout, selon votre règlement intérieur.

## B3 — Importer des adhérents depuis un fichier

**Objectif** : reprendre en une fois les adhérents d'un registre papier ou d'un ancien outil.

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Chemin** : **Adhérents → Import de membres**.

![Import de membres](../captures/b-import.png){width=15cm}

**Procédure**

1. Cliquez sur **Télécharger le modèle CSV**.
2. Remplissez une ligne par adhérent, avec les colonnes **first_name** (prénom), **last_name** (nom), **birth_date** (date de naissance au format AAAA-MM-JJ, par exemple 1990-05-12), **sex** (M ou F), **phone**, **id_document**, **address**. Les colonnes sont séparées par des **virgules**.
3. Enregistrez le fichier au format CSV (UTF-8).
4. Choisissez le **Fichier CSV**, puis **Lancer l'import**.

**Résultat attendu** : un compte rendu ligne par ligne :

| Résultat | Signification |
|---|---|
| **Créé** | Adhérent créé |
| **Créé (à vérifier)** | Créé, mais un homonyme existe (même nom, même date de naissance) |
| **Doublon** | Même téléphone ou même pièce d'identité qu'un adhérent existant : ligne ignorée |
| **Invalide** | Donnée manquante ou incorrecte : ligne ignorée, avec le motif |

::: {custom-style="Attention"}
**Attention —** l'import crée les **fiches seulement**. Il faut ensuite enregistrer et faire valider une **souscription** pour chaque adhérent, et ajouter les ayants droit.
:::

**Recommandations** : importez d'abord un petit fichier d'essai (5 lignes) ; corrigez les lignes « Invalide » dans le fichier et réimportez-les seules.

## B4 — Suspendre ou réactiver un adhérent

**Objectif** : arrêter la couverture d'un adhérent (exclusion, départ), ou la rétablir.

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Chemin** : fiche de l'adhérent → **Suspendre** (ou **Réactiver**).

**Résultat attendu** : « Adhérent suspendu. » Le statut passe à **Suspendu** : les droits aux soins sont fermés, la vérification des droits au centre de santé répond « suspendu ».

::: {custom-style="BonASavoir"}
**Bon à savoir —** vous n'avez pas besoin de suspendre un adhérent qui ne paie pas : l'application suspend **automatiquement ses droits** après le délai de grâce (Livret 1, fiche A8), et les rouvre dès le règlement. La suspension manuelle sert aux décisions de la mutuelle (sanction, départ).
:::

## B5 — Enregistrer une souscription

**Objectif** : rattacher un adhérent à une formule, avec une date d'effet.

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Prérequis** : la fiche adhérent existe ; la formule est **Active** (Livret 1, fiche A6.2).

**Chemin** : **Souscriptions → + Nouvelle souscription**.

![Nouvelle souscription](../captures/b-souscription-nouvelle.png){width=15cm}

**Procédure**

1. Choisissez l'**Adhérent**.
2. Choisissez la **Garantie** (formule et version).
3. Indiquez la **Date d'effet**.
4. Cliquez sur **Enregistrer la souscription**.

**Résultat attendu** : la souscription apparaît au statut **Saisie**. « La cotisation est calculée automatiquement selon le nombre de bénéficiaires. »

**Erreurs fréquentes** : l'application refuse une souscription qui ne respecte pas la fiche de la formule (âge minimal ou maximal, nombre de bénéficiaires, période de vente, formule non active). Le message indique la règle non respectée.

::: {custom-style="Astuce"}
**Astuce —** ajoutez les ayants droit **avant** la souscription : la cotisation tient compte du nombre de bénéficiaires.
:::

## B6 — Valider une souscription

**Objectif** : contrôler une souscription saisie par un collègue et ouvrir les droits.

**Profils autorisés** : Administrateur, Contrôleur-validateur — **jamais la personne qui a saisi**.

**Chemin** : **Souscriptions** → souscription au statut **Saisie** → **Ouvrir**.

![Souscription en attente de validation](../captures/b-souscription-a-valider.png){width=15cm}

**Procédure**

1. Vérifiez la formule, la date d'effet, la cotisation et le nombre de bénéficiaires.
2. Cliquez sur **Valider la souscription**.

**Résultat attendu** :

- le statut passe à **Validée** ;
- l'**échéancier** de cotisations est créé (12 mois à venir, prolongé automatiquement) ;
- si la formule prévoit un **droit d'adhésion**, une échéance « ADH » est ajoutée ;
- les droits s'ouvrent à la date d'effet, après le délai de carence éventuel.

**Message fréquent** : « Vous ne pouvez pas valider une souscription que vous avez saisie. » — demandez à un contrôleur ou à un autre administrateur.

## B7 — Instruire une adhésion en ligne

**Objectif** : traiter les demandes d'adhésion déposées depuis la page publique de la mutuelle sur le réseau MX-CONNECT.

**Profils autorisés** : Administrateur, Agent d'adhésion, Contrôleur-validateur (la décision finale « Accepter / Refuser » est réservée à l'administrateur et au contrôleur).

**Chemin** : **Réseau social → Adhésions en ligne**.

![Demandes d'adhésion reçues en ligne](../captures/b-adhesions-en-ligne.png){width=16cm}

Les dossiers sont classés par statut : **Envoyée**, **En cours d'étude**, **Informations demandées**, **Acceptée**, **Refusée**, **Retirée**.

**Procédure**

1. Ouvrez un dossier : identité du demandeur, contact, foyer, formule souhaitée, bénéficiaires, **pièces jointes**.
2. Dans **Décision**, choisissez le **Nouveau statut** : **Passer en étude**, **Demander un complément**, **Accepter** ou **Refuser**. Un **Message au demandeur** est obligatoire pour un complément ou un refus.
3. Cliquez sur **Enregistrer**.
4. Si la demande est acceptée, rubrique **Créer l'adhérent** :
   1. **Ouvrir la fiche préremplie**, vérifier, puis enregistrer l'adhérent (fiche B1) ;
   2. revenir au dossier et **Relier** le compte du demandeur à sa fiche en saisissant le **Code adhérent**.
5. Enregistrez ensuite la souscription (B5), validée par une autre personne (B6).

::: {custom-style="BonASavoir"}
**Bon à savoir —** « La cotisation se règle selon vos procédures habituelles : aucun paiement n'est encaissé par la plateforme sociale. » Les pièces jointes sont privées : seules les personnes habilitées de la mutuelle les ouvrent.
:::

::: {custom-style="Capture"}
[CAPTURE D'ÉCRAN À INSÉRER] — Détail d'un dossier d'adhésion en ligne : la mutuelle d'essai n'avait reçu aucune demande au moment de la rédaction.
:::

## B8 — Traiter les demandes des adhérents

**Objectif** : appliquer les changements demandés par les adhérents depuis leur portail (coordonnées, ajout, modification ou retrait d'un bénéficiaire).

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Chemin** : **Gestion des adhérents → Demandes des adhérents**.

![Demandes des adhérents](../captures/b-demandes.png){width=16cm}

**Procédure**

1. Onglet **En attente** : chaque demande indique l'adhérent, la date et le détail demandé.
2. Vérifiez la demande (au besoin, demandez un justificatif au guichet).
3. Cliquez sur **Accepter**, ou indiquez un motif puis **Refuser**.

**Résultat attendu** : « Demande acceptée et appliquée. » Les changements ne sont appliqués **qu'à ce moment**. Un bénéficiaire ajouté est couvert **à partir du jour de la validation**. L'adhérent reçoit une notification de la décision.

**Erreur fréquente** : « Indiquez le motif du refus : il est communiqué à l'adhérent. »

## B9 — Activer le portail adhérent (« Mon adhésion »)

**Objectif** : permettre à l'adhérent de consulter ses droits, ses cotisations, ses soins et sa carte depuis son compte MX-CONNECT (site ou application).

**Profils autorisés** : Administrateur, Agent d'adhésion.

**Chemin** : fiche de l'adhérent → cadre **Portail adhérent** → **Générer un code d'activation**.

**Procédure côté mutuelle**

1. Cliquez sur **Générer un code d'activation**.
2. Le message « Code d'activation créé : remettez-le à l'adhérent. Il ne sera plus affiché. » s'affiche avec le code (par exemple `ABCD-EFGH-JKLM`).
3. Remettez le code à l'adhérent, **en main propre** ou par un canal sûr.

**Procédure côté adhérent** (rappel à lui donner)

1. Créer ou ouvrir son compte MX-CONNECT sur https://m.araild.com (ou l'application).
2. Menu → **Mon adhésion**.
3. Saisir le **code** et la **date de naissance de l'adhérent principal**, puis **Relier mon adhésion**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** le code est valable **30 jours** et ne sert **qu'une fois**. Une adhésion ne se relie qu'à **un seul** compte. Pour couper l'accès (compte perdu, mauvais compte relié), cliquez sur **Retirer l'accès** dans le cadre **Portail adhérent** : « Accès au portail retiré : le compte MX-CONNECT n'est plus relié à cette fiche. »
:::

Le détail de ce que voit l'adhérent est décrit dans le guide **MX-CONNECT COMMUNITY** (chapitre « Mon adhésion »).

## B10 — Cartes de membre

**Objectif** : imprimer les cartes de membre avec QR code et suivre leur remise.

**Profils autorisés** : Administrateur, Agent d'adhésion (impression) ; Contrôleur (consultation).

**Chemin** : **Gestion des adhérents → Cartes de membre**.

![Cartes de membre](../captures/b-cartes.png){width=16cm}

Les compteurs indiquent les adhérents avec droits ouverts, les cartes à imprimer, les cartes imprimées et les adhérents non actifs. Les filtres (statut, antenne) préparent une série d'impression.

**Procédure**

1. Filtrez **Cartes à imprimer** (et une antenne si besoin).
2. Pour une seule carte : **Voir la carte**, puis **Imprimer**.
3. Pour une série : cochez les adhérents (ou **Tout sélectionner**), puis **Imprimer la sélection**. La page de planche s'ouvre : format carte bancaire, **10 cartes par page A4**. Cliquez sur **Imprimer** en activant « Graphiques d'arrière-plan » dans la fenêtre d'impression.
4. Après impression, cliquez sur **Marquer comme imprimées**.

![Carte de membre (données fictives)](../captures/b-carte.png){width=13cm}

::: {custom-style="BonASavoir"}
**Bon à savoir —** seuls les adhérents **actifs avec une souscription validée** ont une carte imprimable. « Le QR code porte un jeton signé, vérifiable par les formations sanitaires, sans aucune donnée médicale. »
:::

**Recommandations** : imprimez sur carton (format carte bancaire) et plastifiez ; remettez la carte contre signature.

## B11 — Notifications aux membres

**Objectif** : informer un adhérent ou un groupe : appel de cotisation, rappel, campagne de santé, assemblée générale.

**Profils autorisés** : Administrateur, Agent d'adhésion, Chargé de communication.

**Chemin** : **Gestion des adhérents → Notifications aux membres**.

![Notifications aux membres](../captures/b-notifications.png){width=16cm}

**Procédure**

1. Choisissez les **Destinataires** : un adhérent (code), tous les adhérents actifs, une antenne, une garantie, ou les adhérents en retard de cotisation.
2. Saisissez un **Titre** et un **Message**.
3. Cliquez sur **Envoyer la notification**.
4. Sur la page de suivi : utilisez les liens **WhatsApp** pour les adhérents sans compte relié, ou l'**export SMS** (fichier des numéros) pour votre outil d'envoi.

**Canaux**

| Canal | Fonctionnement |
|---|---|
| Application MX-CONNECT | Immédiat pour les adhérents dont le compte est relié à la fiche (et par e-mail s'ils l'acceptent) |
| WhatsApp | Un lien d'envoi par adhérent, à cliquer depuis la page de suivi |
| SMS | Export du fichier des numéros, à charger dans votre outil d'envoi |

::: {custom-style="Attention"}
**Attention —** « L'envoi automatique de SMS demande un fournisseur : il n'est pas encore raccordé. » N'écrivez **jamais** de donnée médicale dans une notification.
:::

## B12 — Changement de formule contrôlé

**Objectif** : faire passer un groupe d'adhérents d'une formule à une autre à une date d'effet (par exemple fermeture d'une formule).

**Profils autorisés** : Administrateur (demande) ; Administrateur ou Contrôleur (validation, jamais le demandeur).

**Chemin** : **Paramètres → Changements de formule → Nouveau changement**.

![Nouveau changement de formule](../captures/b-changement-nouveau.png){width=15cm}

**Procédure**

1. Choisissez la **Formule actuelle**, la **Formule cible** et la **Date d'effet** (aujourd'hui ou plus tard), puis **Voir les adhérents**.
2. Vérifiez la liste : cotisation actuelle et future, échéances retirées. Les adhérents **écartés** apparaissent avec leur motif (par exemple une échéance future déjà payée).
3. Décochez au besoin, laissez **Conserver l'ancienneté** coché (pas de nouvelle carence), indiquez le **motif**, puis envoyez la demande.
4. Une autre personne valide ; le changement s'applique à la date d'effet (ou tout de suite par **Appliquer maintenant** si la date est atteinte).

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Les soins antérieurs restent pris en charge selon l'ancienne formule. » L'ancienne souscription n'est pas effacée : elle reçoit une date de fin. Il n'y a **pas de prorata** : choisissez de préférence une date d'effet qui tombe le jour d'une échéance. Une formule cible sans cotisation fixée est refusée.
:::

# Partie 4 (suite) — Chapitre C : cotisations

## C1 — Comprendre l'échéancier

Chaque souscription validée produit un **échéancier** : une échéance par période (mois, trimestre, semestre, année ou période personnalisée), sur les **12 mois à venir**, prolongé chaque nuit et par le bouton **Actualiser les échéanciers**.

| État d'une échéance | Signification |
|---|---|
| **À venir** | Date pas encore atteinte |
| **En retard** | Date dépassée, non réglée (ou réglée en partie) |
| **Payée** | Entièrement réglée |
| **ADH** | Droit d'adhésion (payé une seule fois) |

**Chemin** : **Facturation et finances → Cotisations**.

![Cotisations : totaux, recherche, échéances](../captures/c-cotisations.png){width=16cm}

La page affiche les totaux **En retard**, **À venir** et **Payées**, une recherche par adhérent, et la liste des échéances avec le lien **Relevé**. Les boutons en tête : **Règle de suspension**, **Exporter (CSV)**, **Actualiser les échéanciers**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** une échéance en retard **reste en retard** pendant le délai de grâce ; seuls les droits aux soins sont maintenus jusqu'à la fin du délai (Livret 1, fiche A8).
:::

## C2 — Encaisser une cotisation au guichet

**Objectif** : enregistrer une somme remise par un adhérent et lui remettre un reçu.

**Profils autorisés** : Trésorier-comptable, Gestionnaire des cotisations.

**Prérequis** : souscription validée ; date ni dans un exercice clôturé ni dans une journée arrêtée ; référence de l'opération pour la banque ou le Mobile Money.

**Chemin** : **Cotisations** → rechercher l'adhérent → **Relevé** ; ou fiche de l'adhérent → **Cotisations : relevé et encaissement**.

![Relevé de cotisations et cadre Encaisser](../captures/c-releve-tresorier.png){width=16cm}

**Procédure**

1. Dans le cadre **Encaisser**, lisez le **reste à payer sur l'échéancier**.
2. Saisissez le **Montant** reçu.
3. Vérifiez la **Date** (celle du jour par défaut).
4. Choisissez le **Mode** : Espèces, Banque (virement, dépôt) ou Mobile Money.
5. Pour la banque ou le Mobile Money, saisissez la **Référence**.
6. Cliquez sur **Enregistrer l'encaissement**.
7. Imprimez le **reçu** et remettez-le à l'adhérent.

**Informations à renseigner**

| Champ | Obligatoire | Règle |
|---|---|---|
| Montant | Oui | Supérieur à zéro, au plus égal au reste à payer |
| Date | Oui | Pas dans le futur |
| Mode | Oui | Espèces, Banque, Mobile Money |
| Référence | Si banque ou Mobile Money | 60 caractères au plus |

**Résultat attendu**

- Message : « Encaissement ENC-… enregistré : … sur n échéance(s). Reçu disponible ; mouvement de trésorerie créé. »
- La somme est répartie sur les échéances impayées, **la plus ancienne d'abord** ; un acompte est possible.
- Un reçu numéroté apparaît dans **Encaissements** ; une entrée de trésorerie est créée.
- Si l'adhérent a un compte MX-CONNECT relié, il reçoit une notification de paiement.

**Contrôles** : le total « En retard » a diminué ; le reçu indique l'adhérent, le mode et le montant ; en fin de journée, le total des reçus correspond à la caisse.

**Erreurs fréquentes (messages exacts)**

| Message | Solution |
|---|---|
| « Le montant dépasse le reste à payer (…). » | Encaissez au plus le reste ; pour une période à venir, actualisez d'abord les échéanciers. |
| « La date d'encaissement ne peut pas être dans le futur. » | Corrigez la date. |
| « La journée du … est arrêtée (arrêté de caisse) : choisissez une autre date. » | La caisse de ce jour est close (Livret 4). |
| « L'exercice … est clôturé : choisissez une date dans un exercice ouvert. » | Choisissez une date de l'exercice en cours. |
| « Aucune échéance à régler pour cet adhérent. Actualisez les échéanciers pour encaisser une période à venir. » | Tout est réglé : faites actualiser les échéanciers si l'adhérent paie d'avance. |
| « Indiquez la référence (n° de transaction ou de bordereau). » | Saisissez la référence. |

::: {custom-style="BonASavoir"}
**Bon à savoir —** MX-CONNECT ne détient aucun fonds : il enregistre l'argent reçu par la mutuelle. Un montant supérieur au reste à payer est refusé : **un trop-perçu ne peut donc pas naître au guichet**.
:::

## C3 — Appeler le droit d'adhésion

**Objectif** : créer l'échéance du droit d'adhésion pour un adhérent qui ne l'a pas encore.

**Profils autorisés** : Administrateur, Trésorier-comptable, Gestionnaire des cotisations.

Le droit d'adhésion est créé **automatiquement** à la validation d'une nouvelle souscription si la formule en prévoit un (Livret 1, fiche A7.1). Pour un adhérent plus ancien, le relevé propose le bouton **Appeler le droit d'adhésion**. L'échéance porte la période **ADH** ; à date égale, elle est réglée **en premier**.

## C4 — Reçus et relevés

- **Reçu** : dans le relevé, rubrique **Encaissements**, lien **Reçu**. Le reçu indique le numéro ENC-…, la date, l'adhérent, le mode, les échéances réglées, le total et le reste à payer. Il porte en tête les coordonnées de la mutuelle (Livret 1, fiche A1). Bouton **Imprimer**.
- **Relevé de cotisations** : bouton **Imprimer le relevé** ; montants appelés, encaissés, en retard et à venir ; échéancier complet ; liste des encaissements avec la personne qui a encaissé.

![Reçu de cotisation (données fictives)](../captures/c-recu.png){width=14cm}

## C5 — Annuler un encaissement (en tout ou en partie)

**Objectif** : corriger un encaissement erroné (mauvais adhérent, montant saisi en trop, double saisie).

**Profils autorisés** : demande : Trésorier-comptable, Gestionnaire des cotisations ; décision : Administrateur, Contrôleur-validateur — **jamais le demandeur**.

**Chemin** : relevé de l'adhérent → rubrique **Encaissements** → **Demander l'annulation (erreur de saisie)**.

![Demander l'annulation d'un encaissement](../captures/c-annulation-demande.png){width=16cm}

**Procédure — demande**

1. Ouvrez **Demander l'annulation (erreur de saisie)** sous l'encaissement.
2. Indiquez le **Motif**.
3. **Montant à annuler (vide = tout)** : laissez vide pour tout annuler, ou indiquez seulement la somme saisie en trop.
4. Cliquez sur **Envoyer la demande**.

**Procédure — décision** (par une autre personne)

1. Ouvrez le relevé de l'adhérent. La page **Cotisations** affiche la rubrique **Annulations d'encaissement à décider**, avec la mention « annulation partielle » le cas échéant.
2. Cliquez sur **Valider l'annulation**, ou indiquez un **Motif du refus** puis **Confirmer le refus**.

**Résultat attendu à la validation**

- les échéances concernées sont **rouvertes** (une annulation partielle retire la somme des échéances réglées **en dernier** ; les plus anciennes restent réglées) ;
- une **sortie de trésorerie** du montant annulé est créée, puis contre-passée en comptabilité ;
- le reçu d'origine reste consultable avec un bandeau **« ANNULÉ »** ou **« PARTIELLEMENT ANNULÉ »** ;
- le relevé indique le montant maintenu (« sur … encaissés ») et le détail de chaque annulation.

**Erreur fréquente** : « Vous avez demandé cette annulation : une autre personne doit décider. »

## C6 — Suivre les retards et relancer

1. **Cotisations** : le total **En retard** et la liste des échéances en retard ; **Exporter (CSV)** pour préparer les relances.
2. **Notifications aux membres** : destinataires **Les adhérents en retard de cotisation** (fiche B11).
3. **Renouvellements à venir** : rappels automatiques dans l'application (fiche C7).

::: {custom-style="Astuce"}
**Astuce —** relancez **avant** la fin du délai de grâce : l'adhérent garde ses droits s'il règle à temps.
:::

## C7 — Renouvellements à venir et rappels

**Objectif** : anticiper les échéances des 30, 60 ou 90 prochains jours et envoyer des rappels.

**Profils autorisés** : consultation et export : Administrateur, Agent, Contrôleur, Trésorier, Gestionnaire des cotisations, Auditeur ; rappels : Administrateur, Trésorier, Gestionnaire des cotisations.

**Chemin** : **Gestion des adhérents → Renouvellements à venir**.

![Renouvellements à venir](../captures/c-renouvellements.png){width=16cm}

La page présente :

- **Échéances à régler** : pour chaque adhérent, le montant, la date « à régler le … » et la date « droits suspendus à partir du … sans règlement » (selon le délai de grâce) ;
- **Souscriptions qui se terminent** (changements de formule) ;
- **Changements de catégorie d'âge** (6 ans, 18 ans, âge senior) ;
- **Formules qui ne seront plus proposées**.

**Envoyer des rappels** : cochez les adhérents puis envoyez. Le rappel part dans l'application MX-CONNECT (et par e-mail si l'adhérent l'accepte), seulement pour les adhérents **dont le compte est relié**. « Une échéance n'est jamais rappelée deux fois. Aucune information médicale. »

Les adhérents « sans compte MX-CONNECT » sont à relancer par SMS ou appel (export CSV).

## C8 — Contrats collectifs d'entreprise

**Objectif** : enregistrer la couverture des salariés d'une entreprise partenaire, avec une part patronale.

**Profils autorisés** : consultation : Administrateur, Agent, Contrôleur, Trésorier, Gestionnaire des cotisations, Auditeur ; contrat : Administrateur ; salariés : Administrateur, Agent d'adhésion.

**Prérequis** : partenariat avec l'entreprise **accepté** (Livret 1, fiche A11) ; chaque salarié a une **souscription validée** à la formule du contrat.

**Chemin** : **Gestion des adhérents → Contrats collectifs**.

![Contrats collectifs](../captures/c-contrats.png){width=16cm}

### C8.1 Créer le contrat

1. Dans **Nouveau contrat collectif** : **Entreprise partenaire**, **Formule**, **Part patronale (% de la cotisation)**, **Début du contrat**, contact RH (facultatif), notes internes.
2. Cliquez sur **Enregistrer le contrat**.

### C8.2 Rattacher les salariés

![Fiche d'un contrat collectif](../captures/c-contrat-fiche.png){width=16cm}

- **Un par un** : **Rattacher un salarié** → **Code adhérent**, **Matricule**, **Rattaché le** → **Rattacher**.
- **Par liste** : **Importer une liste** → fichier CSV, une ligne par salarié : `matricule ; code adhérent ; date de rattachement facultative (JJ/MM/AAAA)`, 500 lignes au plus.
- **Sortie** : **Enregistrer la sortie** sur la ligne du salarié.

La fiche affiche, par échéance : cotisations des salariés, **part patronale** et **part salariale**.

### C8.3 Demandes de l'entreprise

L'entreprise peut demander depuis son espace l'**ajout** ou le **retrait** d'un salarié. Les demandes apparaissent dans le panneau **Demandes de l'entreprise** de la fiche du contrat. Pour un ajout, saisissez le **code adhérent** de la personne (elle doit déjà être adhérente avec une souscription validée) ; pour refuser, indiquez un motif.

### C8.4 Modifier, suspendre ou terminer le contrat

Rubriques **Modifier le contrat** et **Statut du contrat** (suspension ou fin avec motif). Un contrat terminé fait sortir ses salariés.

::: {custom-style="BonASavoir"}
**Bon à savoir —** la cotisation de chaque salarié reste celle de sa souscription ; la part patronale en est un pourcentage. L'entreprise **ne voit aucune donnée de santé** et aucun code adhérent ; elle voit seulement si chaque salarié est couvert, suspendu ou non couvert.
:::

## C9 — Appels de cotisation groupés à l'employeur

**Objectif** : demander à l'entreprise le règlement des échéances de ses salariés sur une période, puis enregistrer son versement.

**Profils autorisés** : émettre : Administrateur, Trésorier, Gestionnaire des cotisations ; enregistrer un versement : Trésorier, Gestionnaire des cotisations ; annuler un appel sans règlement : Administrateur, Trésorier.

**Chemin** : fiche du contrat → **Émettre un appel**.

![Émettre un appel de cotisation](../captures/c-contrat-emettre-appel.png){width=16cm}

**Procédure — émettre**

1. **Échéances du … au …** (12 mois au plus).
2. **Montant appelé** : **Cotisation entière (part salariale précomptée par l'employeur)** ou **Part patronale seulement**.
3. **À régler avant le** (facultatif), **Message à l'employeur** (facultatif).
4. Cliquez sur **Émettre l'appel**. L'appel reçoit un numéro **APG-…** ; l'entreprise le voit dans son espace.

**Procédure — enregistrer le versement reçu**

![Appel groupé : échéances appelées et versement](../captures/c-appel-tresorier.png){width=16cm}

1. Ouvrez l'appel.
2. Dans **Enregistrer un versement reçu** : **Montant**, **Date de réception**, **Mode** (Banque, Mobile Money, Espèces), **Référence du versement**.
3. Cliquez sur **Enregistrer le versement**.

**Résultat attendu** : le versement est réparti sur les échéances, la plus ancienne d'abord : **un encaissement (reçu et mouvement de trésorerie) par salarié et par échéance**. L'appel passe à « réglé en partie » ou « réglé ».

::: {custom-style="Attention"}
**Attention —** « Enregistrez seulement un argent déjà reçu par la mutuelle. » Un encaissement erroné s'annule depuis le relevé de l'adhérent (fiche C5). Un appel sans aucun règlement peut être annulé avec un motif (**Annuler l'appel**).
:::

**Bon à savoir** : l'appel reprend les échéances non réglées des salariés actifs de la période, sauf celles déjà appelées. Pour une période à venir, actualisez d'abord les échéanciers.

# Partie 5 — Circuits de travail du livret 2

## W4 — Adhésion d'un nouveau membre au guichet

**Déclencheur** : une personne se présente pour adhérer. **Acteurs** : agent d'adhésion, contrôleur, trésorier.

| Étape | Acteur | Action | Fiche |
|---|---|---|---|
| 1 | Agent | Vérifier la pièce d'identité, rechercher un éventuel doublon | B1 |
| 2 | Agent | Créer la fiche adhérent, ajouter les ayants droit | B1, B2 |
| 3 | Agent | Enregistrer la souscription | B5 |
| 4 | Contrôleur | **Valider** la souscription | B6 |
| 5 | Trésorier / Cotisations | Encaisser le droit d'adhésion et la première cotisation, remettre le reçu | C2, C3 |
| 6 | Agent | Imprimer et remettre la carte de membre | B10 |
| 7 | Agent | Générer et remettre le code d'activation du portail | B9 |

```
Agent : fiche ─► ayants droit ─► souscription ─► Contrôleur : validation
   ─► Guichet : encaissement + reçu ─► Agent : carte + code portail
```

**Points de contrôle** : souscription « Validée » ; échéancier créé ; reçu remis ; carte remise contre signature.

## W5 — Adhésion en ligne

1. Le demandeur dépose son dossier depuis la page publique.
2. L'agent passe le dossier **En cours d'étude**, demande un complément si besoin.
3. L'administrateur ou le contrôleur **accepte** (ou refuse avec motif).
4. L'agent crée la fiche depuis la fiche préremplie, puis **relie** le compte du demandeur.
5. Souscription (agent) → validation (contrôleur) → encaissement au guichet ou par virement enregistré.

## W6 — Cycle d'une cotisation

```
Échéance créée ─► (date) ─► À payer / En retard ─► Encaissement (reçu ENC-…)
   ─► Mouvement de trésorerie ─► « Poster la trésorerie » ─► Comptabilité (Livret 4)
```

## W7 — Correction d'un encaissement

**Déclencheur** : erreur constatée sur un encaissement.

1. Le trésorier (ou le gestionnaire des cotisations) **demande l'annulation**, totale ou partielle, avec un motif.
2. Le contrôleur ou l'administrateur **valide** (ou refuse avec motif).
3. Si nécessaire, le trésorier **ressaisit** le bon encaissement.
4. Contrôle : relevé et trésorerie corrigés ; reçu d'origine marqué « ANNULÉ » ou « PARTIELLEMENT ANNULÉ ».

## W8 — Contrat collectif et appel groupé

1. ARAILD enregistre la demande de partenariat de l'entreprise ; l'administrateur l'**accepte** (Livret 1, A11).
2. Chaque salarié est inscrit comme adhérent avec une souscription validée (W4).
3. L'administrateur crée le **contrat collectif** ; l'agent rattache les salariés (matricules).
4. Chaque trimestre (par exemple), le trésorier **émet l'appel groupé**.
5. À réception du virement de l'entreprise, le trésorier **enregistre le versement** avec sa référence.
6. Contrôle : appel « réglé » ; relevés des salariés à jour.

# Partie 6 — Tableaux de bord et suivis du livret 2

| Écran | Indicateurs | Usage |
|---|---|---|
| **Cotisations** | Totaux En retard, À venir, Payées (montants et nombre d'échéances) | Suivi quotidien du recouvrement |
| **Relevé d'un adhérent** | Appelé à ce jour, Total encaissé, En retard, À venir | Réponse à l'adhérent, contrôle d'un encaissement |
| **Renouvellements à venir** | Adhérents à échéance, Reste à régler, Reliés à un compte, Rappels possibles | Préparer les relances |
| **Cartes de membre** | Droits ouverts, cartes à imprimer, imprimées, non actifs | Organiser l'impression |
| **Notifications aux membres** | Adhérents actifs, joignables dans l'application, avec téléphone, notifiés | Choisir le bon canal |
| **Contrat collectif** | Salariés couverts, cotisations, part patronale, part salariale ; appels : appelé, réglé, reste | Suivi des entreprises |

**Exports** : Cotisations (CSV), Renouvellements (CSV), contrat collectif (CSV), appel groupé (CSV), export SMS des notifications.

**Limites** : les montants sont ceux des échéanciers ; un paiement non enregistré dans l'application n'apparaît nulle part. Le tableau de bord de pilotage, le recouvrement et la fidélisation sont décrits dans le **Livret 4**.

# Partie 7 — Sécurité et confidentialité pour ce livret

Les règles générales sont dans le **Livret 1, Partie 7**. Points propres au guichet et aux adhérents :

1. **Pièces d'identité** : le numéro est chiffré dans la base. Ne photocopiez pas les pièces sans nécessité ; rangez les copies papier sous clé.
2. **Argent** : un seul compte par caissier ; ne prêtez jamais votre session. Chaque reçu porte le nom de la personne qui a encaissé.
3. **Arrêté de caisse quotidien** : comparez la caisse au total des reçus (Livret 4).
4. **Codes d'activation du portail** : remettez-les en main propre ; un code mal remis permettrait à un tiers de voir les cotisations et les soins de l'adhérent.
5. **Exports** (CSV des retards, des numéros) : documents confidentiels, à supprimer après usage.
6. **Notifications** : jamais de donnée médicale, jamais de montant de soins.
7. **Adhésions en ligne** : les pièces jointes ne servent qu'à l'instruction de la demande.

# Partie 8 — Cas pratiques

Les noms et montants sont des **exemples fictifs**.

## Cas 1 — Inscription de la famille Mballa au guichet

**Situation** : M. Paul Mballa vient adhérer avec son épouse Marie et son fils Junior (10 ans). La formule « Essentielle » coûte 1 500 FCFA par mois (exemple).

**Étapes**

1. M. Etoa (agent) recherche « Mballa » : aucun doublon. Il crée la fiche de Paul (B1), puis ajoute Marie (Conjoint(e)) et Junior (Enfant) (B2).
2. Il enregistre la souscription à la formule « Essentielle » au 1er du mois (B5).
3. Mme Atangana (contrôleur) vérifie et **valide** (B6).
4. Mme Ngo (trésorière) encaisse 3 000 FCFA en espèces : deux mois (C2), et remet le reçu.
5. M. Etoa imprime la carte (B10) et remet le code d'activation du portail (B9).

**Résultat attendu** : souscription validée, échéancier créé, 2 échéances payées, carte remise.

**Erreurs à éviter** : créer la souscription avant d'ajouter les ayants droit ; valider soi-même sa saisie.

## Cas 2 — 10 000 FCFA saisis au lieu de 5 000

**Situation** : Mme Ngo a saisi 10 000 FCFA pour M. Fouda, qui n'a remis que 5 000 FCFA.

**Étapes** : relevé de M. Fouda → **Demander l'annulation** → motif « 5 000 saisis en trop », **Montant à annuler** = 5 000 → **Envoyer la demande** (C5). Mme Atangana **valide**.

**Résultat attendu** : 5 000 FCFA retirés des échéances réglées en dernier ; sortie de trésorerie de 5 000 ; reçu « PARTIELLEMENT ANNULÉ » avec le montant maintenu de 5 000.

**Erreurs à éviter** : annuler tout l'encaissement puis tout ressaisir (inutile) ; demander à la trésorière de valider sa propre demande.

## Cas 3 — Un adhérent change de téléphone depuis son portail

**Situation** : M. Mballa a demandé, depuis « Mon adhésion », un nouveau numéro et une nouvelle adresse.

**Étapes** : **Demandes des adhérents** → onglet **En attente** → vérifier → **Accepter** (B8).

**Résultat attendu** : « Demande acceptée et appliquée. » La fiche est à jour ; M. Mballa reçoit une notification.

## Cas 4 — Entreprise Exemple SARL, 2 salariés, part patronale 60 %

**Situation** : l'entreprise prend en charge 60 % de la cotisation de ses salariés (exemple).

**Étapes**

1. Partenariat accepté (Livret 1, A11).
2. Les salariés Alice Ngo Bassa et Serge Fouda sont adhérents avec une souscription validée (W4).
3. L'administrateur crée le contrat (C8.1), l'agent rattache les salariés avec leurs matricules (C8.2).
4. Le trésorier émet un appel « Cotisation entière » sur 3 mois, à régler avant le 15 (C9).
5. À réception du virement de 9 000 FCFA, il enregistre le versement avec la référence bancaire.

**Résultat attendu** : appel « réglé » ; 6 encaissements créés (un par salarié et par échéance) ; relevés à jour.

**Erreurs à éviter** : rattacher un salarié sans souscription validée à la formule du contrat (refusé) ; enregistrer un versement avant d'avoir reçu l'argent.

## Cas 5 — Fermeture d'une formule au 1er janvier

**Situation** : l'assemblée générale ferme la formule « Essentielle » et fait passer ses adhérents à « Famille » au 1er janvier (exemple).

**Étapes** : **Changements de formule → Nouveau changement** → formule actuelle, formule cible, date d'effet → **Voir les adhérents** → vérifier les écartés → motif → envoyer (B12). Le contrôleur valide.

**Résultat attendu** : au 1er janvier, les adhérents ont une nouvelle souscription « Famille » ; l'ancienne se termine la veille ; les soins de décembre restent pris en charge selon l'ancienne formule.

**Erreurs à éviter** : choisir une formule cible sans cotisation fixée (refusé) ; oublier les adhérents écartés (échéance future déjà payée : annuler d'abord cet encaissement).

# Partie 9 — Questions fréquentes

**1. J'ai créé l'adhérent, mais le centre de santé dit qu'il n'a pas de droits.**
La souscription n'est pas encore validée (B6), ou la date d'effet et la carence ne sont pas atteintes.

**2. Pourquoi l'application bloque-t-elle l'enregistrement d'un adhérent ?**
Un adhérent a déjà le même téléphone ou la même pièce d'identité (doublon). Ouvrez la fiche existante.

**3. Deux personnes ont le même nom et la même date de naissance. Que faire ?**
Vérifiez la pièce d'identité. S'il s'agit bien de deux personnes, cochez la confirmation « Je confirme qu'il ne s'agit pas d'un doublon. »

**4. Je ne peux pas valider la souscription que j'ai saisie.**
C'est le contrôle « 4 yeux » : une autre personne (contrôleur ou administrateur) valide.

**5. L'adhérent veut payer plusieurs mois d'avance.**
Encaissez le montant : il est réparti sur les échéances à venir. Si l'échéancier ne va pas assez loin, faites **Actualiser les échéanciers**.

**6. L'adhérent paie moins qu'une échéance.**
C'est un acompte : l'échéance reste « En retard » pour le reste.

**7. J'ai saisi un mauvais montant. Puis-je le modifier ?**
Non : demandez l'annulation (totale ou partielle) ; une autre personne la valide (C5).

**8. Un adhérent est en retard : ses droits sont-ils coupés ?**
Après le délai de grâce fixé par la mutuelle, oui, jusqu'au règlement. La page **Renouvellements à venir** indique la date de suspension.

**9. Peut-on envoyer des SMS de relance ?**
Pas directement : l'application prépare l'export des numéros pour votre outil SMS, et des liens WhatsApp.

**10. Les adhérents peuvent-ils payer en ligne ?**
Non. Le paiement en ligne des cotisations n'est pas activé. Les paiements se font au guichet ou par virement/Mobile Money, enregistrés avec leur référence.

**11. Le code d'activation du portail ne fonctionne pas.**
Il est valable 30 jours et une seule fois. Vérifiez la date de naissance de l'adhérent principal ; générez au besoin un nouveau code.

**12. Un adhérent a relié le mauvais compte.**
Retirez l'accès au portail depuis sa fiche, puis générez un nouveau code.

**13. Comment imprimer 10 cartes à la fois ?**
**Cartes de membre** → filtre **Cartes à imprimer** → cochez → impression par planche A4.

**14. Une carte ne peut pas être imprimée.**
L'adhérent n'est pas actif ou n'a pas de souscription validée.

**15. Une entreprise veut ajouter un salarié qui n'est pas adhérent.**
Inscrivez-le d'abord (W4) ; rattachez-le ensuite au contrat avec son matricule.

**16. Le versement de l'entreprise ne couvre pas tout l'appel.**
Enregistrez le montant reçu : il est réparti sur les échéances les plus anciennes ; l'appel reste « réglé en partie ».

**17. Pourquoi « monthly » apparaît-il en anglais sur certaines souscriptions ?**
C'est un libellé non encore traduit dans la version 2027.01.11 ; il signifie « mensuelle ».

# Partie 10 — Check-lists du livret 2

## 10.1 Ouverture du guichet

- [ ] Session personnelle ouverte, double authentification
- [ ] Carnet de reçus et imprimante prêts
- [ ] Fond de caisse compté

## 10.2 À chaque inscription

- [ ] Pièce d'identité vérifiée, recherche de doublon faite
- [ ] Ayants droit ajoutés avant la souscription
- [ ] Souscription enregistrée, puis validée par une autre personne
- [ ] Droit d'adhésion et première cotisation encaissés, reçu remis
- [ ] Carte imprimée et remise ; code du portail remis

## 10.3 À chaque encaissement

- [ ] Bon adhérent (code vérifié)
- [ ] Montant égal à la somme reçue
- [ ] Référence saisie pour banque ou Mobile Money
- [ ] Reçu imprimé et remis

## 10.4 Fin de journée

- [ ] Total des reçus du jour = caisse
- [ ] Erreurs signalées par une demande d'annulation (jamais de ressaisie « en double »)
- [ ] Arrêté de caisse fait par le trésorier (Livret 4)

## 10.5 Chaque mois

- [ ] Export des retards et relances (WhatsApp, SMS)
- [ ] Renouvellements à 30 jours consultés, rappels envoyés
- [ ] Demandes des adhérents traitées
- [ ] Adhésions en ligne traitées
- [ ] Appels groupés émis et versements enregistrés
- [ ] Cartes à imprimer traitées

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
