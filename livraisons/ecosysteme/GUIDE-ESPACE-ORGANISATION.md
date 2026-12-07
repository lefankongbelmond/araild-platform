# Guide de l'espace organisation (fédérations et entreprises)

Adresse : **https://m.araild.com/espace-organisation**. Cet espace est réservé aux organisations du réseau qui ne sont pas des mutuelles : **fédérations de mutuelles** et **entreprises (employeurs)**.

## 1. Obtenir un accès
- **Il n'y a pas d'inscription libre.** L'équipe MX-CONNECT vérifie l'organisation, puis ouvre le premier accès depuis le super-admin (Réseau → Organisations → fiche de l'organisation → « Accès à l'espace organisation »).
- La personne reçoit, par l'équipe MX-CONNECT :
  - l'adresse de connexion ;
  - son identifiant (son adresse e-mail) ;
  - un **mot de passe provisoire**, affiché une seule fois.

## 2. Première connexion
1. Se connecter avec l'e-mail et le mot de passe provisoire.
2. Choisir un mot de passe personnel (10 caractères au moins, lettres et chiffres).
3. Activer la **double authentification** (obligatoire pour tout le monde) : installer Google Authenticator ou Microsoft Authenticator, scanner le QR code, saisir le code à 6 chiffres.
4. À chaque connexion suivante, le code à 6 chiffres est demandé.

## 3. Les rôles
| Organisation | Rôle | Ce que la personne peut faire |
|---|---|---|
| Fédération | Administrateur de la fédération | Tout, y compris gérer l'équipe |
| Fédération | Analyste (tableaux de bord) | Tableau de bord, mutuelles affiliées |
| Fédération | Superviseur (missions auprès des mutuelles) | Tableau de bord, mutuelles affiliées (les missions arriveront au lot F3) |
| Entreprise | Administrateur de l'entreprise | Tout, y compris gérer l'équipe |
| Entreprise | Gestionnaire RH | Tableau de bord (le suivi du contrat collectif arrivera aux lots E1–E2) |
| Entreprise | Lecture seule | Tableau de bord |
| Partenaire | Responsable du partenariat | Tableau de bord, programme partenaire, contrat (acceptation), prospects, commissions, relevé, campagnes, gestion de l'équipe |
| Partenaire | Agent commercial | Tableau de bord, programme partenaire, contrat (lecture), prospects, campagnes |

Une même personne peut appartenir à plusieurs organisations : un sélecteur « Organisation » apparaît alors en haut des pages.

## 4. Ce que contient l'espace aujourd'hui
- **Tableau de bord** : nombre de mutuelles affiliées (fédération), affiliations en attente, membres de l'équipe.
- **Mutuelles affiliées** (fédération seulement) : nom, localisation et statut de chaque affiliation. Une affiliation est demandée par l'équipe MX-CONNECT et ne devient effective qu'avec **l'accord de la mutuelle**.
- **Indicateurs du réseau** (fédération seulement, tous les rôles) : voir § 4 bis.
- **Aucune donnée d'adhérent ni de santé** n'est visible dans cet espace.

## 4 bis. Indicateurs du réseau (fédération)
Menu **Indicateurs du réseau** :
- **Année** : l'année en cours (du 1er janvier à aujourd'hui) ou l'une des deux précédentes.
- **Chiffres** de chaque mutuelle affiliée (affiliation acceptée par la mutuelle), calculés dans la mutuelle avec les mêmes définitions que son propre tableau de pilotage :
  - adhérents couverts (dont suspendus) et bénéficiaires (adhérents et ayants droit) ;
  - cotisations attendues, taux de recouvrement, cotisations encaissées, arriérés ;
  - montant facturé, pris en charge par les mutuelles, tickets modérateurs, sinistralité ;
  - évolution mois par mois (graphique et tableau).
- **Montants par devise** : jamais additionnés entre devises ni convertis.
- **Confidentialité** : une mutuelle de **moins de 10 adhérents** est affichée sans aucun chiffre et n'est pas comptée dans les totaux.
- **Export** Excel ou CSV : une feuille de synthèse et une ligne par mutuelle.
- Les chiffres sont recalculés toutes les 5 minutes au plus.

## 4 ter. Missions de supervision (fédération)
Menu **Missions de supervision** (lecture : tous les rôles ; actions : administrateur et superviseur).
1. **Ouvrir une mission** auprès d'une mutuelle dont l'affiliation est **en vigueur** : thème, intitulé, objet, période prévue (facultative). Référence `MIS-AAAA-NNNN`.
2. **Échanger** avec la mutuelle : messages et documents PDF (10 Mo au plus). La mutuelle répond depuis son back-office ; elle choisit ce qu'elle transmet.
3. **Recommandations** : texte, priorité, échéance facultative. La mutuelle indique « en cours » ou « réalisée ». Vous la **levez** (note facultative), la **rouvrez** (motif) ou la **retirez** (motif).
4. **Clôturer** avec vos conclusions, quand toutes les recommandations sont levées ou retirées ; ou **annuler** avec un motif.
- Un badge indique les nouveautés de la mutuelle depuis votre dernière visite.
- Si l'affiliation prend fin ou si la fédération est suspendue, la mission passe en lecture seule.
- Ne demandez jamais de données nominatives d'adhérents ni de données de santé.

