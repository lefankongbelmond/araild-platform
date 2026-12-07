# Guide du portail prestataire (version 2026.11.26)

Pour l'accueil, le personnel soignant, la facturation et la direction des établissements de soins (hôpitaux, centres de santé, cliniques, pharmacies, laboratoires) conventionnés avec des mutuelles MX-CONNECT.

Depuis le 16/11/2026, chaque établissement dispose d'un **espace prestataire** sur `https://m.araild.com/espace-prestataire`. Chaque personne y a **un seul compte**, valable pour toutes les mutuelles de l'établissement. Elle y a un rôle dans l'établissement : administrateur, médecin, infirmier, sage-femme, pharmacien, technicien de laboratoire, caissier, agent de facturation ou gestionnaire administratif.

## 1. Accéder à l'espace prestataire

### 1.1 Inscrire son établissement (première fois)
1. Ouvrez `https://m.araild.com/se-connecter`, carte **Établissement de soins**, puis **Inscrire mon établissement**.
2. Remplissez l'établissement (nom, type, n° d'agrément, pays, localité, contacts) et vos informations de responsable (e-mail, mot de passe de 10 caractères au moins, avec lettres et chiffres).
3. Cochez les mutuelles avec lesquelles vous souhaitez travailler (facultatif, possible plus tard), puis attestez que vous représentez l'établissement.
4. Activez la **double authentification** : scannez le QR code avec Google Authenticator ou Microsoft Authenticator, puis saisissez le code à 6 chiffres.

Votre établissement est **reconnu dès qu'une mutuelle accepte** votre demande d'affiliation. La mutuelle vérifie d'abord votre agrément. En cas de refus, le motif s'affiche dans **Conventions et tarifs**.

### 1.2 Établissement déjà conventionné par une mutuelle
La mutuelle peut ouvrir l'accès du responsable de l'établissement. Elle vous remet l'adresse, votre identifiant et un mot de passe provisoire. À la première connexion :
1. choisissez votre mot de passe ;
2. activez la double authentification.

### 1.3 Se connecter ensuite
E-mail et mot de passe, puis le code à 6 chiffres. Sur la page de connexion :
- **Mot de passe oublié ?** envoie un lien valable 60 minutes, si l'envoi d'e-mails est configuré sur le site ;
- sinon, l'administrateur de votre établissement réinitialise votre mot de passe.

Les anciens comptes « Prestataire de soins » créés par une mutuelle sur son adresse (`https://<mutuelle>.m.araild.com`) fonctionnent toujours.

## 2. Le tableau de bord
Il rassemble les chiffres **réels** de toutes vos mutuelles, actualisés toutes les 2 minutes :
- patients identifiés aujourd'hui et ce mois (droits vérifiés) ;
- prises en charge en attente, validées, rejetées ;
- consultations ;
- factures transmises, acceptées, rejetées ;
- délai moyen de paiement.

**Montants**, visibles selon votre rôle :
- à facturer, facturé, accepté, payé, restant dû, rejeté ;
- **une ligne par devise**, sans conversion : le XAF et le XOF ne sont jamais additionnés.

Une facture acceptée n'est pas une facture payée : « Payé » ne compte que les paiements enregistrés par la mutuelle.

**Graphiques** : évolution sur 12 mois, paiements reçus par mois, répartition par mutuelle, actes les plus fréquents.

**Alertes** :
- agrément ou document qui expire ;
- convention arrivant à échéance, échue ou suspendue ;
- factures non payées au-delà du délai de paiement fixé par la convention (seulement si la convention en fixe un) ;
- rejets récents ;
- paiements reçus ;
- nouvelle convention, ou demande d'affiliation refusée.

## 3. Ouvrir le portail d'une mutuelle
Menus **Vérifier les droits**, **Prises en charge** et **Mes factures** : choisissez la mutuelle, puis **Ouvrir**.

**Vérifier les droits depuis l'espace prestataire** : saisissez le code de la carte, ou lisez son QR code (caméra ou photo), puis **Rechercher dans mes mutuelles**.
- La carte est recherchée dans toutes vos mutuelles conventionnées.
- Le portail de la bonne mutuelle s'ouvre avec le code déjà saisi : cliquez sur **Vérifier les droits**.
- Si la carte existe dans plusieurs mutuelles, choisissez celle de la personne.
- Si aucune ne la connaît : **BÉNÉFICIAIRE NON IDENTIFIÉ**.

