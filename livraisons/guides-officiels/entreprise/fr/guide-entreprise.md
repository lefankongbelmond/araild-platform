<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du guide MX-CONNECT ENTREPRISE |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les captures de ce guide ont été réalisées sur une copie de l'application, avec des **données fictives** (entreprise, salariés, mutuelle et montants d'exemple). Aucune donnée réelle n'y figure.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce guide

Ce guide s'adresse aux **entreprises et employeurs** qui font couvrir leurs salariés par une mutuelle de santé utilisant MX-CONNECT, au moyen d'un **contrat collectif** : direction, service des ressources humaines (RH), service de la paie et comptabilité. Il décrit la version **2027.01.11** de l'application.

**Comment lire les procédures** : les noms de menus, de boutons et de champs sont écrits **en gras**, tels qu'ils apparaissent à l'écran. Un chemin s'écrit **Menu → Écran**.

| Encadré | Signification |
|---|---|
| **Astuce** | Un conseil pour gagner du temps |
| **Attention** | Une erreur à éviter, une action définitive |
| **Bon à savoir** | Une règle de fonctionnement de l'application |

# Partie 1 — Présentation de MX-CONNECT ENTREPRISE

## 1.1 Ce que fait MX-CONNECT ENTREPRISE

MX-CONNECT ENTREPRISE est l'espace des employeurs, dans l'**espace organisation** de MX-CONNECT. Il permet de :

- consulter les **contrats collectifs** passés avec une ou plusieurs mutuelles partenaires : formule, part patronale, salariés rattachés ;
- connaître, pour chaque salarié, son **statut de couverture** (couvert, couverture suspendue, non couvert), sans aucun motif ni donnée de santé ;
- **demander à la mutuelle** l'ajout d'un nouveau salarié ou le retrait d'un salarié qui part ;
- recevoir les **appels de cotisation groupés** de la mutuelle et suivre leur règlement ;
- suivre un **tableau de bord RH** (salariés couverts, parts de cotisation, appels, retards) et l'exporter ;
- recevoir un **rapport mensuel par e-mail** ;
- gérer l'**équipe** de l'entreprise et relier ses outils par **API**, en lecture seule.

## 1.2 Comment fonctionne un contrat collectif

1. L'entreprise et la mutuelle conviennent d'un partenariat. L'équipe MX-CONNECT l'enregistre ; la **mutuelle l'accepte** dans son back-office.
2. La **mutuelle** crée le contrat collectif : formule de garantie, **part patronale** (pourcentage de la cotisation payé par l'employeur), date de début.
3. La **mutuelle** inscrit chaque salarié comme adhérent, enregistre sa souscription à la formule du contrat, puis le **rattache** au contrat avec son **matricule**.
4. Ensuite, l'entreprise **demande** les ajouts et retraits depuis son espace ; la mutuelle les applique ou les refuse avec un motif.
5. La mutuelle émet des **appels de cotisation groupés** ; l'entreprise règle **directement à la mutuelle**, qui enregistre le versement.

## 1.3 Les principes à connaître

1. **Aucune donnée de santé** : l'entreprise ne voit ni les soins, ni les remboursements, ni les ayants droit de ses salariés.
2. **Statut sans motif** : « Le statut de couverture est indiqué sans motif. »
3. **La mutuelle décide** : l'entreprise demande, la mutuelle inscrit, rattache, retire et encaisse.
4. **MX-CONNECT ne reçoit aucun paiement** : les versements se font à la mutuelle (virement, chèque, Mobile Money, espèces) en rappelant la référence de l'appel.
5. **Pas de conversion de devises** : les montants sont présentés par devise.
6. **Un compte par personne**, avec double authentification obligatoire.

## 1.4 Ce qui n'existe pas dans cette version

Pour éviter toute confusion : l'entreprise **ne peut pas** inscrire elle-même un salarié comme adhérent, modifier un contrat, changer la part patronale, payer en ligne, ni voir les ayants droit, les soins ou les remboursements de ses salariés. Il n'y a pas d'import de liste de salariés depuis l'espace de l'entreprise (l'import se fait par la mutuelle). La demande de partenariat ne se fait pas depuis l'espace : elle passe par l'équipe MX-CONNECT et la mutuelle.