## 4 quater. Contrats et salariés (entreprise)
Menu **Contrats et salariés** (tous les rôles de l'entreprise ; les demandes sont réservées à l'administrateur et au rôle RH, le rôle « lecture » consulte seulement).
- **Liste** : vos contrats collectifs dans chaque mutuelle partenaire (formule, part patronale, salariés couverts, demandes en attente). Un contrat apparaît une fois enregistré par la mutuelle, après acceptation du partenariat.
- **Fiche d'un contrat** : chaque salarié avec son **matricule**, sa date d'entrée, son **statut de couverture** (Couvert, Couverture suspendue, Non couvert) et la répartition de sa cotisation (part employeur / part salarié). Le statut est indiqué **sans motif** ; aucune information de santé, aucun code d'adhérent n'est montré.
- **Demander l'ajout d'un salarié** : matricule, nom, prénom, date de naissance, sexe, téléphone (facultatif), date d'entrée souhaitée, message. La mutuelle l'inscrit (s'il n'est pas déjà adhérent), enregistre sa souscription, puis le rattache.
- **Demander le retrait** d'un salarié : date de sortie et motif.
- Les demandes restent **en attente** jusqu'à la décision de la mutuelle (appliquée ou refusée avec sa réponse) ; vous pouvez retirer une demande en attente. Rien n'est modifié tant que la mutuelle n'a pas décidé.
- **Appels de cotisation** (sur la fiche du contrat) : la mutuelle vous adresse des appels groupés (référence `APG-…`, période, date limite, montant appelé : cotisation entière avec part salariale précomptée, ou part patronale seule). Le détail donne, par salarié et par échéance, le montant appelé, la répartition employeur / salarié et le réglé ; il s'exporte en CSV (pour la paie).
- **Régler un appel** : payez **directement la mutuelle** (virement, chèque, Mobile Money) en rappelant la référence `APG-…`. MX-CONNECT ne reçoit aucun paiement : la mutuelle enregistre votre versement dès réception, et l'appel passe à « Réglé en partie » puis « Réglé ».

## 4 quinquies. Tableau de bord RH (entreprise)
Menu **Tableau de bord RH** (tous les rôles de l'entreprise). Les quatre chiffres principaux apparaissent aussi sur le tableau de bord de l'espace.
- **Salariés** (à ce jour) : couverts, couverture suspendue, non couverts, sur le nombre de salariés rattachés ; entrées et sorties de l'année ; contrats en vigueur ; demandes en attente, appliquées et refusées dans l'année.
- **Montants**, par devise (jamais additionnés entre devises) : cotisations par échéance, part patronale, part salariale ; appels de l'année (période qui commence dans l'année, appels annulés exclus) : montant appelé, réglé, taux de règlement, reste à régler, appels en retard (date limite passée).
- **Graphique** : appelé et réglé par mois d'échéance, avec le tableau des valeurs.
- **Par mutuelle** : le résumé de chaque mutuelle partenaire.
- **Export** Excel (3 feuilles) ou CSV. Choix de l'année : l'année en cours et les deux précédentes.
- Chiffres réels, actualisés toutes les 2 minutes. **Aucune donnée de santé** : ni soins ni remboursements des salariés.