Le portail de la mutuelle s'ouvre directement à votre nom, sans nouveau mot de passe ni nouveau code. Le lien d'entrée ne sert qu'une fois et expire au bout de 60 secondes. Les données des adhérents restent chez la mutuelle. Pour revenir, utilisez **← Retour à l'espace prestataire**.

Ce que vous pouvez faire dans le portail dépend de votre rôle. Par exemple :
- le caissier vérifie les droits mais ne déclare pas de soins ;
- l'agent de facturation demande les paiements ;
- le médecin ne voit pas les factures.

La mutuelle peut aussi couper l'accès d'une personne à son portail. Dans ce cas, un message vous l'indique à l'ouverture.

## 4. Vérifier les droits d'un patient
Menu **Vérifier les droits** du portail de la mutuelle.

### 4.1 Avec la carte
- saisir le **code adhérent** imprimé sur la carte (ex. `MUT-000123`) ;
- **Scanner avec la caméra** le QR code de la carte (téléphone ou tablette) ;
- **Photo de la carte** : prenez le QR en photo, la lecture se fait dans le navigateur.

### 4.2 Sans la carte
Section **Sans la carte : rechercher le bénéficiaire**. Deux critères sont toujours exigés :
- **nom + date de naissance complète** (prénom facultatif) : trouve les adhérents **et leurs ayants droit** ;
- **téléphone + année de naissance** : trouve les adhérents.

Au plus 5 résultats s'affichent, avec le code de carte masqué. Cliquez sur **Vérifier ses droits** : le choix reste valable 15 minutes, et seulement pour vous. Chaque recherche est enregistrée à votre nom et peut être contrôlée par la mutuelle. Si trop de personnes correspondent, précisez la recherche.

### 4.3 Résultat
Le statut s'affiche en clair, avec la date et l'heure de la vérification, et celles de la vérification précédente faite par votre établissement :

| Statut | Signification |
|---|---|
| **DROITS ACTIFS** | Les soins peuvent être pris en charge. |
| **DROITS ACTIFS — ÉTABLISSEMENT HORS RÉSEAU** | La garantie de l'adhérent ne couvre pas votre établissement. |
| **DROITS EN ATTENTE DE CONFIRMATION** | Adhésion pas encore validée par la mutuelle, ou période d'observation en cours. |
| **DROITS SUSPENDUS** | Adhérent suspendu ou cotisations en retard. |
| **DROITS EXPIRÉS** | Adhésion terminée, ayant droit retiré ou aucune garantie en cours. |
| **BÉNÉFICIAIRE NON IDENTIFIÉ** | Code, carte ou recherche sans correspondance. |

Sous le statut, on trouve :
- **Identité** : nom, qualité (adhérent principal ou ayant droit), n° d'adhérent, date de naissance, sexe, statut, mutuelle.
- **Situation mutualiste** :
  - garantie, cotisations (à jour, ou en retard depuis le…), dernière échéance réglée ;
  - taux de couverture, ticket modérateur ;
  - plafonds, avec le **reste** de l'année pour l'adhérent ;
  - actes non couverts ;
  - présence de votre établissement dans le réseau de la garantie.
- **Prises en charge de votre établissement** pour ce bénéficiaire sur 12 mois, si votre rôle le permet. Les soins faits ailleurs ne sont **jamais** affichés.

Aucune donnée médicale ne s'affiche.

### 4.4 Estimer la prise en charge avant les soins
Après une vérification positive, choisissez l'acte et le montant prévu, puis cliquez sur **Calculer**. L'estimation affiche :
- la part de la mutuelle et ce que le patient paiera ;
- la part hors taux de couverture ;
- la part **non couverte** (acte exclu, ou montant au-delà du plafond) ;
- le plafond restant avant et après les soins ;
- le tarif conventionnel de l'acte, s'il a été fixé.

Une alerte s'affiche si le montant dépasse le tarif conventionnel. Vous pouvez **imprimer** l'estimation pour le patient.

L'estimation **n'est ni un accord de prise en charge ni une facture**, et rien n'est enregistré. Aucun taux n'est inventé : tout vient de la garantie de l'adhérent.

