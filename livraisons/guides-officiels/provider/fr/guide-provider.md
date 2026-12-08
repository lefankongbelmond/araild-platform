<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du guide MX-CONNECT PROVIDER |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les captures de ce guide ont été réalisées sur une copie de l'application, avec des **données fictives** (établissement, personnel, patients et montants d'exemple). Aucune donnée réelle n'y figure.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce guide

Ce guide s'adresse aux **établissements de soins conventionnés** par une ou plusieurs mutuelles utilisant MX-CONNECT : hôpitaux, cliniques, centres de santé, pharmacies et laboratoires. Il décrit la version **2027.01.11** de l'application.

**Comment lire les procédures** : les noms de menus, de boutons et de champs sont écrits **en gras**, tels qu'ils apparaissent à l'écran. Un chemin s'écrit **Menu → Écran**.

| Encadré | Signification |
|---|---|
| **Astuce** | Un conseil pour gagner du temps |
| **Attention** | Une erreur à éviter, une action définitive |
| **Bon à savoir** | Une règle de fonctionnement de l'application |
| **Données de santé** | Une information couverte par le secret médical |

# Partie 1 — Présentation de MX-CONNECT PROVIDER

## 1.1 Ce que fait MX-CONNECT PROVIDER

MX-CONNECT PROVIDER est l'espace des établissements de soins. Avec **un seul compte**, votre personnel travaille avec **toutes les mutuelles** qui ont conventionné votre établissement :

- vérifier les droits d'un patient adhérent (carte, QR code ou recherche encadrée) et voir sa couverture ;
- estimer la prise en charge avant les soins ;
- déclarer les soins réalisés, les accords préalables, les délivrances en pharmacie et les hospitalisations ;
- signaler les ruptures de stock ;
- facturer la part des mutuelles (tiers payant) et suivre le contrôle puis le paiement ;
- échanger avec chaque mutuelle sur une facture ;
- gérer la fiche de l'établissement, ses documents et son personnel.

## 1.2 Deux espaces qui travaillent ensemble

| Espace | Adresse | Ce qu'on y fait |
|---|---|---|
| **Espace prestataire** (central) | `https://m.araild.com/espace-prestataire` | Connexion, tableau de bord de toutes les mutuelles, établissement, documents, personnel, conventions, avis |
| **Portail de chaque mutuelle** | adresse de la mutuelle, par exemple `https://<mutuelle>.m.araild.com/prestataire` | Vérification des droits, déclarations, accords, pharmacie, séjours, ruptures, factures, messages |

Vous ne vous connectez qu'à l'espace prestataire. Le bouton **Ouvrir le portail** vous fait entrer dans le portail d'une mutuelle avec votre compte, sans nouvelle connexion : le lien d'entrée est à usage unique et expire après 60 secondes.

## 1.3 Les principes à connaître

1. **Les données des adhérents restent chez chaque mutuelle.** Votre établissement ne voit que ce qui est nécessaire aux soins, et jamais les soins faits ailleurs.
2. **Une urgence n'est jamais bloquée** : soignez d'abord, déclarez ensuite en cochant **Urgence**.
3. **Validée ne veut pas dire payée** : une prise en charge validée se facture ; une facture validée attend le paiement, effectué par la mutuelle hors de la plateforme.
4. **MX-CONNECT ne détient aucun fonds** et ne paie rien : la mutuelle vous paie (virement, Mobile Money, espèces) et enregistre la référence du paiement.
5. **Aucun diagnostic** dans les déclarations, factures et messages ; la justification médicale d'un accord préalable n'est lue que par les personnes habilitées de la mutuelle.
6. **Pas de vérification hors connexion** : sans Internet, les droits ne peuvent pas être vérifiés — ce n'est jamais une raison de retarder un acte urgent.
7. **Chaque action est faite au nom de la personne** connectée : un compte par personne, double authentification obligatoire.

## 1.4 Ce qui n'existe pas dans cette version

Pour éviter toute confusion : la feuille de soins électronique, le codage des diagnostics (CIM-10), la transmission des résultats d'examens, la prise de rendez-vous et le travail hors connexion **ne sont pas disponibles** dans MX-CONNECT PROVIDER.

# Partie 2 — Accès à la plateforme

## 2.1 Inscrire son établissement (première fois)

**Chemin** : `https://m.araild.com/espace-prestataire` → **Inscrire mon établissement**.