## 4 sexies. Programme partenaire (partenaire commercial, depuis le 30/12/2026)
- **Devenir partenaire** : la candidature se fait sur la page publique `https://m.araild.com/partenaires`. L'équipe MX-CONNECT l'examine ; si elle est acceptée, elle crée votre organisation (type « Partenaire »), votre premier accès (mot de passe provisoire transmis une fois) et votre **code partenaire**.
- Les conditions du partenariat, rémunération comprise, sont celles du **contrat signé avec ARAILD**. La plateforme n'affiche aucun taux et ne verse ni n'encaisse aucune commission.
- Menu **Programme partenaire** :
  - votre code (MX + 6 caractères), votre **lien de recommandation** (bouton Copier) et son **QR code** (clic droit ou appui long pour l'enregistrer) ;
  - **visites** du lien : une par navigateur et par jour, sur 30 jours et au total ;
  - **demandes de démonstration** attribuées : une demande envoyée depuis la page d'accueil dans les **90 jours** suivant la visite de votre lien vous est attribuée (le premier lien visité compte).
- Pour protéger les personnes, vous ne voyez **ni le nom ni les coordonnées** des demandeurs : seulement la date, la taille annoncée (nombre d'adhérents) et l'état de traitement (nouvelle, contactée, clôturée).
- Si l'équipe MX-CONNECT suspend votre code, le lien reste accessible mais ne compte plus rien.

## 4 septies. Contrat, prospects, commissions et campagnes (partenaire, depuis le 01/01/2027)
- **Contrat de partenariat** (menu « Contrat de partenariat ») : le texte en vigueur, publié par l'équipe MX-CONNECT. Le **responsable du partenariat** l'accepte en cochant « J'ai lu ce contrat… ». Chaque nouvelle version doit être acceptée de nouveau ; un bandeau le rappelle sur « Programme partenaire ».
- **Prospects** (responsable et agents) : les structures que vous accompagnez, avec leur étape (nouveau, contacté, démonstration, proposition, gagné, perdu) et la prochaine action. Les **coordonnées d'une personne** ne sont enregistrées que si vous cochez qu'elle a accepté d'être suivie et indiquez comment (ex. « échange téléphonique du 12/01 ») ; sinon seuls le nom de la structure et la ville sont gardés. Aucune information de santé. L'équipe MX-CONNECT voit vos prospects (structure, étape) mais jamais les coordonnées.
- **Mutuelles clientes** (sur « Programme partenaire ») : mutuelles rattachées à votre partenariat par l'équipe MX-CONNECT, une mutuelle n'ayant qu'un partenaire à la fois, avec les dates de début et de fin.
- **Commissions** (responsable seul) : calculées sur les factures d'abonnement **payées** par vos mutuelles clientes, selon la grille fixée par ARAILD d'après votre contrat (taux, durée). Portefeuille par devise : à valider, validées (à payer), payées. Une facture annulée annule sa commission, ou la marque « à régulariser » si elle était déjà payée. Les paiements reçus apparaissent avec leur moyen et leur référence.
- **Relevé mensuel** (responsable seul) : gagné dans le mois, payé dans le mois, reste à payer en fin de mois, par devise ; téléchargeable en Excel ou CSV.
- **Campagnes** (tous) : objectif de nouvelles mutuelles clientes **ayant payé** une facture pendant la période, progression et bonus obtenu.

## 4 octies. Accès par API (administrateur, depuis le 02/01/2027)
- Menu **API** : l'administrateur crée un **jeton** pour relier un outil (tableur, logiciel RH, logiciel de gestion) aux données de l'espace, en **lecture seule**.
- Choisir un nom, une validité (30, 90 ou 365 jours) et les données accessibles (selon le type d'organisation).
- Le jeton commence par `mxo_` ; il est **affiché une seule fois** : copiez-le aussitôt et gardez-le comme un mot de passe.
- Bouton **Révoquer** : le jeton cesse immédiatement de fonctionner. L'équipe MX-CONNECT peut aussi révoquer un jeton.
- Documentation technique publique : `https://m.araild.com/developpeurs/api` (exemples, codes d'erreur, description OpenAPI).
- L'API ne donne jamais de nom d'adhérent ni de donnée de santé ; pour une entreprise, aucun salarié nommé.

## 5. Gérer l'équipe (administrateur)
Menu **Équipe et accès** :
- **Ajouter une personne** : prénom, nom, e-mail, rôle. Un mot de passe provisoire est affiché **une seule fois** : le transmettre à la personne. Si elle a déjà un compte d'organisation, elle est simplement rattachée.
- **Changer le rôle**, **désactiver** ou **rétablir** un accès.
- **Nouveau mot de passe provisoire** ou **réinitialiser la double authentification** (téléphone perdu).
- Règles de sécurité :
  - il reste toujours **au moins un administrateur actif** ;
  - on ne peut pas retirer son propre accès ;
  - si la personne a aussi accès à **une autre organisation**, seule l'équipe MX-CONNECT peut réinitialiser son mot de passe ou sa double authentification.

## 6. Paramètres et langue
- **Paramètres** : nom, téléphone, mot de passe. L'e-mail (identifiant) se change par l'administrateur.
- **Langue** : sélecteur en haut de page ; le choix est retenu sur le compte.
- **Mes espaces** (`/mes-espaces`) : si vous avez aussi un compte personnel MX-CONNECT, vous pouvez y relier l'espace organisation pour le retrouver. Chaque espace demande toujours sa propre connexion.

## 7. Mot de passe oublié
Lien « Mot de passe oublié ? » sur la page de connexion (si l'envoi d'e-mails est configuré sur le site) ; sinon, demander à l'administrateur de l'organisation.


## Résumé mensuel par e-mail (depuis le 29/12/2026)
Sur le **tableau de bord** de l'espace organisation, le cadre **Rapport mensuel par e-mail** permet à chaque membre de l'organisation de s'abonner pour lui-même.
- **Fédération** : indicateurs du réseau de l'année à date :
  - mutuelles affiliées et mutuelles masquées sous le seuil ;
  - adhérents couverts et bénéficiaires ;
  - cotisations encaissées et prise en charge, par devise.
- **Entreprise** : tableau de bord RH de l'année à date :
  - salariés couverts, suspendus et non couverts ;
  - demandes en attente ;
  - appels de cotisation (appelé, réglé, reste à régler, retards), par devise.
- Le résumé ne contient que des totaux, jamais de nom ni de donnée de santé. Le détail reste derrière la connexion.
- Les boutons **Ne plus recevoir** et **M'envoyer le rapport du mois dernier maintenant** fonctionnent comme côté mutuelle.
- Rien ne part si l'envoi d'e-mails n'est pas configuré sur la plateforme.
- Si l'organisation ou le rattachement est suspendu, l'abonnement s'arrête de lui-même.
