<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du guide MX-CONNECT FEDERATION |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les captures de ce guide ont été réalisées sur une copie de l'application, avec des **données fictives** (fédération, personnes, mutuelle et montants d'exemple). Aucune donnée réelle n'y figure.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce guide

Ce guide s'adresse aux **fédérations et réseaux de mutuelles de santé** qui utilisent MX-CONNECT : membres du bureau, chargés de suivi et d'appui, superviseurs et analystes. Il décrit la version **2027.01.11** de l'application.

**Comment lire les procédures** : les noms de menus, de boutons et de champs sont écrits **en gras**, tels qu'ils apparaissent à l'écran. Un chemin s'écrit **Menu → Écran**.

| Encadré | Signification |
|---|---|
| **Astuce** | Un conseil pour gagner du temps |
| **Attention** | Une erreur à éviter, une action définitive |
| **Bon à savoir** | Une règle de fonctionnement de l'application |

# Partie 1 — Présentation de MX-CONNECT FEDERATION

## 1.1 Ce que fait MX-CONNECT FEDERATION

MX-CONNECT FEDERATION est l'espace des fédérations et réseaux mutualistes, dans l'**espace organisation** de MX-CONNECT. Il permet de :

- suivre les **mutuelles affiliées** à la fédération ;
- consulter les **indicateurs du réseau** : adhérents couverts, cotisations, prestations, sinistralité, en totaux et par mutuelle, et les exporter (Excel, CSV) ;
- conduire des **missions de supervision** auprès d'une mutuelle : échanges, documents PDF, recommandations suivies jusqu'à leur levée, conclusions de clôture ;
- recevoir un **rapport mensuel par e-mail** ;
- gérer l'**équipe** de la fédération et ses droits ;
- relier ses propres outils par **API**, en lecture seule.

## 1.2 Les principes à connaître

1. **Aucune donnée individuelle.** La fédération ne voit jamais les adhérents, leurs soins ou leurs données de santé : seulement des chiffres agrégés.
2. **L'affiliation est acceptée par chaque mutuelle.** Elle est demandée par l'équipe MX-CONNECT, puis acceptée (ou refusée) par la mutuelle elle-même, qui peut y mettre fin.
3. **Seuil de confidentialité de 10 adhérents** : une mutuelle de moins de 10 adhérents couverts n'est pas chiffrée et n'entre pas dans les totaux.
4. **Pas de conversion de devises** : les montants sont présentés par devise, jamais additionnés entre devises différentes.
5. **La mutuelle choisit ce qu'elle transmet** lors d'une mission ; on ne demande ni donnée nominative d'adhérent ni donnée de santé.
6. **Un compte par personne**, avec double authentification obligatoire.

## 1.3 Ce qui n'existe pas dans cette version

Pour éviter toute confusion : la fédération **ne peut pas** consulter les fichiers d'adhérents, les prestations individuelles ou la comptabilité détaillée d'une mutuelle ; elle ne peut pas modifier les données d'une mutuelle ; il n'y a ni carte géographique, ni comparaison automatique entre mutuelles, ni cotisation fédérale encaissée par la plateforme (MX-CONNECT ne détient aucun fonds). La demande d'affiliation ne se fait pas depuis l'espace de la fédération : elle passe par l'équipe MX-CONNECT.

# Partie 2 — Accès à la plateforme

## 2.1 Obtenir un premier accès

Il n'y a **pas d'inscription libre**. L'équipe MX-CONNECT vérifie l'organisation, la crée sur la plateforme, puis ouvre l'accès du premier **Administrateur de la fédération**, qui reçoit :

- l'adresse de connexion : `https://m.araild.com/espace-organisation/connexion` ;
- son identifiant (adresse e-mail) ;
- un **mot de passe provisoire**, à remplacer à la première connexion.

Pour demander un accès : mxconnect@araild.com ou WhatsApp +237 650 708 330.

## 2.2 Se connecter

**Chemin** : `https://m.araild.com/espace-organisation/connexion` (ou **Se connecter** sur la page d'accueil, puis l'espace organisation).