![Inscription d'un établissement](../captures/p-inscription.png){width=14cm}

1. **L'établissement** : nom, **Type de structure** (Hôpital, Clinique, Centre de santé, Pharmacie, Laboratoire, Autre), n° d'agrément s'il est attribué, pays, localité, téléphone et e-mail.
2. **Vous, responsable du compte** : prénom, nom, e-mail (identifiant de connexion), téléphone, mot de passe (10 caractères au moins, lettres et chiffres).
3. **Demandes d'affiliation** (facultatif) : cochez les mutuelles avec lesquelles vous souhaitez travailler ; seules les mutuelles du pays de l'établissement reçoivent la demande. Un **message aux mutuelles** peut présenter vos spécialités, services et horaires.
4. Cochez l'attestation, puis **Créer mon compte et inscrire l'établissement**.

**Résultat attendu** : votre compte d'**administrateur de l'établissement** est créé. L'établissement n'est reconnu qu'après l'acceptation d'une demande d'affiliation par une mutuelle, qui vérifie votre agrément et établit la convention.

::: {custom-style="BonASavoir"}
**Bon à savoir —** si une mutuelle vous a déjà conventionné, elle peut ouvrir elle-même l'accès du responsable de votre établissement : vous recevez alors un mot de passe provisoire à remplacer à la première connexion.
:::

## 2.2 Se connecter

**Chemin** : `https://m.araild.com/espace-prestataire` (ou **Se connecter → Espace prestataire**).

![Connexion à l'espace prestataire](../captures/p-connexion.png){width=15cm}

1. Saisissez votre **Adresse e-mail** et votre **Mot de passe**, puis **Se connecter**.
2. Saisissez le **Code à 6 chiffres** de votre application d'authentification, puis **Valider**.

![Double authentification](../captures/p-verification.png){width=13cm}

**Première connexion** : si votre compte a un mot de passe provisoire, choisissez votre mot de passe personnel. Puis activez la double authentification : installez Google Authenticator ou Microsoft Authenticator sur votre téléphone, scannez le QR code (ou saisissez la clé affichée), puis saisissez le code à 6 chiffres.

::: {custom-style="Attention"}
**Attention —** ne communiquez jamais votre mot de passe ni vos codes, même à un collègue ou à une personne qui se présente comme l'équipe MX-CONNECT. Chaque personne a son propre compte.
:::

**Mot de passe oublié** : **Mot de passe oublié ?** envoie un lien valable 60 minutes. Si l'envoi d'e-mails n'est pas configuré sur la plateforme, un message vous invite à demander à l'administrateur de votre établissement de réinitialiser votre mot de passe (**Personnel et utilisateurs**). **Téléphone perdu** : l'administrateur réinitialise aussi votre double authentification.

## 2.3 Plusieurs établissements

Une même personne peut travailler pour plusieurs établissements : un sélecteur permet de choisir l'établissement en cours. La page **Paramètres du compte** liste vos établissements et votre rôle dans chacun.

## 2.4 Langue et autres espaces

Le sélecteur de langue est présent dans l'en-tête. Si vous avez aussi un compte membre MX-CONNECT, la page **Mes espaces** permet de relier vos espaces pour passer de l'un à l'autre (chaque espace garde sa propre connexion).

## 2.5 Installer l'application MX-CONNECT PRO

**Chemin** : **Espace prestataire → Installer** (adresse `/espace-prestataire/installer`).

![Installer MX-CONNECT PRO](../captures/p-installer.png){width=15cm}

L'application s'installe sur un ordinateur ou un téléphone Android depuis le navigateur. Elle ouvre l'espace prestataire avec votre connexion habituelle et la double authentification. **Aucune donnée de patient n'est enregistrée sur l'appareil** et les droits ne se vérifient jamais hors ligne.

# Partie 3 — Rôles et permissions

## 3.1 Les rôles du personnel

| Rôle | Usage habituel |
|---|---|
| **Administrateur de l'établissement** | Tous les droits, dont le personnel et les coordonnées bancaires |
| **Médecin**, **Infirmier / infirmière**, **Sage-femme**, **Pharmacien**, **Technicien de laboratoire** | Vérifier les droits et déclarer les soins |
| **Caissier / accueil** | Vérifier les droits, consulter prises en charge et factures |
| **Agent de facturation** | Facturer (bordereaux), suivre les paiements, échanger avec les mutuelles |
| **Gestionnaire administratif** | Fiche de l'établissement, documents, affiliations, suivi |

## 3.2 Droits par défaut de chaque rôle

Abréviations : **Adm.** Administrateur · **Méd.** Médecin · **Inf.** Infirmier · **S.-f.** Sage-femme · **Pharm.** Pharmacien · **Labo** Technicien de laboratoire · **Accueil** Caissier / accueil · **Fact.** Agent de facturation · **Gest.** Gestionnaire administratif.

<!-- INCLURE matrice-provider.md -->

**Droits ajustés par personne** : l'administrateur peut cocher ou décocher des droits pour une personne précise, en plus de son rôle. Le droit **Gérer le personnel et les droits** reste lié au rôle Administrateur.

## 3.3 Ce que chaque droit ouvre dans le portail des mutuelles

| Droit | Écrans du portail |
|---|---|
| Vérifier les droits d'un adhérent | Vérifier les droits, recherche sans carte, estimation |
| Déclarer une prise en charge | Déclarer, accords préalables (demande, retrait), pharmacie, hospitalisations (ouverture, soins, sortie), ruptures de stock |
| Consulter les prises en charge | Mes prises en charge, liste des accords préalables, liste des séjours |
| Consulter les factures | Mes factures, détail, export, messages (lecture) |
| Demander le paiement | Bordereaux, pièce PDF, messages et réclamations (écriture) |

## 3.4 Bonnes pratiques

- Un compte par personne ; désactivez le compte d'une personne qui quitte l'établissement.
- Donnez à chacun le rôle le plus restreint qui lui permet de travailler.
- Séparez, si possible, la déclaration des soins (soignants) et la facturation (agent de facturation).

# Partie 4 — Guide pratique

# Chapitre A — L'espace prestataire

## A1 — Le tableau de bord

**Profils** : tout le personnel (les montants seulement avec le droit **Voir les montants du tableau de bord**).

**Chemin** : **Tableau de bord** (page d'arrivée).

![Tableau de bord de l'établissement (données fictives)](../captures/p-tableau-de-bord.png){width=16cm}

**Ce que montre l'écran** : patients identifiés aujourd'hui et ce mois, prises en charge en attente, validées et rejetées, consultations réalisées, factures transmises, acceptées et rejetées, délai moyen de paiement ; les **montants par devise** (À facturer, Total facturé, Accepté par la mutuelle, **Payé**, Restant dû, Rejeté) ; l'évolution sur 12 mois ; la répartition par mutuelle et les actes les plus fréquents ; les **Alertes** (uniquement sur des données réelles) ; **Mes mutuelles** avec le bouton **Ouvrir le portail de la mutuelle**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les chiffres sont lus dans chaque mutuelle et actualisés toutes les 2 minutes. « Payé » ne compte que les paiements enregistrés par le trésorier de la mutuelle : une facture acceptée n'est pas une facture payée.
:::

## A2 — Vérifier les droits depuis l'espace (carte ou QR)

**Profils** : droit **Vérifier les droits d'un adhérent**.

**Chemin** : **Vérifier les droits** (bouton du tableau de bord).

![Choisir la mutuelle ou rechercher la carte](../captures/p-ouvrir.png){width=16cm}

- **Identifier le bénéficiaire** : saisissez le **Code de la carte ou lien du QR code**, ou prenez une **Photo de la carte**, puis **Rechercher dans mes mutuelles** : la carte est recherchée dans toutes vos mutuelles conventionnées et le portail de la bonne mutuelle s'ouvre avec le code déjà saisi.
- **Ou ouvrir directement le portail d'une mutuelle** : bouton **Ouvrir** sur la mutuelle. La recherche sans carte (nom, téléphone) se trouve dans le portail.

## A3 — Le profil de l'établissement et l'annuaire public

**Profils** : lecture — tout le personnel ; modification — droit **Modifier la fiche de l'établissement** ; coordonnées bancaires — droit **Modifier les coordonnées bancaires**.

**Chemin** : **Établissement**.

![Profil de l'établissement](../captures/p-etablissement.png){width=16cm}

**Identité** : nom, type, responsable / directeur, n° d'agrément et date de validité, spécialités. **Adresse et contacts** : localité, adresse, coordonnées GPS, téléphones, e-mail, **Horaires d'ouverture**. Puis **Enregistrer la fiche**.

**Annuaire public** : en cochant **Faire figurer l'établissement dans l'annuaire public des établissements de soins**, les informations publiques (nom, type, adresse, téléphones, horaires, spécialités, agrément, position et mutuelles conventionnées) apparaissent sur le réseau social MX-CONNECT. Jamais les coordonnées bancaires, le personnel, les documents ni aucune donnée de patient. Seul un établissement actif et reconnu par une mutuelle apparaît.

**Coordonnées bancaires** : banque, titulaire, n° de compte / RIB, SWIFT / BIC, numéro Mobile Money, puis **Enregistrer les coordonnées**. Elles sont stockées chiffrées et visibles seulement des personnes qui ont ce droit.

## A4 — Agréments et documents

**Profils** : lecture — droit **Consulter les conventions et les tarifs** ; ajout et suppression — droit **Gérer les agréments et documents**.

**Chemin** : **Documents**.

![Agréments et documents](../captures/p-documents.png){width=16cm}

1. Choisissez le **Type** (Agrément / autorisation d'exercer, Convention avec une mutuelle, Assurance responsabilité civile, Registre de commerce / statuts, Attestation fiscale, Relevé d'identité bancaire, Autre document).
2. Renseignez **Titre**, **Référence / numéro**, **Délivré le**, **Expire le**, et la **Mutuelle concernée** pour une convention.
3. Joignez le **Fichier PDF** (5 Mo au plus), puis **Enregistrer le document**.

Les dates d'expiration alimentent les alertes du tableau de bord. Ajoutez au moins l'agrément : les mutuelles le vérifient.

## A5 — Personnel et utilisateurs

**Profil** : Administrateur de l'établissement.

**Chemin** : **Personnel**.

![Personnel et droits par défaut des rôles](../captures/p-personnel.png){width=16cm}

**Ajouter une personne** : prénom, nom, **E-mail (identifiant)**, téléphone, **Rôle**, fonction / service, puis **Ajouter**. Un **mot de passe provisoire** est généré et **affiché une seule fois** : remettez-le à la personne en main propre ; elle le remplacera à sa première connexion. Si la personne a déjà un compte prestataire, elle est simplement rattachée à votre établissement.

**Modifier une personne** : **Rôle et droits** → rôle, fonction, **Accès actif**, cases des droits, puis **Enregistrer**. En changeant de rôle, les droits par défaut du nouveau rôle s'appliquent, avec les cases cochées ou décochées en plus. **Réinitialiser le mot de passe et la double authentification** : pour une personne qui a perdu son mot de passe ou son téléphone.

![Rôle et droits d'une personne](../captures/p-personnel-droits.png){width=16cm}

::: {custom-style="Attention"}
**Attention —** quand une personne quitte l'établissement, décochez **Accès actif** : elle ne peut plus se connecter, et une session ouverte dans le portail d'une mutuelle est fermée.
:::

## A6 — Mes mutuelles : conventions et affiliations

**Profils** : lecture — droit **Consulter les conventions et les tarifs** ; demande d'affiliation — droit **Demander une affiliation à une mutuelle**.

**Chemin** : **Mutuelles**.

![Mes mutuelles : conventions et demandes](../captures/p-mutuelles.png){width=16cm}

La liste montre chaque mutuelle et la situation : **Convention en place**, demande en cours ou refusée (avec le motif). **Demander une affiliation** envoie une demande à une mutuelle du pays ; vous pouvez la retirer tant qu'elle n'est pas décidée.

**Convention et tarifs** (fiche d'une mutuelle) : situation, numéro, dates, délais de transmission et de paiement des factures s'ils sont fixés, contact, **garanties qui acceptent l'établissement**, **actes et tarifs conventionnels** (« Non défini » si la mutuelle n'a pas fixé de tarif : aucun tarif n'est alors appliqué par défaut). Ces informations sont lues dans la base de la mutuelle, qui tient la convention.

![Convention et tarifs d'une mutuelle (données fictives)](../captures/p-mutuelle.png){width=16cm}

## A7 — Les avis des mutuelles

**Chemin** : **Avis** (la cloche de l'en-tête affiche le nombre d'avis non lus).

![Avis des mutuelles](../captures/p-avis.png){width=16cm}

Chaque mutuelle vous prévient de ses décisions : prise en charge validée ou rejetée, facture contrôlée, rejetée ou payée, accord préalable accordé ou refusé, réponse dans un fil de messages, décision sur une demande d'affiliation. Chaque avis ouvre l'écran concerné. Vous ne voyez que les avis que votre rôle permet ; un avis ne contient **jamais** de donnée médicale (seulement des numéros, codes adhérents, dates, montants et motifs).

## A8 — Paramètres du compte

**Chemin** : **Paramètres** : vos informations (prénom, nom, téléphone), **Changer le mot de passe**, liste de vos établissements. L'adresse e-mail sert d'identifiant : pour la changer, demandez-le à l'administrateur de votre établissement.

# Chapitre B — Le portail de la mutuelle

## B1 — Vérifier les droits d'un patient

**Profils** : droit **Vérifier les droits d'un adhérent**.

**Chemin** : **Tableau de bord → Ouvrir le portail de la mutuelle** (ou **Vérifier les droits**).

![Portail de la mutuelle : vérifier les droits](../captures/q-portail.png){width=16cm}

**Avec la carte de membre** : saisissez le **Code adhérent ou lien de la carte** (imprimé sur la carte) ou lisez le **QR code** (caméra ou **Photo de la carte**), puis **Vérifier les droits**.

**Sans la carte** : **Rechercher le bénéficiaire** avec deux critères toujours exigés — **nom et date de naissance** (adhérents et ayants droit) ou **téléphone et année de naissance** (adhérents). Au plus 5 résultats, code masqué ; chaque recherche est enregistrée à votre nom et contrôlable par la mutuelle.

**Le résultat** affiche l'état des droits (par exemple **DROITS ACTIFS**), l'identité du bénéficiaire, sa situation mutualiste (garantie, cotisations, acceptation de votre établissement), les **garanties** et leurs taux, les **plafonds** avec ce qui reste, les **actes non couverts**, et les prises en charge de **votre établissement** pour ce bénéficiaire (jamais les soins faits ailleurs).

![Droits actifs et situation de couverture (données fictives)](../captures/q-droits-ouverts.png){width=16cm}

::: {custom-style="BonASavoir"}
**Bon à savoir —** la vérification est faite en direct dans la base de la mutuelle et enregistrée à votre nom. Elle ouvre la déclaration des soins pendant **12 heures**.
:::

## B2 — Estimer la prise en charge avant les soins

Sur l'écran de vérification, **Estimer la prise en charge** : **Acte prévu**, **Montant prévu**, cochez **Urgence** ou **Accident** si c'est le cas, puis **Calculer**.

![Estimation avant les soins](../captures/q-estimation.png){width=16cm}

L'estimation indique la garantie appliquée, la **part de la mutuelle** (taux et plafonds appliqués), ce qui reste **à payer par le patient** et le tarif conventionnel de l'acte. **Imprimer l'estimation** permet de la remettre au patient. Elle n'est **ni un accord de prise en charge ni une facture** : rien n'est enregistré.

## B3 — Déclarer une prise en charge

**Profils** : droit **Déclarer une prise en charge**.

**Prérequis** : une vérification positive de moins de 12 heures.

**Chemin** : écran de vérification → **Déclarer une prise en charge**.

![Déclarer une prise en charge](../captures/q-declarer.png){width=15cm}

1. Choisissez la **Personne soignée** (adhérent ou personne à charge).
2. Choisissez l'**Acte** et la **Date des soins**.
3. Saisissez le **Montant total des soins**.
4. Cochez **Urgence** (soins de stabilisation) ou **Accident** si c'est le cas.
5. Cliquez sur **Déclarer**.

**Résultat attendu** : la prise en charge apparaît dans **Mes prises en charge** avec la part de la mutuelle et la part du patient, au statut **En attente de validation**. La mutuelle la valide ou la rejette (avec un motif visible dans votre portail).

**Si les droits ne permettent pas la prise en charge**, le motif s'affiche (cotisation en retard, carence, plafond épuisé, acte non couvert, accord préalable requis…).

**Double déclaration** : si votre établissement a déjà déclaré le même acte, pour la même personne, à la même date, l'application vous le signale. S'il s'agit bien d'un second acte réellement réalisé, cochez « Je confirme qu'il s'agit d'un acte distinct… » et déclarez de nouveau : la mutuelle en est informée pour contrôle.

::: {custom-style="Attention"}
**Attention —** « Une urgence n'est jamais retardée faute de réponse de la mutuelle : soignez d'abord, déclarez ensuite. » N'indiquez aucun diagnostic.
:::

## B4 — Suivre ses prises en charge

**Chemin** : **Mes prises en charge** (droit **Consulter les prises en charge**).

![Mes prises en charge](../captures/q-prises-en-charge.png){width=16cm}

Onglets **Toutes**, **En attente de validation**, **Validée**, **Rejetée**. Pour chaque ligne : n°, date, patient, acte, total, part mutuelle, part patient, état et, en cas de rejet, le **Motif**.

## B5 — Accords préalables

**Profils** : liste — droit **Consulter les prises en charge** ; demande et retrait — droit **Déclarer une prise en charge**.

**Demander** : depuis l'écran de vérification, **Demander un accord préalable** → personne concernée, **Acte prévu**, **Date prévue**, **Montant prévu**, **Justification médicale** (facultative), puis **Envoyer la demande**.

![Demander un accord préalable](../captures/q-accord-demande.png){width=15cm}

À l'envoi, MX-CONNECT vérifie automatiquement les droits, la garantie, la carence et les plafonds ; la mutuelle examine ensuite la demande (examen administratif ou médical).

**Suivre** : **Accords préalables** liste vos demandes et la décision : **À examiner** (avec **Retirer**), **Accordée** avec le numéro **AUT-…** et la date **Valable jusqu'au**, ou refusée avec le motif.

![Accords préalables de l'établissement](../captures/q-accords.png){width=16cm}

::: {custom-style="BonASavoir"}
**Bon à savoir —** un accord accordé porte un numéro et ne sert **qu'une fois**, pour votre établissement, avant sa date de validité. En urgence, n'attendez pas l'accord : soignez, puis déclarez en cochant **Urgence** ; la mutuelle régularise (la demande apparaît avec la mention « Urgence (régularisation) »).
:::

## B6 — Pharmacie : délivrer une ordonnance

**Profils** : droit **Déclarer une prise en charge**.

**Chemin** : écran de vérification → **Délivrer une ordonnance**.

![Délivrer une ordonnance](../captures/q-pharmacie.png){width=15cm}

1. Choisissez le **Patient** et l'**Acte facturé**.
2. Renseignez le **N° de l'ordonnance**, le **Prescripteur**, la **Date de l'ordonnance** et les **Renouvellements autorisés**.
3. Pour chaque médicament délivré (une ligne par médicament) : **Médicament**, **Qté prescrite**, **Qté délivrée**, **Prix unitaire**.
4. Cochez **Urgence** si la délivrance ne peut pas attendre un accord préalable.
5. Cliquez sur **Enregistrer la délivrance**.

**Règles appliquées par l'application** : une même ordonnance ne peut pas être facturée deux fois, même dans une autre pharmacie ; une délivrance qui dépasse les quantités prescrites (renouvellements compris) est refusée ; la mutuelle peut fixer une durée de validité des ordonnances (affichée à l'écran) ; les médicaments exclus ou hors liste (mention « hors liste ») et la quantité au-delà du maximum restent à la charge du patient.

## B7 — Hospitalisations

**Profils** : liste et fiche — droit **Consulter les prises en charge** ; ouverture, soins, sortie — droit **Déclarer une prise en charge**.

**Ouvrir un séjour** : écran de vérification → **Ouvrir un séjour (hospitalisation)** → **Personne hospitalisée**, **Type de séjour** (Hospitalisation complète ou Hospitalisation de jour), **Date d'entrée**, **Admission en urgence**, puis **Ouvrir le séjour**.

![Ouvrir un séjour](../captures/q-sejour-ouvrir.png){width=15cm}

**Sur la fiche du séjour** (**Hospitalisations → séjour SEJ-…**) : **Déclarer des soins pour ce séjour** (acte, date, montant) ; les totaux du séjour (part mutuelle, part patient) ; **Enregistrer la sortie** avec la date de sortie.

![Fiche d'un séjour en cours](../captures/q-sejour.png){width=16cm}

**Règles** : un seul séjour en cours par personne dans votre établissement ; une entrée datée de plus de 30 jours se déclare auprès de la mutuelle ; la date de sortie ne peut être ni future, ni antérieure à l'entrée ou à un soin ; un séjour ouvert par erreur et sans soin peut être annulé avec un motif. Le plafond « par séjour » de la garantie s'applique à l'ensemble des soins du séjour. **Aucun diagnostic ni motif médical** n'est enregistré.

## B8 — Ruptures de stock

**Profils** : droit **Déclarer une prise en charge**.

**Chemin** : **Ruptures de stock**.

![Ruptures de stock](../captures/q-ruptures.png){width=16cm}

**Déclarer une rupture** : **Médicament** (de la liste de la mutuelle), **En rupture depuis le**, **Retour prévu** (facultatif), **Précision** (facultatif), puis **Déclarer la rupture**. Sur une rupture en cours : **Mettre à jour** la date de retour prévue, ou **Fin de la rupture** avec la date de retour en stock.

La mutuelle voit la rupture dès son enregistrement et peut orienter ses adhérents vers une autre pharmacie. Aucune information sur un patient.

# Chapitre C — Facturation et échanges

## C1 — Envoyer une facture (bordereau)

**Profils** : droit **Demander le paiement (facture tiers payant)**.

**Chemin** : portail de la mutuelle → **Mes factures**.

![Prestations à facturer et factures envoyées](../captures/q-factures.png){width=16cm}

1. Dans **Prestations validées à facturer**, cochez les prestations à regrouper (ou **Tout cocher**). Le montant est la **part de la mutuelle** (tiers payant).
2. Saisissez **Votre n° de facture** (facultatif) et joignez la **Facture PDF** (facultatif, 5 Mo).
3. Cliquez sur **Demander le paiement (envoyer la facture)**.

**Résultat attendu** : la facture (bordereau) reçoit une référence **BOR-AAAA-NNNNN** et apparaît dans **Mes factures**. Une pièce PDF peut être jointe plus tard (**Joindre**). **Exporter les lignes (CSV)** télécharge le détail.

::: {custom-style="BonASavoir"}
**Bon à savoir —** seules les prestations **validées** par la mutuelle se facturent, et chacune une seule fois. Une ligne rejetée revient dans « à facturer » avec la mention « Renvoi » et son motif : corrigez-la si nécessaire et renvoyez-la dans une nouvelle facture.
:::

## C2 — Suivre le contrôle et le paiement

**Chemin** : **Mes factures** → facture **BOR-…**.

![Détail d'une facture : lignes acceptées et rejetées, historique](../captures/q-facture.png){width=16cm}

| État affiché | Signification |
|---|---|
| **À contrôler** | La mutuelle n'a pas encore contrôlé toutes les lignes |
| **Validée, à payer** / **Validée, en attente de paiement** | Le contrôle est terminé ; le montant validé attend le paiement |
| **Payée** | La mutuelle a enregistré le paiement, avec sa date, son mode et sa référence |
| **Rejetée** | Toutes les lignes ont été rejetées (motifs visibles) |

Chaque ligne indique **Acceptée** ou **Rejetée** avec le **Motif**. L'**Historique** retrace la transmission, le contrôle et le paiement. **Imprimer le bordereau (ou PDF)** produit le bordereau de facturation.

## C3 — Messages et réclamations sur une facture

**Profils** : lecture — droit **Consulter les factures** ; écrire, réclamer, retirer — droit **Demander le paiement**.

**Écrire** : en bas de la facture, **Messages et réclamation** → **Type d'échange** (**Poser une question** ou **Faire une réclamation**), le **Motif** pour une réclamation (Montant contesté, Ligne ou facture rejetée, Retard de paiement, Autre motif), le **Montant contesté** (facultatif) et **Votre message**, puis **Envoyer à la mutuelle**.

**Suivre** : **Messages et réclamations** liste vos fils **FIL-…** avec leur état (En attente de réponse, Réponse de la mutuelle, Clos, Réclamation acceptée, refusée ou retirée).

![Fil de messages avec la mutuelle](../captures/q-message.png){width=16cm}

::: {custom-style="Attention"}
**Attention —** « N'écrivez aucune information médicale : indiquez seulement les références (facture, n° de prestation, date des soins). » Une seule réclamation peut être en cours par facture. La décision de la mutuelle sur une réclamation ne modifie pas la facture : une ligne à revoir se renvoie dans une nouvelle facture.
:::

## C4 — Convention échue ou suspendue

| Situation | Ce qui reste possible |
|---|---|
| Convention **non en vigueur** (échue ou pas encore commencée) | Vérifier et déclarer sont refusés (« La convention de votre établissement avec la mutuelle n'est pas en vigueur ») ; vous pouvez encore demander le paiement des soins déjà validés |
| Convention **suspendue** par la mutuelle | La facturation en ligne est fermée ; les messages restent ouverts ; contactez la mutuelle |
| Établissement **inactif** | Aucune action dans les portails |

# Partie 5 — Circuits de travail

## W1 — Consultation en tiers payant

1. **Accueil** : vérifie les droits (carte ou recherche), remet l'estimation au patient si besoin, encaisse le ticket modérateur.
2. **Soignant** : réalise les soins et **déclare** la prise en charge dans les 12 heures.
3. **Mutuelle** : valide (avis « validée ») ou rejette avec motif.
4. **Agent de facturation** : regroupe les prestations validées dans un **bordereau**.
5. **Mutuelle** : contrôle les lignes, puis paie hors plateforme et enregistre la référence (avis « payée »).

## W2 — Examen soumis à accord préalable

1. Vérifier les droits ; l'application indique « accord préalable requis » ou la garantie le prévoit.
2. **Demander un accord préalable** avec la date et le montant prévus.
3. Attendre la décision (avis) ; noter le numéro **AUT-…** et la date de validité.
4. Réaliser l'examen avant la date de validité, puis le déclarer.

## W3 — Hospitalisation en urgence

1. Admettre et soigner le patient **sans attendre**.
2. Vérifier les droits dès que possible ; **Ouvrir un séjour** avec **Admission en urgence**.
3. Déclarer les soins depuis la fiche du séjour.
4. La mutuelle régularise l'absence d'accord préalable.
5. Enregistrer la sortie ; facturer comme en W1.

## W4 — Délivrance d'une ordonnance

1. Vérifier les droits du patient.
2. **Délivrer une ordonnance** : numéro, prescripteur, date, médicaments et quantités.
3. Encaisser auprès du patient la part non prise en charge affichée.
4. Facturer la part de la mutuelle une fois la prise en charge validée.

## W5 — Ligne de facture rejetée

1. Lire le motif sur la facture (ou dans l'avis).
2. Si c'est une erreur de votre part : corriger et **renvoyer** la ligne dans une nouvelle facture.
3. Si vous contestez : **Faire une réclamation** sur la facture ; attendre la décision motivée.

# Partie 6 — Tableaux de bord et suivis

| Écran | Indicateurs | Exports |
|---|---|---|
| **Tableau de bord** (espace) | Patients identifiés, prises en charge par état, factures, délai moyen de paiement, montants par devise, évolution 12 mois, par mutuelle, actes fréquents, alertes | — |
| **Mes prises en charge** (portail) | État de chaque prise en charge et motifs de rejet | — |
| **Mes factures** (portail) | État des factures, montants demandés et validés, lignes à renvoyer | CSV des lignes |
| **Avis** | Décisions des mutuelles | — |

**Limites** : il n'y a pas, dans cette version, de rapport filtrable dédié de l'établissement ; les montants ne sont jamais additionnés entre devises différentes.

# Partie 7 — Sécurité et confidentialité

1. **Secret médical** : aucun diagnostic dans les déclarations, factures, notes de séjour, ruptures et messages. La justification d'un accord préalable n'est lue que par les personnes habilitées de la mutuelle.
2. **Données des adhérents** : elles restent dans la base de chaque mutuelle. Votre établissement ne voit que ses propres prises en charge.
3. **Recherches sans carte** : limitées (deux critères, 5 résultats, code masqué) et enregistrées à votre nom ; n'en faites que pour un patient présent.
4. **Comptes** : un compte par personne, double authentification obligatoire, aucun partage de mot de passe ; désactivez les comptes des personnes parties.
5. **Appareils partagés** : ne cochez pas « Rester connecté » sur un poste partagé ; déconnectez-vous en fin de service. L'application PRO n'enregistre aucune donnée de patient sur l'appareil.
6. **Coordonnées bancaires** : stockées chiffrées, visibles seulement des personnes autorisées ; vérifiez toute demande de changement par un autre canal.
7. **Paiements** : MX-CONNECT ne détient aucun fonds et ne vous demandera jamais de payer pour recevoir un paiement.
8. **Cadre légal** : chaque établissement reste responsable de la confidentialité des informations de ses patients, conformément aux règles en vigueur au Cameroun sur le secret médical et la protection des données personnelles.

# Partie 8 — Cas pratiques

Les noms, montants et taux sont des **exemples fictifs**.

## Cas 1 — Consultation d'un enfant ayant droit

**Situation** : Mme Mballa amène son fils Junior (ayant droit de M. Paul Mballa) pour une consultation à 5 000 FCFA ; la garantie consultations couvre 80 %.

**Étapes** : l'accueil vérifie les droits avec la carte de M. Mballa (B1) ; l'estimation affiche 4 000 FCFA pour la mutuelle et 1 000 FCFA à payer (B2) ; le médecin déclare la consultation en choisissant Junior comme personne soignée (B3).

**Résultat attendu** : prise en charge « En attente de validation », puis « Validée » ; elle passe dans « Prestations validées à facturer ».

**Erreurs à éviter** : déclarer au nom du père ; déclarer sans vérification préalable.

## Cas 2 — Le patient a oublié sa carte

**Étapes** : l'accueil ouvre le portail de la mutuelle et recherche le patient par **nom et date de naissance** (B1), choisit le bon résultat (code masqué), puis vérifie les droits.

**Erreurs à éviter** : rechercher une personne absente ; refuser un acte urgent faute de carte.

## Cas 3 — Scanner au-delà du seuil d'accord

**Situation** : un scanner de 80 000 FCFA est prévu ; la déclaration directe affiche « accord préalable requis ».

**Étapes** : demander l'accord (B5) ; à l'avis « Accord préalable accordé (AUT-…) », réaliser le scanner avant la date de validité et le déclarer.

**Résultat attendu** : l'accord passe à « Utilisée » côté mutuelle ; la prise en charge est validée.

## Cas 4 — Une ligne de facture rejetée

**Situation** : sur le bordereau BOR-…, une consultation est rejetée : « Montant différent du tarif conventionnel ».

**Étapes** : lire le tarif conventionnel dans **Mutuelles → Convention et tarifs** (A6) ; si le motif est fondé, la ligne revient dans « à facturer » avec la mention « Renvoi » : la renvoyer dans le bordereau suivant ; sinon, faire une réclamation (C3).

## Cas 5 — Rupture d'amoxicilline

**Étapes** : la pharmacienne déclare la rupture avec la date de retour prévue (B8) ; à la livraison, elle enregistre la **Fin de la rupture**.

**Erreurs à éviter** : délivrer et facturer le médicament pendant la rupture déclarée (la mutuelle reçoit un signal à examiner).

# Partie 9 — Questions fréquentes

**1. Faut-il un compte pour chaque mutuelle ?**
Non. Un seul compte dans l'espace prestataire ; le portail de chaque mutuelle s'ouvre depuis le tableau de bord.

**2. Mon établissement est inscrit mais aucune mutuelle n'apparaît.**
Une mutuelle doit d'abord accepter votre demande d'affiliation (A6).

**3. Pourquoi ne puis-je pas déclarer de soins ?**
Votre rôle n'a pas le droit **Déclarer une prise en charge**, ou la vérification des droits date de plus de 12 heures, ou la convention n'est pas en vigueur.

**4. Le patient n'a pas sa carte.**
Utilisez la recherche sans carte (nom + date de naissance, ou téléphone + année de naissance).

**5. Peut-on vérifier les droits sans Internet ?**
Non. Mais un acte urgent ne doit jamais être retardé : soignez, puis vérifiez et déclarez dès que la connexion revient.

**6. L'estimation vaut-elle accord ?**
Non. C'est un calcul indicatif ; rien n'est enregistré.

**7. La mutuelle a rejeté une prise en charge. Où voir le motif ?**
Dans **Mes prises en charge** (onglet **Rejetée**) et dans les **Avis**.

**8. Combien de temps un accord préalable est-il valable ?**
Jusqu'à la date indiquée « Valable jusqu'au » ; il ne sert qu'une fois.

**9. Puis-je facturer une prise en charge encore « en attente » ?**
Non. Seules les prestations validées apparaissent dans « à facturer ».

**10. Ma facture est « Validée » mais je n'ai rien reçu.**
Validée ne veut pas dire payée. Le paiement est fait par la mutuelle hors de la plateforme ; la facture passe à « Payée » quand elle l'enregistre. Vous pouvez poser la question dans les messages de la facture.

**11. Une même ordonnance peut-elle être servie en deux fois ?**
Oui, dans la limite des quantités prescrites et des renouvellements autorisés ; jamais au-delà, même dans une autre pharmacie.

**12. Un collègue a perdu son téléphone.**
L'administrateur de l'établissement réinitialise sa double authentification (**Personnel → Rôle et droits**).

**13. Comment retirer l'accès d'une personne qui part ?**
**Personnel → Rôle et droits** → décochez **Accès actif**.

**14. Pourquoi l'acte s'affiche-t-il avec « Non défini » comme tarif ?**
La mutuelle n'a pas fixé de tarif conventionnel pour cet acte ; aucun tarif n'est appliqué par défaut.

**15. Que se passe-t-il si la mutuelle suspend la convention ?**
La facturation en ligne est fermée ; les messages restent ouverts. Contactez la mutuelle.

**16. Les autres établissements voient-ils nos prises en charge ?**
Non. Chaque établissement ne voit que les siennes.

**17. L'application PRO garde-t-elle des données de patients ?**
Non. Elle ouvre l'espace prestataire en ligne ; rien n'est enregistré sur l'appareil.

**18. Comment apparaître dans l'annuaire public ?**
**Établissement** → cochez **Faire figurer l'établissement dans l'annuaire public** ; il faut être actif et reconnu par une mutuelle.

# Partie 10 — Check-lists

## 10.1 Mise en service de l'établissement

- [ ] Établissement inscrit, demandes d'affiliation envoyées
- [ ] Profil complété (agrément, horaires, contacts) ; coordonnées bancaires saisies
- [ ] Agrément déposé dans **Documents**
- [ ] Personnel ajouté avec le bon rôle ; double authentification activée par chacun
- [ ] Application PRO installée sur les postes de l'accueil

## 10.2 À chaque patient adhérent

- [ ] Droits vérifiés (carte, QR ou recherche) avant les soins, sauf urgence
- [ ] Accord préalable demandé si l'acte l'exige
- [ ] Soins déclarés dans les 12 heures, sans diagnostic
- [ ] Part du patient encaissée

## 10.3 Chaque semaine (facturation)

- [ ] Prestations validées regroupées dans un bordereau
- [ ] Lignes rejetées lues ; renvois préparés
- [ ] Avis et messages des mutuelles traités

## 10.4 Chaque mois

- [ ] Paiements reçus rapprochés des factures « Payée » (référence)
- [ ] Ruptures de stock à jour
- [ ] Séjours en cours vérifiés (sorties enregistrées)
- [ ] Comptes du personnel parti désactivés ; documents à échéance renouvelés

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