## 5. Déclarer une prise en charge
Après une vérification positive, cliquez sur **Déclarer une prise en charge**, puis renseignez :
- la personne soignée (l'adhérent ou une personne à sa charge) ;
- l'acte ;
- la date des soins (aujourd'hui ou dans les 30 derniers jours) ;
- le montant total.

N'indiquez aucun diagnostic. La part de la mutuelle et la part du patient sont calculées selon la garantie de l'adhérent et affichées après l'enregistrement.

**Déclaration peut-être en double.** Si votre établissement a déjà déclaré le même acte, pour la même personne et à la même date, un avertissement s'affiche et rien n'est enregistré. S'il s'agit vraiment d'un second acte, cochez la case de confirmation puis cliquez sur **Déclarer quand même**. La mutuelle en est informée pour contrôle.

## 6. Suivre ses prises en charge
Menu **Prises en charge** (dans le portail : **Mes prises en charge**). Filtres : en attente de validation, validées, rejetées.
- Une prise en charge **rejetée** affiche le **motif** donné par la mutuelle.
- Les rejets antérieurs au 15/11/2026 n'ont pas de motif enregistré : contactez la mutuelle.

## 7. Facturer : bordereaux, contrôle et paiement (depuis le 26/11/2026)
Menu **Mes factures**.

**Envoyer une facture (bordereau)**
1. Les prestations **validées** par la mutuelle apparaissent dans « Prestations validées à facturer ». Le montant de chaque ligne est la part de la mutuelle (tiers payant).
2. Cochez les prestations à regrouper dans une même facture. Elles sont toutes cochées au départ ; le total se met à jour.
3. Indiquez votre n° de facture si vous en avez un, joignez si possible la facture en PDF (5 Mo au maximum), puis cliquez sur **Demander le paiement (envoyer la facture)**.
4. La facture reçoit une référence **BOR-AAAA-NNNNN**. Sa page de détail s'imprime comme **bordereau** (bouton « Imprimer le bordereau ») ; le navigateur peut l'enregistrer en PDF.

Une prestation ne peut figurer que dans **une seule facture** : un double clic ou un second envoi est refusé.

**Contrôle par la mutuelle**
- La mutuelle contrôle **chaque ligne** : acceptée, ou rejetée avec un motif.
- Quand toutes les lignes sont contrôlées, la facture est **validée** pour le montant des lignes acceptées. Vous recevez un avis.
- **Ligne rejetée** : le motif s'affiche dans le détail de la facture, et la prestation revient dans « à facturer » avec la mention « Renvoi ». Corrigez ce qui doit l'être, puis renvoyez-la dans une nouvelle facture.
- **Facture entièrement rejetée** (doublon, pièce illisible…) : toutes ses prestations reviennent dans « à facturer ».

**Paiement**
- **Validée ne veut pas dire payée.** Une facture n'est « Payée » que lorsque la mutuelle a enregistré un paiement **effectué**, avec sa date, son mode et sa **référence** (n° de virement, de transaction Mobile Money ou de reçu). Ces informations s'affichent sur la facture et dans l'avis reçu.
- La mutuelle paie **hors de la plateforme** : MX-CONNECT ne détient aucun fonds.

**États d'une facture** : en contrôle → validée, à payer → payée ; ou rejetée.

**Export** : le bouton **Exporter les lignes (CSV)** donne toutes vos lignes facturées, avec leur état, le motif d'un rejet, la date et la référence du paiement. Utile pour rapprocher vos relevés bancaires.

Les factures envoyées avant le 26/11/2026, une par prise en charge, gardent leur fonctionnement.

## 8. Convention échue ou suspendue
- **Convention arrivée à échéance** : vous ne pouvez plus vérifier de droits ni déclarer de soins. Vous pouvez encore facturer les soins déjà validés.
- **Convention suspendue par la mutuelle**, ou **établissement désactivé** : seule la consultation de votre historique reste possible.

## 9. Gérer l'établissement (administrateur, gestionnaire administratif)
- **Profil de l'établissement** : nom, type, agrément et date de validité, spécialités, adresse, coordonnées GPS (lien OpenStreetMap), téléphones, e-mail et horaires. Ces informations sont visibles par vos mutuelles.
- **Coordonnées bancaires** (administrateur seulement) : banque, titulaire, RIB, SWIFT, Mobile Money. Elles sont stockées chiffrées. Les mutuelles paient hors de la plateforme.
- **Agréments et documents** : PDF de 5 Mo au plus (agrément, convention signée, assurance, registre de commerce, attestation fiscale, RIB…), avec une date d'expiration et la mutuelle concernée. Un document retiré reste dans l'historique.
- **Conventions et tarifs** :
  - pour chaque mutuelle : situation de la convention, n°, dates, délais de transmission et de paiement, conditions de facturation, garanties qui acceptent l'établissement, et catalogue des actes avec le tarif conventionnel (« Non défini » si la mutuelle n'en a pas fixé) ;
  - demander une affiliation à une autre mutuelle, ou retirer une demande.

## 10. Personnel et droits (administrateur)
**Personnel et utilisateurs** → **Ajouter une personne** : nom, e-mail (identifiant), rôle et service.
- Un mot de passe provisoire s'affiche **une seule fois** : transmettez-le à la personne.
- Si la personne a déjà un compte prestataire (dans un autre établissement), elle est simplement rattachée et garde son mot de passe.

**Rôle et droits** : chaque rôle a des droits par défaut, rappelés dans le tableau en bas de page. Vous pouvez cocher ou décocher des droits pour chaque personne.
- « Gérer le personnel » reste réservé au rôle Administrateur.
- L'établissement garde toujours au moins un administrateur actif.

**Désactiver** une personne coupe immédiatement son accès, y compris dans les portails des mutuelles déjà ouverts.

**Réinitialiser** remet un mot de passe provisoire et oblige à refaire la double authentification (téléphone perdu, par exemple). Ce n'est pas possible pour un compte aussi utilisé dans un autre établissement : la personne utilise alors « Mot de passe oublié ».

## 11. Avis des mutuelles (depuis le 25/11/2026)

La **cloche** en haut de l'écran indique le nombre d'avis non lus. Elle mène à **Avis des mutuelles**. Vous y êtes prévenu quand une mutuelle :

- valide ou rejette une prise en charge, avec le motif ;
- paie ou rejette une facture, avec le motif ;
- accorde ou refuse un accord préalable, avec son numéro et le montant accordé ;
- accepte ou refuse votre demande d'affiliation.

Chaque avis a un bouton qui ouvre directement l'écran concerné chez la mutuelle.

Vous ne voyez que les avis utiles à votre rôle : par exemple, un médecin ne voit pas les paiements. Les avis ne contiennent jamais de détail médical.

## 12. Bonnes pratiques
- Ne partagez jamais votre compte : chaque action est enregistrée à votre nom, dans l'espace prestataire comme dans chaque mutuelle.
- Déconnectez-vous sur un poste partagé.
- Un montant déclaré au-dessus du tarif conventionnel est signalé à la mutuelle pour examen. Ce n'est ni un refus ni une accusation.
- Sans connexion Internet, la page « Pas de connexion » s'affiche. Aucune vérification de droits n'est possible hors ligne. Un acte urgent ne doit jamais être retardé pour cette raison : soignez d'abord, puis déclarez dès le retour de la connexion ou contactez la mutuelle.

## 13. Messages et réclamations sur une facture (depuis le 10/12/2026)

- **Poser une question** : ouvrez la facture concernée depuis « Mes factures », écrivez votre question dans « Messages et réclamation », puis cliquez sur « Envoyer à la mutuelle ».
- **Faire une réclamation** :
  - choisissez « Faire une réclamation », puis le motif : montant contesté, ligne ou facture rejetée, retard de paiement ou autre ;
  - indiquez si besoin la somme contestée, puis expliquez votre demande ;
  - une seule réclamation peut être en cours par facture.
- **Réponse de la mutuelle** : vous recevez un avis dans votre espace (cloche). Les fils non lus sont signalés dans « Messages et réclamations ».
- **Décision** : la mutuelle accepte ou refuse la réclamation ; un refus est toujours motivé. Si une correction est accordée, elle apparaît ensuite dans la facture (ligne revue, paiement).
- **Retrait** : tant qu'elle est en cours, vous pouvez retirer votre réclamation.
- **Pas d'information médicale** : n'écrivez jamais de diagnostic ou de traitement dans un message ; indiquez seulement les références (facture, n° de prestation, date des soins).

## 14. Hospitalisations (depuis le 13/12/2026)

1. **Vérifiez les droits** du patient, puis choisissez **Ouvrir un séjour (hospitalisation)**.
2. Indiquez :
   - la personne hospitalisée ;
   - le type de séjour (hospitalisation complète ou de jour) ;
   - la date d'entrée (jusqu'à 30 jours en arrière) ;
   - « Admission en urgence » si c'est le cas.

   **N'indiquez aucun diagnostic.**