# Partie 2 — Accès à la plateforme

## 2.1 Obtenir un premier accès

Il n'y a **pas d'inscription libre**. L'équipe MX-CONNECT vérifie l'entreprise, la crée sur la plateforme, puis ouvre l'accès du premier **Administrateur de l'entreprise**, qui reçoit l'adresse `https://m.araild.com/espace-organisation/connexion`, son identifiant (adresse e-mail) et un **mot de passe provisoire**.

Pour demander un accès : mxconnect@araild.com ou WhatsApp +237 650 708 330.

## 2.2 Se connecter

**Chemin** : `https://m.araild.com/espace-organisation/connexion`.

1. Saisissez votre **Adresse e-mail** et votre **Mot de passe**.
2. Cochez **Rester connecté sur cet appareil** seulement sur un appareil personnel.
3. Cliquez sur **Se connecter**, puis saisissez le **Code à 6 chiffres** de votre application d'authentification et **Valider**.

**Résultat attendu** : le **Tableau de bord** de l'entreprise s'affiche.

## 2.3 Première connexion

À la première connexion, l'écran **Choisissez votre mot de passe** demande le **Mot de passe provisoire**, puis un **Nouveau mot de passe** (10 caractères au moins, lettres et chiffres) à **Confirmer** ; cliquez sur **Enregistrer et continuer**.

L'écran **Double authentification** s'ouvre ensuite : installez **Google Authenticator** ou **Microsoft Authenticator** sur votre téléphone, scannez le QR code (ou saisissez la clé avec « Saisir une clé »), saisissez le code à 6 chiffres puis **Valider**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les écrans de connexion, de première connexion et de double authentification sont les mêmes pour toutes les organisations ; ils sont illustrés dans le guide MX-CONNECT FEDERATION (partie 2).
:::

## 2.4 Mot de passe oublié

Sur l'écran de connexion, cliquez sur **Mot de passe oublié ?**, indiquez l'adresse e-mail du compte, puis **Recevoir le lien** (valable **60 minutes**). Si l'envoi d'e-mails n'est pas configuré, demandez à l'administrateur de l'entreprise un **Nouveau mot de passe provisoire** depuis **Équipe et accès**.

## 2.5 Plusieurs organisations, langue et « Mes espaces »

- Une même personne peut avoir accès à plusieurs organisations avec un seul compte : l'organisation en cours se choisit dans la liste **Organisation** de l'espace (affichée seulement si vous en avez plusieurs).
- La **langue** se change avec le sélecteur de l'en-tête (**FR**…).
- **Mes espaces** regroupe vos autres espaces MX-CONNECT (par exemple votre compte du réseau social), chacun avec sa propre connexion.

# Partie 3 — Rôles et permissions

## 3.1 Les rôles de l'équipe