![Connexion à l'espace organisation](../captures/f-connexion.png){width=15cm}

1. Saisissez votre **Adresse e-mail** et votre **Mot de passe**.
2. Cochez **Rester connecté sur cet appareil** seulement sur un appareil personnel.
3. Cliquez sur **Se connecter**, puis saisissez le **Code à 6 chiffres** de votre application d'authentification et **Valider**.

![Double authentification](../captures/f-verification.png){width=13cm}

**Résultat attendu** : le **Tableau de bord** de votre organisation s'affiche.

## 2.3 Première connexion : mot de passe et double authentification

À la première connexion avec un mot de passe provisoire, l'écran **Choisissez votre mot de passe** s'ouvre.

![Premier mot de passe](../captures/f-premier-mot-de-passe.png){width=13cm}

1. Saisissez le **Mot de passe provisoire** reçu.
2. Choisissez un **Nouveau mot de passe** (10 caractères au moins, lettres et chiffres) et **Confirmer**.
3. Cliquez sur **Enregistrer et continuer**.

L'écran **Double authentification** s'ouvre ensuite : elle est obligatoire pour tous les comptes des organisations.

![Activation de la double authentification (code et clé masqués)](../captures/f-mfa-activation.png){width=13cm}

1. Installez **Google Authenticator** ou **Microsoft Authenticator** sur votre téléphone.
2. Scannez le QR code (ou saisissez la clé affichée avec « Saisir une clé »).
3. Saisissez le code à 6 chiffres affiché par l'application, puis **Valider**.

::: {custom-style="Attention"}
**Attention —** le QR code et la clé sont personnels : ne les photographiez pas, ne les transmettez à personne. En cas de changement de téléphone, demandez à l'administrateur de votre organisation de **réinitialiser votre double authentification**.
:::

## 2.4 Mot de passe oublié

Sur l'écran de connexion, cliquez sur **Mot de passe oublié ?**, indiquez l'adresse e-mail du compte, puis **Recevoir le lien** : le lien reçu est valable **60 minutes**.

Si l'application affiche « L'envoi d'e-mails n'est pas encore configuré sur ce site », demandez à l'administrateur de votre organisation un **Nouveau mot de passe provisoire** depuis **Équipe et accès**.

## 2.5 Plusieurs organisations, langue et « Mes espaces »

- Une même personne peut avoir accès à **plusieurs organisations** avec un seul compte : l'organisation en cours se choisit dans la liste **Organisation** de l'espace (affichée seulement si vous en avez plusieurs) ; **Paramètres → Mes organisations** les liste avec votre rôle dans chacune.
- La **langue** se change avec le sélecteur de l'en-tête (**FR**…). Votre choix est mémorisé sur votre compte.
- **Mes espaces** regroupe les autres espaces MX-CONNECT auxquels vous avez accès (réseau social, autre espace), sans partager les mots de passe : chaque espace garde sa propre connexion.

# Partie 3 — Rôles et permissions

## 3.1 Les rôles de l'équipe

| Rôle (libellé de l'application) | Pour qui | Ce qu'il fait |
|---|---|---|
| **Administrateur de la fédération** | Président, secrétaire exécutif, responsable désigné | Tout, y compris l'équipe et les jetons d'API |
| **Superviseur (missions auprès des mutuelles)** | Chargé de suivi, contrôleur, appui technique | Conduit les missions de supervision ; consulte les indicateurs |
| **Analyste (tableaux de bord)** | Chargé de suivi-évaluation, statisticien | Consulte les indicateurs et les missions, sans rien modifier |

## 3.2 Droits de chaque rôle

<!-- INCLURE matrice-federation.md -->

## 3.3 Bonnes pratiques

- Gardez **au moins deux administrateurs** actifs : l'application refuse de désactiver ou de rétrograder le dernier administrateur actif, mais un seul administrateur absent bloque la gestion de l'équipe.
- Donnez le rôle **Analyste** aux personnes qui n'ont qu'à consulter.
- Désactivez sans attendre l'accès d'une personne qui quitte la fédération.

# Partie 4 — Guide pratique

# Chapitre A — Suivre le réseau

## A1 — Le tableau de bord

**Objectif** : voir en un coup d'œil l'état de l'espace. **Profils** : tous.

**Chemin** : **Tableau de bord**.

![Tableau de bord d'une fédération (données fictives)](../captures/f-tableau-de-bord.png){width=16cm}

Le tableau de bord affiche trois chiffres : **Mutuelles affiliées** (affiliations acceptées par chaque mutuelle), **Affiliations en attente** (en attente de l'accord de la mutuelle) et **Membres de l'équipe** (accès actifs à cet espace). Il donne accès aux boutons **Voir les indicateurs du réseau** et **Voir les mutuelles affiliées**, et au cadre **Rapport mensuel par e-mail** (A5).

## A2 — Les mutuelles affiliées

**Objectif** : connaître les mutuelles qui ont accepté l'affiliation. **Profils** : tous.

**Chemin** : **Mutuelles affiliées**.

![Mutuelles affiliées](../captures/f-mutuelles.png){width=16cm}

Chaque mutuelle apparaît avec sa localisation et l'état de l'affiliation (**Affiliation en vigueur depuis le …**, ou en attente de son accord). La mention **Mutuelle suspendue sur la plateforme** signale une mutuelle dont l'accès est suspendu par l'équipe MX-CONNECT.

**Comment une mutuelle est affiliée** :

1. La fédération transmet à l'équipe MX-CONNECT la liste de ses mutuelles membres.
2. L'équipe MX-CONNECT enregistre la demande d'affiliation (la mutuelle doit être déjà en service sur la plateforme).
3. La mutuelle accepte ou refuse avec motif, dans son back-office (**Paramètres → Affiliations**). Elle peut aussi y mettre fin plus tard, avec un motif.

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Aucune donnée d'adhérent n'est partagée avec la fédération. » Une mutuelle reste libre de refuser ou de mettre fin à son affiliation.
:::

## A3 — Les indicateurs du réseau

**Objectif** : suivre l'activité agrégée des mutuelles affiliées sur une année. **Profils** : tous.

**Chemin** : **Indicateurs du réseau**.

![Indicateurs du réseau (données fictives)](../captures/f-indicateurs.png){width=16cm}

**Procédure** :

1. Choisissez l'**Année** (année en cours ou deux années précédentes).
2. Lisez la **Période** (du 1er janvier à aujourd'hui pour l'année en cours) et l'heure du calcul : les chiffres sont **actualisés toutes les 5 minutes**.
3. Lisez les chiffres clés, puis les **Montants** par devise, l'**Évolution mensuelle** et le détail **Par mutuelle**.

| Indicateur | Définition affichée |
|---|---|
| **Mutuelles comptées** | Mutuelles chiffrées sur le nombre d'affiliations en vigueur |
| **Adhérents couverts** | Adhérents actifs et suspendus (« dont … suspendus ») |
| **Bénéficiaires couverts** | Adhérents et ayants droit |
| **Prestations validées** | Soins de la période, hors rejets (« … en attente ») |
| **Cotisations attendues** | Échéances de la période |
| **Taux de recouvrement** | Part des échéances de la période déjà réglée |
| **Cotisations encaissées** | Paiements reçus dans la période |
| **Arriérés** | Échéances échues non réglées |
| **Montant facturé** | Total des soins déclarés |
| **Pris en charge par les mutuelles** | Part payée par les mutuelles |
| **Tickets modérateurs** | Part restant aux bénéficiaires |
| **Sinistralité** | Pris en charge ÷ cotisations encaissées |

Les chiffres sont calculés **dans chaque mutuelle**, avec les mêmes définitions que son propre tableau de pilotage.

**Cas particuliers dans la liste « Par mutuelle »** :

- **Moins de 10 adhérents : chiffres masqués** — la mutuelle n'est pas chiffrée et n'entre pas dans les totaux ;
- **Données momentanément indisponibles** — le calcul a échoué pour cette mutuelle ; elle est exclue des totaux. Réessayez plus tard ; si cela persiste, prévenez l'équipe MX-CONNECT ;
- sans affiliation en vigueur, l'écran affiche « Les indicateurs apparaissent dès qu'une mutuelle a accepté l'affiliation à votre fédération ».

::: {custom-style="Attention"}
**Attention —** n'additionnez jamais vous-même des montants de devises différentes (XAF et XOF par exemple) : l'application les présente séparément, sans conversion.
:::

## A4 — Exporter les indicateurs

**Chemin** : **Indicateurs du réseau** → **Excel** ou **CSV** (pour l'année affichée).

**Résultat attendu** : un fichier avec les totaux et le détail par mutuelle, en respectant le seuil de 10 adhérents. **Contrôle** : vérifiez l'année et la date de calcul avant de diffuser un chiffre.

## A5 — Le rapport mensuel par e-mail

**Objectif** : recevoir chaque mois, par e-mail, les indicateurs du réseau de l'année à date. **Profils** : tous, chacun pour soi.

**Chemin** : **Tableau de bord** → cadre **Rapport mensuel par e-mail**.

1. Cliquez sur **Recevoir chaque mois** : l'état devient « vous êtes abonné ».
2. Pour vérifier la réception, cliquez sur **M'envoyer le rapport du mois dernier maintenant**.
3. Pour arrêter : **Ne plus recevoir**.

Le rapport part à votre adresse au début de chaque mois ; il ne contient que des totaux, jamais de donnée de santé ni de nom. Si l'écran indique « L'envoi d'e-mails n'est pas encore configuré sur la plateforme », votre choix est gardé, mais aucun rapport ne part tant que l'envoi n'est pas configuré.

# Chapitre B — Missions de supervision

## B1 — Comprendre une mission

Une mission de supervision est un dossier ouvert par la fédération auprès d'**une** mutuelle affiliée, sur un thème : **Gouvernance et vie institutionnelle**, **Gestion financière et comptable**, **Prestations et relations avec les prestataires**, **Adhésions et cotisations** ou **Autre thème**.

| État de la mission | Signification |
|---|---|
| **En cours** | Échanges, documents et recommandations possibles |
| **Clôturée** | Conclusions rédigées ; consultation seule |
| **Annulée** | Arrêtée avec un motif ; consultation seule |

La mutuelle voit la mission dans son back-office (**Vie de la mutuelle → Missions de la fédération**) et y répond (voir le livret 4 du guide MX-CONNECT MUTUELLE, fiche H3).

## B2 — Ouvrir une mission

**Profils** : Administrateur, Superviseur. **Prérequis** : affiliation en vigueur avec la mutuelle ; fédération active.

**Chemin** : **Missions de supervision** → cadre **Ouvrir une mission**.

![Missions de supervision et ouverture d'une mission](../captures/f-mission-nouvelle.png){width=16cm}

1. Choisissez la **Mutuelle** et le **Thème**.
2. Saisissez l'**Intitulé** (5 caractères au moins) et l'**Objet de la mission** (10 caractères au moins).
3. Indiquez, si besoin, le **Début prévu** et la **Fin prévue**.
4. Cliquez sur **Ouvrir la mission**.

**Résultat attendu** : la mission reçoit une référence **MIS-AAAA-NNNN** et l'état **En cours** ; la mutuelle la voit aussitôt.

**Erreur fréquente** : « Cette mutuelle n'est pas affiliée à votre fédération (affiliation en vigueur requise). »

## B3 — Suivre la liste des missions

**Chemin** : **Missions de supervision** ; filtres **Toutes**, **En cours**, **Clôturées**, **Annulées**.

![Liste des missions](../captures/f-missions.png){width=16cm}

Chaque mission indique sa référence, la mutuelle, le thème, le nombre de **nouveautés** (actions de la mutuelle non encore lues) et le nombre de **recommandations en attente**.

## B4 — Échanger des messages et des documents

**Profils** : écrire = Administrateur, Superviseur ; lire et télécharger = tous.

**Chemin** : ouvrir la mission → **Échanges et documents**.

![Fiche d'une mission en cours (données fictives)](../captures/f-mission.png){width=16cm}

1. Rédigez **Votre message** et/ou joignez un **Document PDF** (facultatif, 10 Mo au plus).
2. Cliquez sur **Envoyer**.

Les échanges s'affichent dans l'ordre, avec l'auteur et le côté (**Fédération**, **Mutuelle**, **Information** pour les événements de la mission).

**Erreurs fréquentes** : « Écrivez un message ou joignez un document. » ; « Ce fichier n'est pas un PDF valide. »

::: {custom-style="Attention"}
**Attention —** « La mutuelle choisit ce qu'elle transmet. Ne demandez aucune donnée nominative d'adhérent ni aucune donnée de santé. » Demandez des documents de gestion : procès-verbaux, états financiers, registres agrégés, procédures.
:::

## B5 — Émettre une recommandation

**Profils** : Administrateur, Superviseur. **Chemin** : fiche de la mission → **Ajouter une recommandation**.

1. Rédigez la **Recommandation** (5 caractères au moins).
2. Choisissez la **Priorité** : **Faible**, **Normale** ou **Élevée**.
3. Indiquez, si besoin, la date **À réaliser avant le** (aujourd'hui ou plus tard).
4. Cliquez sur **Ajouter**.

La recommandation est numérotée (**R1**, **R2**…) et suit ces états :

| État | Qui agit |
|---|---|
| **À traiter par la mutuelle** | La mutuelle |
| **En cours de mise en œuvre** | La mutuelle (réponse « Où en êtes-vous ? ») |
| **Déclarée réalisée par la mutuelle** | La fédération doit la lever ou la rouvrir |
| **Levée par la fédération** | — (terminée) |
| **Retirée par la fédération** | — (terminée) |

Une recommandation en attente dont la date est passée affiche **Échéance dépassée : …**.

## B6 — Lever, rouvrir ou retirer une recommandation

**Profils** : Administrateur, Superviseur.

- **Lever la recommandation** : possible seulement quand la mutuelle l'a **déclarée réalisée** ; une **Note (facultative)** peut être ajoutée.
- **Rouvrir** : si la réalisation n'est pas satisfaisante ; **Motif de la réouverture** obligatoire (5 caractères au moins). La recommandation revient « À traiter par la mutuelle ».
- **Retirer cette recommandation** : si elle n'a plus lieu d'être ; **Motif du retrait** obligatoire.

**Erreurs fréquentes** : « La mutuelle n'a pas encore déclaré cette recommandation réalisée. » ; « Cette recommandation est déjà levée ou retirée. »

## B7 — Clôturer une mission

**Profils** : Administrateur, Superviseur. **Prérequis** : toutes les recommandations levées ou retirées.

**Chemin** : fiche de la mission → **Clôturer la mission**.

1. Rédigez les **Conclusions** (20 caractères au moins) : elles sont **visibles par la mutuelle**.
2. Cliquez sur **Clôturer**.

![Mission clôturée avec ses conclusions](../captures/f-mission-close.png){width=16cm}

**Résultat attendu** : la mission passe **Clôturée** ; les conclusions s'affichent en tête ; plus aucune modification n'est possible.

**Erreur fréquente** : « Impossible de clôturer : … recommandation(s) encore en attente (à lever ou à retirer). »

## B8 — Annuler une mission

**Chemin** : fiche de la mission → **Annuler la mission** ; **Motif** obligatoire (5 caractères au moins).

Une mission annulée reste consultable, avec la mention **Mission annulée le …**.

## B9 — Missions en lecture seule

Une mission devient consultable seulement (sans aucune action) quand :

- elle est clôturée ou annulée ;
- la fédération est suspendue sur la plateforme ;
- l'affiliation avec la mutuelle n'est plus en vigueur.

L'**Analyste** voit les missions sans formulaires d'action.

![Mission vue par un analyste (consultation seule)](../captures/f-mission-analyste.png){width=16cm}

# Chapitre C — Administrer l'espace

## C1 — Ajouter une personne à l'équipe

**Profil** : Administrateur. **Chemin** : **Équipe et accès** → **Ajouter une personne**.

![Équipe et accès](../captures/f-equipe.png){width=16cm}

1. Saisissez **Prénom**, **Nom**, **E-mail (identifiant)** et, si besoin, **Téléphone**.
2. Choisissez le **Rôle**.
3. Cliquez sur **Ajouter**.

![Accès à transmettre après l'ajout (mot de passe masqué)](../captures/f-equipe-ajout.png){width=16cm}

**Résultat attendu** : le cadre **Accès à transmettre (affiché une seule fois)** donne l'adresse, l'identifiant et le **mot de passe provisoire**. Si la personne a déjà un compte d'organisation, elle est simplement rattachée, sans nouveau mot de passe.

::: {custom-style="Attention"}
**Attention —** le mot de passe provisoire n'est affiché **qu'une fois**. Transmettez-le directement à la personne, de préférence en deux temps (adresse et identifiant par e-mail, mot de passe par un autre canal). Ne l'envoyez jamais dans un groupe de discussion.
:::

## C2 — Changer un rôle, désactiver, réinitialiser

**Profil** : Administrateur. **Chemin** : **Équipe et accès** → **Rôle et accès** sous le nom de la personne.

![Rôle et accès d'une personne](../captures/f-equipe-role.png){width=16cm}

| Action | Bouton | Effet |
|---|---|---|
| Changer le rôle | **Rôle** puis **Enregistrer** | Nouveaux droits dès la page suivante |
| Désactiver | **Désactiver l'accès** | La personne ne peut plus entrer dans l'espace de l'organisation |
| Réactiver | **Rétablir l'accès** | Accès retrouvé |
| Mot de passe perdu | **Nouveau mot de passe provisoire** | Nouveau mot de passe affiché une fois |
| Téléphone perdu | **Réinitialiser la double authentification** | Nouvelle activation à la prochaine connexion |

Les états affichés : **Actif**, **Désactivé**, **Mot de passe provisoire**, **Double authentification à activer**, et la **Dernière connexion**.

**Erreurs fréquentes** : « Il faut au moins un autre administrateur actif dans l'organisation. » ; « Cette personne a aussi accès à une autre organisation : seule l'équipe MX-CONNECT peut réinitialiser son mot de passe ou sa double authentification. »

## C3 — Mes paramètres

**Profils** : tous. **Chemin** : **Paramètres**.

![Paramètres du compte](../captures/f-parametres.png){width=16cm}

- **Mes informations** : prénom, nom, téléphone, puis **Enregistrer**. L'adresse e-mail sert d'identifiant : pour la changer, demandez à l'administrateur de votre organisation.
- **Mot de passe** : **Mot de passe actuel**, **Nouveau mot de passe** (10 caractères au moins, lettres et chiffres), **Confirmer**, puis **Changer le mot de passe**.
- **Mes organisations** : la liste de vos organisations et votre rôle dans chacune.

## C4 — Relier un outil par API

**Profil** : Administrateur. **Chemin** : **API**.

![Accès par API](../captures/f-api.png){width=16cm}

L'API permet de relier vos propres outils (tableur, logiciel de gestion) aux indicateurs du réseau, **en lecture seule**.

1. Donnez un **Nom (usage)** au jeton (par exemple « tableur de suivi »).
2. Choisissez la **Validité** : 30, 90 ou 365 jours.
3. Cochez les **Données accessibles** : pour une fédération, **Indicateurs du réseau** (totaux et par mutuelle, seuil de confidentialité appliqué).
4. Cliquez sur **Créer le jeton** et copiez-le : il n'est **affiché qu'une seule fois**.

Chaque jeton indique sa date d'expiration et son dernier usage ; **Révoquer** le coupe immédiatement. La documentation technique est publique à l'adresse `https://m.araild.com/developpeurs/api`. Limites : 60 requêtes par minute, jamais de donnée nominative d'adhérent ni de santé.

::: {custom-style="Attention"}
**Attention —** gardez un jeton comme un mot de passe. En cas de doute (fuite, départ d'un prestataire informatique), révoquez-le et créez-en un autre.
:::

# Partie 5 — Circuits de travail

## W1 — Mise en service de la fédération

1. La fédération contacte l'équipe MX-CONNECT et transmet ses justificatifs et la liste de ses mutuelles membres.
2. L'équipe MX-CONNECT crée l'organisation et ouvre l'accès du premier administrateur.
3. L'administrateur se connecte, change son mot de passe, active la double authentification.
4. L'équipe MX-CONNECT enregistre les demandes d'affiliation ; chaque mutuelle les accepte dans son back-office.
5. L'administrateur ajoute les superviseurs et analystes.

## W2 — Suivi trimestriel du réseau

1. L'analyste ouvre **Indicateurs du réseau**, choisit l'année et vérifie la date de calcul.
2. Il repère les mutuelles masquées (moins de 10 adhérents) ou indisponibles.
3. Il exporte en **Excel** pour la note au bureau.
4. Le bureau décide, si besoin, d'une mission de supervision.

## W3 — Mission de supervision complète

1. Le superviseur **ouvre la mission** (B2) et demande les documents de gestion (B4).
2. La mutuelle répond et transmet ses documents depuis son back-office.
3. Le superviseur émet des **recommandations** (B5) avec priorité et échéance.
4. La mutuelle répond à chaque recommandation, puis la déclare réalisée.
5. Le superviseur **lève** ou **rouvre** (B6).
6. Quand plus rien n'est en attente, il **clôture** avec des conclusions (B7).

## W4 — Départ d'un membre de l'équipe

1. L'administrateur ouvre **Équipe et accès → Rôle et accès** de la personne.
2. Il clique sur **Désactiver l'accès**.
3. S'il s'agissait d'un administrateur, il vérifie qu'un autre administrateur reste actif.
4. Il révoque les jetons d'API que la personne utilisait.

# Partie 6 — Tableaux de bord et suivis

| Écran | Contenu | Exports |
|---|---|---|
| **Tableau de bord** | Mutuelles affiliées, affiliations en attente, membres de l'équipe, rapport mensuel | — |
| **Indicateurs du réseau** | Adhésions, cotisations, prestations, sinistralité ; montants par devise ; évolution mensuelle ; par mutuelle | Excel, CSV |
| **Missions de supervision** | Missions par état, nouveautés, recommandations en attente | — |
| **Rapport mensuel** | Indicateurs de l'année à date, par e-mail | — |
| **API** | Indicateurs du réseau en JSON | Lecture par jeton |

**Limites** : pas de comparaison automatique ni de classement entre mutuelles, pas de carte, pas de chiffre par adhérent.

# Partie 7 — Sécurité et confidentialité

1. **Données agrégées seulement** : la fédération ne voit ni adhérents, ni soins, ni données de santé. Une mutuelle de moins de 10 adhérents n'est pas chiffrée.
2. **Missions** : ne demandez ni ne conservez de données nominatives d'adhérents ou de données de santé ; les PDF déposés sont stockés de façon privée et téléchargeables seulement par la fédération et la mutuelle concernées.
3. **Comptes** : un compte par personne, double authentification obligatoire, aucun partage de mot de passe ; désactivez les comptes des personnes parties.
4. **Appareils partagés** : ne cochez pas « Rester connecté » ; déconnectez-vous en fin de session.
5. **Diffusion des chiffres** : citez toujours l'année, la date de calcul et la devise. Un chiffre du réseau n'engage que les mutuelles comptées.
6. **Jetons d'API** : à garder comme des mots de passe, à révoquer en cas de doute.
7. **Cadre légal** : la fédération reste responsable de l'usage qu'elle fait des informations reçues, conformément aux règles en vigueur au Cameroun sur la protection des données personnelles et au cadre applicable aux mutuelles de santé.

# Partie 8 — Cas pratiques

Les noms, chiffres et montants sont des **exemples fictifs**.

## Cas 1 — Préparer le rapport annuel au bureau

**Situation** : le bureau veut, pour son assemblée, la situation 2026 du réseau.

**Étapes** : l'analyste ouvre **Indicateurs du réseau**, choisit **2026**, note la date de calcul, puis exporte en **Excel** (A3, A4). Il signale dans sa note le nombre de mutuelles comptées (« Mutuelles comptées ») et les mutuelles masquées.

**Résultat attendu** : un tableau par mutuelle et des totaux par devise.

**Erreurs à éviter** : additionner des montants XAF et XOF ; présenter le total comme celui de toutes les mutuelles membres alors que certaines ne sont pas comptées.

## Cas 2 — Une mutuelle n'apparaît pas dans les indicateurs

**Situation** : la Mutuelle de Bafia est membre de la fédération mais absente des chiffres.

**Étapes** : vérifier dans **Mutuelles affiliées** si l'affiliation est en vigueur ou en attente ; si elle est en attente, demander à la mutuelle de l'accepter dans **Paramètres → Affiliations** ; si elle est en vigueur, vérifier dans **Par mutuelle** la mention « Moins de 10 adhérents : chiffres masqués ».

**Résultat attendu** : la cause est identifiée sans contourner le seuil de confidentialité.

## Cas 3 — Mission sur la gestion de la caisse

**Situation** : des écarts de caisse sont signalés à la Mutuelle Test.

**Étapes** : le superviseur ouvre une mission « Gestion financière et comptable » (B2), demande les derniers arrêtés de caisse en PDF (B4), émet la recommandation « Faire un arrêté de caisse chaque jour ouvré », priorité **Élevée**, échéance au 15/01 (B5).

**Résultat attendu** : la mutuelle répond, met en place l'arrêté quotidien et déclare la recommandation réalisée ; le superviseur la lève (B6).

## Cas 4 — Recommandation déclarée réalisée sans preuve

**Situation** : la mutuelle déclare réalisée la recommandation R2 sans transmettre le procès-verbal attendu.

**Étapes** : le superviseur clique sur **Rouvrir** avec le motif « Procès-verbal du conseil non transmis » (B6), puis écrit un message demandant le document (B4).

**Résultat attendu** : R2 revient « À traiter par la mutuelle » ; la mission ne peut pas être clôturée tant que R2 n'est pas levée ou retirée.

## Cas 5 — Un superviseur a changé de téléphone

**Situation** : M. Biyong ne reçoit plus ses codes de double authentification.

**Étapes** : l'administrateur ouvre **Équipe et accès → Rôle et accès** et clique sur **Réinitialiser la double authentification** (C2). À la connexion suivante, M. Biyong scanne un nouveau QR code.

**Erreurs à éviter** : partager le compte d'un collègue en attendant ; si la personne appartient aussi à une autre organisation, s'adresser à l'équipe MX-CONNECT.

# Partie 9 — Questions fréquentes

**1. Comment notre fédération obtient-elle un accès ?**
En contactant l'équipe MX-CONNECT, qui vérifie l'organisation et ouvre l'accès du premier administrateur. Il n'y a pas d'inscription libre.

**2. Pouvons-nous affilier nous-mêmes une mutuelle ?**
Non. La demande passe par l'équipe MX-CONNECT et la mutuelle doit l'accepter dans son back-office.

**3. Pouvons-nous voir la liste des adhérents d'une mutuelle ?**
Non. La fédération ne voit que des chiffres agrégés, jamais de donnée individuelle ni de santé.

**4. Pourquoi une mutuelle affiliée n'a-t-elle pas de chiffres ?**
Elle compte moins de 10 adhérents couverts (chiffres masqués), ou ses données sont momentanément indisponibles. Elle est alors exclue des totaux.

**5. Les chiffres sont-ils en temps réel ?**
Ils sont recalculés au plus toutes les 5 minutes ; la date du calcul est affichée.

**6. Pourquoi les montants ne sont-ils pas additionnés ?**
Les montants de devises différentes ne sont jamais additionnés ni convertis : ils sont présentés par devise.

**7. Comment est calculée la sinistralité ?**
Montant pris en charge par les mutuelles ÷ cotisations encaissées sur la période.

**8. Quelles années puis-je consulter ?**
L'année en cours et les deux années précédentes.

**9. Un analyste peut-il ouvrir une mission ?**
Non. Il consulte les missions et leurs documents ; seuls l'administrateur et le superviseur agissent.

**10. La mutuelle voit-elle nos messages et nos conclusions ?**
Oui : messages, documents, recommandations et conclusions de clôture sont visibles par la mutuelle concernée.

**11. Pourquoi ne puis-je pas clôturer la mission ?**
Au moins une recommandation est encore en attente : levez-la (si la mutuelle l'a déclarée réalisée) ou retirez-la avec un motif.

**12. Quels fichiers peut-on joindre ?**
Des PDF de 10 Mo au plus, sur une mission en cours.

**13. Une mission peut-elle être rouverte après clôture ?**
Non. Ouvrez une nouvelle mission si un suivi est nécessaire.

**14. Que se passe-t-il si une mutuelle met fin à son affiliation ?**
Elle sort des indicateurs et ses missions passent en lecture seule.

**15. J'ai perdu mon mot de passe et l'e-mail ne part pas.**
Demandez à l'administrateur un **Nouveau mot de passe provisoire** dans **Équipe et accès**.

**16. Puis-je appartenir à deux organisations ?**
Oui, avec un seul compte ; l'organisation en cours se choisit dans la liste **Organisation** de l'espace. Dans ce cas, seule l'équipe MX-CONNECT peut réinitialiser votre mot de passe ou votre double authentification.

**17. Le rapport mensuel n'arrive pas.**
Vérifiez que vous êtes abonné, testez avec **M'envoyer le rapport du mois dernier maintenant**, regardez vos courriers indésirables. Si l'écran indique que l'envoi d'e-mails n'est pas configuré, prévenez l'équipe MX-CONNECT.

**18. La plateforme peut-elle encaisser les cotisations fédérales ?**
Non. MX-CONNECT ne détient aucun fonds et n'encaisse rien pour le compte de la fédération.

# Partie 10 — Check-lists

## 10.1 Mise en service

- [ ] Premier administrateur connecté, mot de passe changé, double authentification activée
- [ ] Liste des mutuelles membres transmise à l'équipe MX-CONNECT
- [ ] Affiliations acceptées par les mutuelles (écran **Mutuelles affiliées**)
- [ ] Deuxième administrateur, superviseurs et analystes ajoutés
- [ ] Rapport mensuel activé par les personnes concernées

## 10.2 Chaque mois

- [ ] Indicateurs consultés ; mutuelles masquées ou indisponibles notées
- [ ] Missions en cours relues (nouveautés, échéances dépassées)
- [ ] Recommandations déclarées réalisées levées ou rouvertes

## 10.3 Chaque année

- [ ] Export Excel des indicateurs de l'année écoulée archivé
- [ ] Missions terminées clôturées avec conclusions
- [ ] Équipe revue : rôles à jour, comptes des personnes parties désactivés
- [ ] Jetons d'API revus ; jetons inutiles révoqués

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