3. Sur la fiche du séjour (**Hospitalisations** dans le menu), **déclarez les soins** au fur et à mesure ou à la sortie. Ils sont datés entre l'entrée et la sortie. Le plafond « par séjour » de la garantie s'applique à leur ensemble.
4. **Enregistrez la sortie.** Une hospitalisation de jour se termine le jour de l'entrée. Vous avez ensuite 30 jours pour déclarer les derniers soins.
5. Un séjour ouvert par erreur et sans soins peut être **annulé** avec un motif.

La facturation ne change pas : les soins validés par la mutuelle se facturent dans « Mes factures ».

## 15. Ruptures de stock (depuis le 14/12/2026)

Menu **Ruptures de stock** du portail de chaque mutuelle :

1. **Déclarer une rupture de stock** :
   - choisissez le médicament dans la liste de la mutuelle, et la date de début (jusqu'à 30 jours en arrière) ;
   - si vous la connaissez, indiquez la date de retour prévue ;
   - vous pouvez ajouter une précision pratique (par exemple « en attente du fournisseur »). Jamais d'information sur un patient.
2. Mettez à jour la **date de retour prévue** si elle change. Une date dépassée est signalée « retour prévu dépassé ».
3. Dès que le médicament est de nouveau disponible : **Fin de la rupture**.

La mutuelle voit vos ruptures dès leur enregistrement, pour orienter ses adhérents.

Si vous délivrez un médicament que vous avez déclaré en rupture, la mutuelle reçoit un signal à vérifier. Pensez à clore la rupture dès le retour en stock.

## 16. Installer l'application MX-CONNECT PRO (depuis le 15/12/2026)

L'espace prestataire s'installe comme une application, sur ordinateur ou sur Android :

1. Ouvrez **https://m.araild.com/applications** (carte « MX-CONNECT PRO ») ou directement **https://m.araild.com/espace-prestataire/installer**.
2. Touchez **INSTALLER SUR PC** ou **INSTALLER SUR ANDROID**, puis confirmez dans la fenêtre du navigateur. Si la fenêtre ne s'ouvre pas, un guide adapté à votre appareil s'affiche (avec un QR code pour passer de l'ordinateur au téléphone).
3. L'icône **MX-CONNECT PRO** (logo avec la pastille « PRO ») apparaît sur le bureau ou l'écran d'accueil. Elle s'ouvre sur la connexion à l'espace prestataire, avec la double authentification habituelle.

Bon à savoir :

- MX-CONNECT PRO et MX-CONNECT SOCIAL peuvent être installées toutes les deux sur le même appareil.
- Les pages d'une mutuelle (vérification des droits, déclarations) s'ouvrent dans la même fenêtre, avec une barre d'adresse.
- Sans Internet, une page « Pas de connexion » s'affiche. **Aucun droit ne se vérifie hors ligne** et aucune donnée de patient n'est conservée sur l'appareil.

## 17. Figurer dans l'annuaire public (depuis le 25/12/2026)

Le réseau social MX-CONNECT propose un **annuaire des établissements de soins** : https://m.araild.com/etablissements. Le public y cherche un établissement par nom, spécialité, quartier, type ou ville, et voit les mutuelles avec lesquelles il a une convention.

1. Espace prestataire → **Fiche de l'établissement**.
2. Dans le cadre **Annuaire public**, cochez « Faire figurer l'établissement dans l'annuaire public… », puis **Enregistrer la fiche**.
3. Un lien **Voir la fiche publique ↗** apparaît. Pour vous retirer, décochez la case et enregistrez.

Ce qui est publié : nom, type, adresse, ville, téléphones, e-mail, horaires, spécialités, agrément, position (lien vers la carte) et les mutuelles dont la convention est **en place** (pas une demande en cours ni une mutuelle suspendue).
Ce qui n'est **jamais** publié : coordonnées bancaires, personnel, documents, données de patients.

Seul un établissement **actif** et **reconnu par une mutuelle** apparaît, même si la case est cochée. Seuls les administrateurs et gestionnaires administratifs de l'établissement peuvent modifier ce choix.