| Rôle (libellé de l'application) | Pour qui | Ce qu'il fait |
|---|---|---|
| **Administrateur de l'entreprise** | Directeur, DRH | Tout, y compris l'équipe et les jetons d'API |
| **Gestionnaire RH** | Chargé du personnel, gestionnaire de paie | Consulte et demande les ajouts et retraits de salariés |
| **Lecture seule** | Comptable, contrôleur de gestion, délégué du personnel désigné | Consulte, sans rien demander ni modifier |

## 3.2 Droits de chaque rôle

<!-- INCLURE matrice-entreprise.md -->

## 3.3 Bonnes pratiques

- Gardez **au moins deux administrateurs** actifs : l'application refuse de retirer le dernier administrateur actif.
- Confiez les demandes d'ajout et de retrait au **Gestionnaire RH** qui suit les entrées et sorties du personnel.
- Désactivez sans attendre l'accès d'une personne qui quitte l'entreprise.

# Partie 4 — Guide pratique

# Chapitre A — Suivre la couverture des salariés

## A1 — Le tableau de bord

**Objectif** : voir l'essentiel en un coup d'œil. **Profils** : tous.

**Chemin** : **Tableau de bord**.

![Tableau de bord de l'entreprise (données fictives)](../captures/e-tableau-de-bord.png){width=16cm}

Le tableau de bord affiche : **Salariés couverts** (sur le nombre de salariés rattachés), **Couverture suspendue** (cotisations en retard ou adhésion suspendue), **Demandes en attente** (ajouts et retraits à traiter par les mutuelles), **Appels en retard** (date limite passée, reste à régler) et **Membres de l'équipe**. Les boutons **Voir le tableau de bord RH** et **Voir les contrats et salariés** mènent aux écrans détaillés ; le cadre **Rapport mensuel par e-mail** est décrit en A7.

## A2 — Les contrats et salariés

**Objectif** : retrouver ses contrats collectifs. **Profils** : tous.

**Chemin** : **Contrats et salariés**.

![Contrats et salariés](../captures/e-contrats.png){width=16cm}

Chaque contrat indique la mutuelle, sa référence (**CC-AAAA-NNN**), la formule, la **part patronale**, la date de début, le nombre de salariés, les demandes en attente et l'état du contrat (**En vigueur**, suspendu ou terminé).

## A3 — La fiche d'un contrat

**Chemin** : **Contrats et salariés** → cliquer sur le contrat.

![Fiche d'un contrat collectif (données fictives)](../captures/e-contrat.png){width=16cm}

En tête : la formule, la part patronale, la date de début et l'état. Quatre chiffres : le nombre de salariés rattachés (libellé **Salariés couverts**), **Cotisations par échéance** (total d'une échéance pour tous les salariés), **Part patronale** et **Part salariale** par échéance.

La liste **Salariés** donne, pour chacun : nom, **Matricule**, date de rattachement, statut de couverture et partage **employeur … · salarié …** de sa cotisation.

| Statut affiché | Signification |
|---|---|
| **Couvert** | Le salarié bénéficie de sa couverture |
| **Couverture suspendue** | Cotisations en retard ou adhésion suspendue par la mutuelle |
| **Non couvert** | Pas de souscription en vigueur sur la formule du contrat |

::: {custom-style="BonASavoir"}
**Bon à savoir —** le statut est donné **sans motif**. Pour connaître la raison d'une couverture suspendue, adressez-vous à la mutuelle ; le salarié peut aussi consulter sa situation dans son portail adhérent (« Mon adhésion »).
:::

::: {custom-style="Attention"}
**Attention —** une couverture suspendue se rétablit d'abord par le **règlement des cotisations en retard** (appels de cotisation, chapitre B). Vérifiez le tableau de bord RH avant chaque échéance de paie.
:::

## A4 — Demander l'ajout d'un salarié

**Profils** : Administrateur, Gestionnaire RH. **Prérequis** : contrat **En vigueur**.

**Chemin** : fiche du contrat → **Demander l'ajout d'un salarié**.

![Demande d'ajout d'un salarié](../captures/e-ajout.png){width=16cm}

1. Saisissez le **Matricule** (40 caractères au plus), le **Nom**, le **Prénom**, la **Date de naissance** et le **Sexe**.
2. Indiquez, si besoin, le **Téléphone** et la **Date d'entrée souhaitée**.
3. Ajoutez un **Message à la mutuelle** si nécessaire (sans information de santé).
4. Cliquez sur **Envoyer la demande**.

**Résultat attendu** : la demande apparaît dans **Demandes** avec l'état **En attente de la mutuelle**. La mutuelle inscrit le salarié (s'il n'est pas encore adhérent), enregistre sa souscription puis le rattache au contrat : la demande passe **Appliquée** et le salarié apparaît dans la liste.

**Erreurs fréquentes** : « Le matricule … est déjà utilisé dans ce contrat. » ; « Une demande d'ajout est déjà en attente pour le matricule … » ; « Ce contrat n'est pas en vigueur : aucune demande possible. »

## A5 — Demander le retrait d'un salarié

**Profils** : Administrateur, Gestionnaire RH.

**Chemin** : fiche du contrat → sous le nom du salarié, **Demander le retrait**.

![Demande de retrait d'un salarié](../captures/e-retrait.png){width=16cm}

1. Indiquez la **Date de sortie** (pas avant la date de rattachement).
2. Saisissez le **Motif** (5 caractères au moins), par exemple « Fin de contrat de travail ».
3. Cliquez sur **Envoyer la demande**.

**Résultat attendu** : demande **En attente de la mutuelle** ; une fois appliquée, le salarié sort du contrat à la date demandée. Le lien **Demander le retrait** n'apparaît plus pour un salarié qui a déjà une demande en attente.

::: {custom-style="Attention"}
**Attention —** le retrait sort le salarié du **contrat collectif** ; c'est la mutuelle qui décide de la suite de son adhésion à titre individuel. Prévenez le salarié avant sa sortie.
:::

## A6 — Suivre et retirer ses demandes

**Chemin** : fiche du contrat → **Demandes**.

| État | Signification |
|---|---|
| **En attente de la mutuelle** | À traiter par la mutuelle ; peut encore être retirée (**Retirer**) |
| **Appliquée** | La mutuelle a rattaché ou retiré le salarié |
| **Refusée** | La mutuelle a refusé ; lire **Réponse de la mutuelle** |
| **Retirée par l'entreprise** | Annulée par l'entreprise avant traitement |

**Erreur fréquente** : « Cette demande a déjà été traitée. » (la mutuelle a décidé entre-temps).

## A7 — Le rapport mensuel par e-mail

**Profils** : tous, chacun pour soi. **Chemin** : **Tableau de bord** → cadre **Rapport mensuel par e-mail**.

1. **Recevoir chaque mois** : le tableau de bord RH de l'année à date (salariés couverts, demandes, appels de cotisation) est envoyé au début de chaque mois, uniquement en totaux.
2. **M'envoyer le rapport du mois dernier maintenant** : pour vérifier la réception.
3. **Ne plus recevoir** : pour arrêter.

Si l'écran indique que l'envoi d'e-mails n'est pas encore configuré, votre choix est gardé mais aucun rapport ne part.

# Chapitre B — Appels de cotisation

## B1 — Comprendre un appel groupé

La mutuelle regroupe dans un **appel de cotisation groupé** (référence **APG-AAAA-NNNNN**) les échéances non réglées de vos salariés sur une période (12 mois au plus). Deux formules existent :

- **Cotisation entière (part salariale précomptée par l'employeur)** : l'entreprise règle toute la cotisation et retient la part salariale sur la paie ;
- **Part patronale seulement** : l'entreprise ne règle que sa part ; chaque salarié règle la sienne au guichet de la mutuelle.

| État de l'appel | Signification |
|---|---|
| **Émis, en attente de règlement** | Aucun versement enregistré |
| **Réglé en partie** | Une partie seulement a été enregistrée |
| **Réglé** | Tout le montant appelé est enregistré |
| **Annulé** | Annulé par la mutuelle (sans règlement) |

## B2 — Consulter un appel

**Profils** : tous. **Chemin** : fiche du contrat → **Appels de cotisation** → cliquer sur l'appel.

![Appel de cotisation réglé en partie (données fictives)](../captures/e-appel-partiel.png){width=16cm}

L'appel indique la période, la formule, la date **à régler avant le**, le **Montant appelé**, le **Réglé**, le **Reste à régler** et le nombre d'**Échéances appelées**. La liste détaille chaque échéance : salarié et matricule, mois, part employeur et part salarié, montant et montant réglé.

## B3 — Régler un appel

1. Notez le **Reste à régler** et la référence **APG-…**.
2. Réglez **directement à la mutuelle** (virement, chèque ou Mobile Money) en rappelant la référence.
3. Transmettez la preuve du versement à la mutuelle, qui l'**enregistre** dès réception.

**Résultat attendu** : l'appel passe **Réglé en partie** ou **Réglé** ; les couvertures suspendues pour retard se rétablissent quand les échéances sont réglées.

::: {custom-style="Attention"}
**Attention —** « MX-CONNECT ne reçoit aucun paiement : la mutuelle enregistre votre versement dès réception. » Ne versez jamais d'argent à une personne qui se présenterait au nom de MX-CONNECT.
:::

## B4 — Exporter un appel (CSV)

**Chemin** : fiche de l'appel → **Exporter (CSV)**. Le fichier reprend les échéances appelées (salarié, matricule, mois, parts, montants), utile pour le rapprochement avec la paie. Il ne contient aucun code adhérent ni donnée de santé.

![Appel entièrement réglé](../captures/e-appel-regle.png){width=16cm}

# Chapitre C — Tableau de bord RH

## C1 — Lire le tableau de bord RH

**Profils** : tous. **Chemin** : **Tableau de bord RH**.

![Tableau de bord RH (données fictives)](../captures/e-tableau-rh.png){width=16cm}

1. Choisissez l'**Année** (année en cours ou deux années précédentes).
2. Lisez la situation des salariés **à ce jour** et les appels **dont la période commence dans l'année** ; les chiffres sont actualisés toutes les 2 minutes.

| Indicateur | Définition affichée |
|---|---|
| **Salariés couverts** | Sur le nombre de salariés rattachés |
| **Couverture suspendue** | Cotisations en retard ou adhésion suspendue |
| **Non couverts** | Sans souscription en vigueur sur la formule du contrat |
| **Demandes en attente** | Et nombre de demandes appliquées et refusées dans l'année |
| **Contrats en vigueur** | Et contrats suspendus |
| **Mutuelles partenaires** | Mutuelles avec un partenariat en vigueur |
| **Entrées / Sorties dans l'année** | Salariés rattachés ou sortis dans l'année |
| **Cotisations par échéance, Part patronale, Part salariale** | Salariés rattachés, contrats non terminés |
| **Appels de l'année, Montant appelé, Réglé, Reste à régler** | Appels non annulés ; taux de règlement |
| **Appels en retard** | Date limite passée et reste à régler |

Le graphique **Appelé et réglé par mois d'échéance** est suivi de son tableau ; le cadre **Par mutuelle** détaille chaque mutuelle partenaire.

## C2 — Exporter le tableau de bord RH

**Chemin** : **Tableau de bord RH** → **Excel** ou **CSV**. Le fichier reprend les totaux de l'année ; il ne contient aucune donnée de santé.

# Chapitre D — Administrer l'espace

## D1 — L'équipe et les accès

**Profil** : Administrateur. **Chemin** : **Équipe et accès**.

![Équipe et accès de l'entreprise](../captures/e-equipe.png){width=16cm}

- **Ajouter une personne** : **Prénom**, **Nom**, **E-mail (identifiant)**, **Téléphone**, **Rôle** (**Administrateur de l'entreprise**, **Gestionnaire RH**, **Lecture seule**), puis **Ajouter**. Le mot de passe provisoire est affiché **une seule fois** dans le cadre **Accès à transmettre**.
- **Rôle et accès** sous le nom d'une personne : changer le **Rôle**, **Désactiver l'accès** / **Rétablir l'accès**, **Nouveau mot de passe provisoire**, **Réinitialiser la double authentification**.

**Erreurs fréquentes** : « Il faut au moins un autre administrateur actif dans l'organisation. » ; « Cette personne a aussi accès à une autre organisation : seule l'équipe MX-CONNECT peut réinitialiser son mot de passe ou sa double authentification. »

::: {custom-style="Attention"}
**Attention —** transmettez le mot de passe provisoire directement à la personne, jamais dans un groupe de discussion.
:::

## D2 — Mes paramètres

**Profils** : tous. **Chemin** : **Paramètres**.

![Paramètres du compte](../captures/e-parametres.png){width=16cm}

**Mes informations** (prénom, nom, téléphone ; l'e-mail ne se change que par l'administrateur), **Mot de passe** (actuel, nouveau, confirmation) et **Mes organisations**.

## D3 — Relier un outil par API

**Profil** : Administrateur. **Chemin** : **API**.

![Accès par API de l'entreprise](../captures/e-api.png){width=16cm}

1. Donnez un **Nom (usage)** au jeton (par exemple « logiciel de paie »).
2. Choisissez la **Validité** : 30, 90 ou 365 jours.
3. Cochez les **Données accessibles** : **Tableau de bord RH (totaux de l'année)** et/ou **Contrats collectifs (sans salarié nommé)**.
4. Cliquez sur **Créer le jeton** et copiez-le : il n'est **affiché qu'une seule fois**.

**Révoquer** coupe immédiatement un jeton. Documentation : `https://m.araild.com/developpeurs/api`. Lecture seule, 60 requêtes par minute, jamais de donnée nominative d'adhérent ni de santé.

# Partie 5 — Circuits de travail

## W1 — Mise en place d'un contrat collectif

| Étape | Acteur | Action |
|---|---|---|
| 1 | Entreprise et mutuelle | Conviennent de la formule et de la part patronale |
| 2 | Équipe MX-CONNECT | Crée l'entreprise, enregistre le partenariat, ouvre le premier accès |
| 3 | Mutuelle | Accepte le partenariat, crée le contrat collectif |
| 4 | Entreprise (RH) | Transmet la liste des salariés à la mutuelle (matricule, identité) |
| 5 | Mutuelle | Inscrit les salariés, enregistre et valide les souscriptions, les rattache |
| 6 | Entreprise | Vérifie la liste et les statuts dans **Contrats et salariés** |

## W2 — Arrivée d'un salarié

1. Le Gestionnaire RH **demande l'ajout** (A4) dès l'embauche.
2. La mutuelle inscrit le salarié et le rattache : la demande passe **Appliquée**.
3. Le Gestionnaire RH vérifie le statut **Couvert** du salarié.

## W3 — Départ d'un salarié

1. Le Gestionnaire RH **demande le retrait** (A5) avec la date de sortie et le motif.
2. La mutuelle applique le retrait.
3. Le service de la paie arrête la retenue de la part salariale à la date de sortie.

## W4 — Appel trimestriel de cotisation

1. La mutuelle émet l'appel ; il apparaît dans la fiche du contrat.
2. Le service de la paie exporte l'appel (CSV) et rapproche avec la paie.
3. L'entreprise règle à la mutuelle en rappelant la référence **APG-…**.
4. La mutuelle enregistre le versement ; l'appel passe **Réglé**.
5. Le DRH vérifie qu'aucun appel n'est en retard ni aucune couverture suspendue.

# Partie 6 — Tableaux de bord et suivis

| Écran | Contenu | Exports |
|---|---|---|
| **Tableau de bord** | Salariés couverts, couvertures suspendues, demandes en attente, appels en retard, équipe | — |
| **Contrats et salariés** | Contrats, salariés, statuts, parts, demandes, appels | — |
| **Fiche d'un appel** | Échéances appelées, réglé, reste | CSV |
| **Tableau de bord RH** | Salariés, demandes, contrats, parts, appels, évolution mensuelle, par mutuelle | Excel, CSV |
| **Rapport mensuel** | Tableau de bord RH de l'année à date, par e-mail | — |
| **API** | Tableau de bord RH et contrats en JSON | Lecture par jeton |

# Partie 7 — Sécurité et confidentialité

1. **Pas de données de santé** : l'entreprise ne voit ni soins, ni remboursements, ni ayants droit. Ne demandez jamais à la mutuelle d'informations médicales sur un salarié.
2. **Statut sans motif** : n'utilisez pas le statut de couverture pour une décision disciplinaire ou d'embauche.
3. **Données personnelles des salariés** : transmettez à la mutuelle seulement l'identité utile (matricule, nom, prénom, date de naissance, sexe, téléphone).
4. **Comptes** : un compte par personne, double authentification obligatoire, aucun partage de mot de passe ; désactivez les comptes des personnes parties.
5. **Paiements** : réglez uniquement la mutuelle, en rappelant la référence de l'appel ; MX-CONNECT ne reçoit aucun paiement.
6. **Jetons d'API** : à garder comme des mots de passe, à révoquer en cas de doute.
7. **Cadre légal** : l'entreprise reste responsable des données de ses salariés, conformément aux règles en vigueur au Cameroun sur la protection des données personnelles et au droit du travail.

# Partie 8 — Cas pratiques

Les noms, matricules et montants sont des **exemples fictifs**.

## Cas 1 — Embauche d'une nouvelle salariée

**Situation** : Nadège Ewane rejoint l'entreprise le 2 janvier.

**Étapes** : la Gestionnaire RH ouvre le contrat et remplit **Demander l'ajout d'un salarié** : matricule MAT-0113, nom, prénom, date de naissance, sexe, date d'entrée souhaitée 02/01 (A4).

**Résultat attendu** : demande **En attente de la mutuelle**, puis **Appliquée** ; Mme Ewane apparaît dans la liste des salariés.

**Erreurs à éviter** : réutiliser le matricule d'un salarié encore rattaché ; joindre un certificat médical.

## Cas 2 — Démission d'un salarié

**Situation** : M. Yves Ndjock démissionne au 31 décembre.

**Étapes** : **Demander le retrait** sous son nom, date de sortie 31/12, motif « Démission au 31/12 » (A5).

**Résultat attendu** : demande en attente ; après application, M. Ndjock n'est plus rattaché ; la paie arrête la retenue.

## Cas 3 — Plusieurs salariés en « Couverture suspendue »

**Situation** : le tableau de bord affiche 3 couvertures suspendues.

**Étapes** : ouvrir **Tableau de bord RH** et vérifier **Appels en retard** ; ouvrir l'appel concerné (B2) : il reste 5 000 FCFA à régler. Régler le reste à la mutuelle en rappelant la référence (B3). Pour un salarié rattaché récemment, demander à la mutuelle si des échéances antérieures restent dues.

**Résultat attendu** : après enregistrement du versement par la mutuelle, les statuts redeviennent **Couvert**.

## Cas 4 — Une demande d'ajout refusée

**Situation** : la demande pour Linda Fotso est **Refusée** avec la réponse « Stagiaire : non éligible au contrat collectif ».

**Étapes** : lire la **Réponse de la mutuelle** (A6) ; si la situation change (embauche définitive), envoyer une nouvelle demande.

## Cas 5 — Rapprochement de l'appel avec la paie

**Situation** : le comptable prépare la paie de décembre.

**Étapes** : il ouvre l'appel APG-… du trimestre, clique sur **Exporter (CSV)** (B4), compare les parts salariales avec les retenues sur bulletin, puis transmet le reste à régler au DAF.

**Résultat attendu** : retenues et versements cohérents avec l'appel.

# Partie 9 — Questions fréquentes

**1. Comment notre entreprise obtient-elle un accès ?**
En contactant l'équipe MX-CONNECT. Il n'y a pas d'inscription libre ; la mutuelle doit aussi accepter le partenariat.

**2. Pouvons-nous inscrire nous-mêmes un salarié ?**
Non. Vous demandez l'ajout ; la mutuelle inscrit le salarié, enregistre sa souscription et le rattache.

**3. Pourquoi un salarié est-il en « Couverture suspendue » ?**
Cotisations en retard ou adhésion suspendue par la mutuelle. Le motif n'est pas affiché : vérifiez vos appels en retard, puis interrogez la mutuelle.

**4. Que signifie « Non couvert » ?**
Le salarié n'a pas de souscription en vigueur sur la formule du contrat ; contactez la mutuelle.

**5. Pouvons-nous voir les soins ou remboursements de nos salariés ?**
Non, jamais. Aucune donnée de santé n'est transmise à l'entreprise.

**6. Pouvons-nous payer en ligne ?**
Non. Les versements se font directement à la mutuelle ; elle les enregistre dans la plateforme.

**7. Nous avons payé mais l'appel est toujours « Émis ».**
La mutuelle n'a pas encore enregistré le versement : transmettez-lui la preuve et la référence de l'appel.

**8. Comment est calculée la part patronale ?**
C'est le pourcentage du contrat appliqué à la cotisation de chaque salarié ; le reste est la part salariale.

**9. Peut-on modifier la part patronale ?**
Seulement la mutuelle, d'un commun accord ; le changement est tracé dans l'historique du contrat.

**10. Un Gestionnaire RH peut-il gérer l'équipe ?**
Non. Seul l'administrateur gère l'équipe et les jetons d'API.

**11. Que voit un utilisateur « Lecture seule » ?**
Tous les écrans de consultation et les exports, sans formulaires de demande.

**12. Peut-on annuler une demande envoyée par erreur ?**
Oui, tant qu'elle est **En attente de la mutuelle** : bouton **Retirer**.

**13. Pourquoi « Demander le retrait » n'apparaît-il pas pour un salarié ?**
Une demande est déjà en attente pour lui, ou le contrat n'est pas en vigueur.

**14. Nous travaillons avec deux mutuelles.**
Chaque contrat apparaît séparément ; le tableau de bord RH présente le total et le détail **Par mutuelle**, montants par devise.

**15. Le salarié peut-il consulter sa couverture ?**
Oui, dans son portail adhérent (« Mon adhésion ») s'il l'a activé auprès de la mutuelle.

**16. J'ai perdu mon mot de passe et l'e-mail ne part pas.**
Demandez à l'administrateur un **Nouveau mot de passe provisoire** dans **Équipe et accès**.

**17. Les chiffres du tableau de bord RH sont-ils à jour ?**
Ils sont recalculés au plus toutes les 2 minutes ; la date du calcul est affichée.

# Partie 10 — Check-lists

## 10.1 Mise en service

- [ ] Premier administrateur connecté, mot de passe changé, double authentification activée
- [ ] Partenariat accepté par la mutuelle ; contrat collectif visible dans **Contrats et salariés**
- [ ] Liste des salariés vérifiée (matricules, statuts)
- [ ] Gestionnaire RH et utilisateurs en lecture seule ajoutés

## 10.2 À chaque entrée ou sortie de personnel

- [ ] Demande d'ajout ou de retrait envoyée le jour même
- [ ] Demande suivie jusqu'à « Appliquée »
- [ ] Paie mise à jour (retenue de la part salariale)

## 10.3 Chaque mois

- [ ] Tableau de bord consulté : couvertures suspendues, appels en retard
- [ ] Appels reçus exportés et rapprochés avec la paie
- [ ] Versements faits à la mutuelle avec la référence de l'appel

## 10.4 Chaque année

- [ ] Export Excel du tableau de bord RH archivé
- [ ] Équipe revue ; comptes des personnes parties désactivés
- [ ] Jetons d'API revus ; jetons inutiles révoqués

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
