<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du guide MX-CONNECT PARTNERS |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les captures de ce guide ont été réalisées sur une copie de l'application, avec des **données fictives** (partenaire, prospects, mutuelle et montants d'exemple). Le texte du contrat, les taux de commission et les montants de bonus y sont **volontairement masqués** : ils relèvent du contrat signé entre chaque partenaire et ARAILD et ne figurent pas dans ce guide.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce guide

Ce guide s'adresse aux **partenaires commerciaux** de MX-CONNECT : consultants, intégrateurs, ONG, associations et entreprises qui font connaître la plateforme aux mutuelles de santé. Il décrit la version **2027.01.11** de l'application.

Il explique **comment utiliser l'espace partenaire**. Il ne contient **ni le contrat de partenariat, ni la grille de commissions, ni le montant des bonus** : ces conditions sont celles du contrat que chaque partenaire signe avec ARAILD.

**Comment lire les procédures** : les noms de menus, de boutons et de champs sont écrits **en gras**, tels qu'ils apparaissent à l'écran. Un chemin s'écrit **Menu → Écran**.

| Encadré | Signification |
|---|---|
| **Astuce** | Un conseil pour gagner du temps |
| **Attention** | Une erreur à éviter, une action définitive |
| **Bon à savoir** | Une règle de fonctionnement de l'application |

# Partie 1 — Présentation de MX-CONNECT PARTNERS

## 1.1 Ce que fait MX-CONNECT PARTNERS

MX-CONNECT PARTNERS est le programme partenaire de MX-CONNECT. Dans l'**espace organisation**, un partenaire peut :

- obtenir son **code partenaire**, son **lien de recommandation** et son **QR code** ;
- suivre les **visites** de son lien et les **demandes de démonstration** qu'il a apportées ;
- voir ses **mutuelles clientes**, rattachées à son partenariat par l'équipe MX-CONNECT ;
- suivre ses **prospects** étape par étape ;
- lire et accepter le **contrat de partenariat** en vigueur ;
- suivre ses **commissions**, son **relevé mensuel** et les **campagnes** ;
- indiquer un **numéro de versement Mobile Money** ;
- gérer son **équipe** et relier ses outils par **API**, en lecture seule.

## 1.2 Le parcours d'un partenaire

| Étape | Qui | Ce qui se passe |
|---|---|---|
| 1. Candidature | Le futur partenaire | Formulaire public **Devenir partenaire** |
| 2. Examen | Équipe MX-CONNECT | Candidature acceptée ou refusée avec un motif |
| 3. Contrat | ARAILD et le partenaire | Conditions fixées dans un contrat signé ; acceptation de la version en vigueur dans l'espace |
| 4. Accès et code | Équipe MX-CONNECT | Premier accès du responsable ; code activé après la signature du contrat |
| 5. Recommandation | Le partenaire | Partage du lien ou du QR code ; suivi des prospects |
| 6. Rattachement | Équipe MX-CONNECT | Une mutuelle devenue cliente est rattachée au partenariat |
| 7. Rémunération | Équipe MX-CONNECT | Commissions calculées sur les factures d'abonnement **payées**, validées puis payées hors plateforme |

## 1.3 Les principes à connaître

1. **Aucune identité des personnes** qui demandent une démonstration par votre lien : seulement la date, la taille annoncée et l'état de traitement.
2. **Coordonnées des prospects seulement avec leur accord** : sans la case de consentement, elles ne sont pas enregistrées.
3. **Un seul partenaire par mutuelle** : c'est l'équipe MX-CONNECT qui rattache une mutuelle cliente.
4. **Rémunération selon le contrat** : rien n'est dû, ni par vous ni à vous, avant la signature d'un contrat.
5. **MX-CONNECT ne détient aucun fonds** : aucune commission n'est encaissée en ligne ; les paiements reçus sont enregistrés avec leur référence.
6. **Pas de conversion de devises** : les montants restent dans la devise de la facture.
7. **Aucune donnée de santé** dans l'espace partenaire ni dans les notes de prospects.

## 1.4 Ce qui n'existe pas dans cette version

Pour éviter toute confusion : le partenaire **ne peut pas** rattacher lui-même une mutuelle cliente, modifier le contrat, voir les factures des mutuelles, connaître l'identité des personnes venues par son lien, ni encaisser un paiement en ligne. Le programme ne donne accès à aucune donnée d'adhérent.

# Partie 2 — Accès à la plateforme

## 2.1 Déposer une candidature

**Chemin** : `https://m.araild.com/partenaires` (lien **Partenaires** en pied de page du site, ou carte sur **Se connecter**).

![Page publique du programme partenaire](../captures/pa-programme-public.png){width=15cm}

1. Lisez les quatre étapes (Candidature, Examen et contrat, Code et lien, Suivi).
2. Dans **Devenir partenaire**, remplissez **Nom et prénom**, **Structure**, **Vous êtes** (Personne (indépendant), Entreprise, Association ou ONG, Autre), **E-mail**, et si besoin **Téléphone**, **Pays**, **Ville** et **Votre réseau et vos activités**.
3. Cochez « J'accepte que l'équipe MX-CONNECT traite ma candidature et me recontacte ».
4. Cliquez sur **Envoyer ma candidature**.

**Résultat attendu** : « Merci ! Votre candidature est enregistrée. L'équipe MX-CONNECT l'examine et vous répond par e-mail. »

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Aucun engagement et aucun paiement ne sont demandés pour candidater. Rien n'est dû, ni par vous ni à vous, avant la signature d'un contrat. »
:::

## 2.2 Premier accès, connexion et double authentification

Si la candidature est retenue, l'équipe MX-CONNECT crée votre organisation et ouvre l'accès du **Responsable du partenariat** : adresse `https://m.araild.com/espace-organisation/connexion`, identifiant (e-mail) et **mot de passe provisoire**.

À la première connexion : remplacez le mot de passe provisoire (10 caractères au moins, lettres et chiffres), puis activez la **double authentification** avec Google Authenticator ou Microsoft Authenticator. Ensuite, à chaque connexion : e-mail, mot de passe, puis code à 6 chiffres.

::: {custom-style="BonASavoir"}
**Bon à savoir —** ces écrans sont communs à toutes les organisations ; ils sont illustrés dans le guide MX-CONNECT FEDERATION (partie 2). Le mot de passe oublié, la langue et « Mes espaces » fonctionnent de la même façon.
:::

# Partie 3 — Rôles et permissions

## 3.1 Les rôles de l'équipe

| Rôle (libellé de l'application) | Pour qui | Ce qu'il fait |
|---|---|---|
| **Responsable du partenariat** | Dirigeant de la structure partenaire | Tout : contrat, commissions, relevé, numéro de versement, équipe, API |
| **Agent commercial** | Commercial, chargé de prospection | Code et lien, prospects, campagnes ; ne voit pas l'argent |

## 3.2 Droits de chaque rôle

<!-- INCLURE matrice-partners.md -->

::: {custom-style="BonASavoir"}
**Bon à savoir —** les montants (commissions, relevé, paiements) sont réservés au **Responsable du partenariat**. Un agent commercial qui ouvre ces écrans reçoit un refus d'accès.
:::

# Partie 4 — Guide pratique

# Chapitre A — Recommander MX-CONNECT

## A1 — Le tableau de bord

**Profils** : tous. **Chemin** : **Tableau de bord**.

![Tableau de bord du partenaire (données fictives)](../captures/pa-tableau-de-bord.png){width=16cm}

Trois chiffres : **Visites du lien (30 jours)** (une visite par navigateur et par jour), **Demandes de démonstration** (et celles des 30 derniers jours) et **Membres de l'équipe**. Le bouton **Voir mon code et mon lien** ouvre le programme partenaire.

## A2 — Votre code, votre lien et votre QR code

**Profils** : tous. **Chemin** : **Programme partenaire**.

![Programme partenaire : code, lien, chiffres et mutuelles clientes (données fictives)](../captures/pa-programme.png){width=16cm}

1. Repérez votre **Code partenaire** et votre **Lien** (adresse du site suivie de `?ref=` et de votre code).
2. Cliquez sur **Copier** pour coller le lien dans un message, un e-mail ou une présentation.
3. Enregistrez le **QR code** (clic droit ou appui long sur l'image) pour vos supports imprimés.

**Comment les demandes vous sont attribuées** : une demande de démonstration envoyée dans les **90 jours** suivant la visite de votre lien est attribuée à votre code. C'est le **premier lien visité** qui compte.

| Message affiché | Signification |
|---|---|
| Votre code de recommandation n'est pas encore activé | L'équipe MX-CONNECT l'active après la signature du contrat |
| Votre code est suspendu | Le lien reste accessible mais ne compte plus de visites ni de demandes ; contactez l'équipe MX-CONNECT |
| Le contrat de partenariat (version …) est à accepter | Le responsable doit lire et accepter la version en vigueur (A6) |

::: {custom-style="Astuce"}
**Astuce —** imprimez le QR code sur vos cartes de visite et vos supports de formation : un responsable de mutuelle peut ouvrir le site depuis son téléphone sans recopier l'adresse.
:::

## A3 — Suivre les visites et les demandes

Sur **Programme partenaire** : **Visites (30 jours)**, **Visites au total**, **Demandes (30 jours)**, **Demandes au total**, puis la liste **Demandes de démonstration attribuées**.

Chaque demande montre seulement sa date, la taille annoncée (par exemple « Moins de 1 000 adhérents ») et son état de traitement par l'équipe MX-CONNECT (**Nouvelle**, **Contactée**, **Clôturée**).

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Pour protéger les personnes, ni leur nom ni leurs coordonnées ne sont affichés. » Pour suivre une structure que vous connaissez, enregistrez-la vous-même comme prospect (A5), avec son accord.
:::

## A4 — Les mutuelles clientes

Sur **Programme partenaire**, le cadre **Mutuelles clientes** liste les mutuelles rattachées à votre partenariat par l'équipe MX-CONNECT, avec leurs dates (**depuis le …**, **jusqu'au …**) et leur état.

Le rattachement est décidé par l'équipe MX-CONNECT : **un seul partenaire par mutuelle**. Signalez-lui toute mutuelle que vous avez accompagnée jusqu'à l'abonnement.

## A5 — Suivre ses prospects

**Profils** : tous. **Chemin** : **Prospects**.

![Liste des prospects par étape (données fictives)](../captures/pa-prospects.png){width=16cm}

Les filtres **Tous**, **Nouveau**, **Contacté**, **Démonstration**, **Proposition**, **Gagné**, **Perdu** donnent le nombre de prospects à chaque étape.

**Ajouter ou mettre à jour un prospect** : **Nouveau prospect**, ou cliquer sur un prospect existant.

![Fiche d'un prospect](../captures/pa-prospect-fiche.png){width=16cm}

1. **Structure**, **Type** (Mutuelle de santé, Fédération ou réseau, ONG ou association, Entreprise, Autre), **Ville**, **Pays**.
2. **Personne de contact** : cochez d'abord « La personne a accepté que je garde ses coordonnées pour la suivre », précisez **Comment l'accord a été obtenu** (par exemple « échange téléphonique du 12/01 »), puis **Nom**, **Téléphone**, **E-mail**.
3. **Étape** et **Prochaine action le**.
4. Si l'étape est **Perdu** : **Si perdu : pourquoi** (obligatoire).
5. **Notes**, puis **Enregistrer**.

**Erreurs fréquentes** : « Indiquez comment la personne a accepté d'être suivie (ex. échange téléphonique du 12/01). » ; « Indiquez pourquoi le prospect est perdu. »

::: {custom-style="Attention"}
**Attention —** sans la case de consentement, les coordonnées ne sont **pas enregistrées**. N'inscrivez aucune information de santé. Passer un prospect à **Gagné** ne le rattache pas : le passage en client est décidé par l'équipe MX-CONNECT.
:::

# Chapitre B — Contrat et rémunération

## B1 — Lire et accepter le contrat

**Profils** : lire = tous ; accepter = Responsable du partenariat. **Chemin** : **Contrat de partenariat**.

![Contrat de partenariat (texte masqué)](../captures/pa-contrat.png){width=16cm}

1. Lisez la version en vigueur (numéro et date en haut à droite).
2. Cochez « J'ai lu ce contrat et je l'accepte au nom de … ».
3. Cliquez sur **Accepter le contrat**.

**Résultat attendu** : « Accepté le … par … ». Une nouvelle version publiée par ARAILD devra être acceptée à son tour.

Si aucune version n'est publiée, l'écran indique : « Aucun contrat n'est encore en vigueur : l'équipe MX-CONNECT vous informera dès qu'il sera publié. »

## B2 — Les commissions

**Profil** : Responsable du partenariat. **Chemin** : **Commissions**.

![Commissions (détail masqué ; données fictives)](../captures/pa-commissions.png){width=16cm}

Une commission apparaît quand une mutuelle rattachée à votre partenariat **paie une facture d'abonnement** ; elle est calculée selon votre contrat, dans la devise de la facture, jamais convertie. Les totaux sont présentés par devise :

| État | Signification |
|---|---|
| **À valider** | Calculée, en attente de contrôle par l'équipe MX-CONNECT |
| **Validées, à payer** | Contrôlée, en attente de paiement |
| **Payées** | Comprise dans un paiement enregistré |
| **À régulariser** | Facture annulée après paiement de la commission : montant à régulariser |

Le cadre **Paiements reçus** liste chaque paiement : date, montant, mode (virement bancaire, MTN Mobile Money, Orange Money, versement CamPay, autre) et référence.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les taux, la durée de rémunération et les bonus sont ceux de **votre contrat signé avec ARAILD** ; ils ne sont pas repris dans ce guide. Un paiement est toujours enregistré avec sa référence, et jamais par la personne qui a validé les commissions.
:::

## B3 — Le relevé mensuel

**Profil** : Responsable du partenariat. **Chemin** : **Relevé mensuel**.

![Relevé mensuel (données fictives)](../captures/pa-releve.png){width=16cm}

1. Choisissez le **Mois**.
2. Lisez, par devise : **Gagné** (commissions et bonus du mois, à la date de paiement de la facture), **Payé** (paiements reçus dans le mois) et **Reste à payer** en fin de mois, puis le détail ligne par ligne.
3. Exportez en **Excel** ou **CSV** pour votre comptabilité.

## B4 — Les campagnes

**Profils** : tous. **Chemin** : **Campagnes**.

![Campagnes (montant du bonus masqué)](../captures/pa-campagnes.png){width=16cm}

Une campagne récompense les **nouvelles mutuelles clientes rattachées pendant la campagne et ayant payé une facture d'abonnement pendant cette même période**. Chaque campagne indique ses dates, son état et votre progression (par exemple « 0 / 2 nouvelle(s) mutuelle(s) payante(s) »). À la clôture de la campagne, un bonus obtenu apparaît « à valider » dans vos commissions.

## B5 — Le numéro de versement Mobile Money

**Profil** : Responsable du partenariat. **Chemin** : **Programme partenaire** → **Versements Mobile Money**.

1. Saisissez le **Numéro MTN ou Orange Money** sur lequel les sommes prévues par votre contrat peuvent vous être versées (CamPay).
2. Cliquez sur **Enregistrer**.

::: {custom-style="Attention"}
**Attention —** vérifiez le numéro avant d'enregistrer : un versement envoyé sur un mauvais numéro est difficile à récupérer. MX-CONNECT ne vous demandera jamais de payer pour recevoir une commission.
:::

# Chapitre C — Administrer l'espace

## C1 — Équipe et accès

**Profil** : Responsable du partenariat. **Chemin** : **Équipe et accès**.

![Équipe du partenaire](../captures/pa-equipe.png){width=16cm}

Ajoutez vos agents commerciaux (**Prénom**, **Nom**, **E-mail (identifiant)**, **Téléphone**, **Rôle**, puis **Ajouter**). Le mot de passe provisoire est affiché **une seule fois**. Sous chaque nom, **Rôle et accès** permet de changer le rôle, de désactiver ou rétablir l'accès, de créer un nouveau mot de passe provisoire ou de réinitialiser la double authentification.

## C2 — Paramètres et API

- **Paramètres** : vos informations, votre mot de passe, vos organisations.
- **API** (responsable seul) : jetons en lecture seule pour relier vos outils, avec deux données accessibles : **Programme partenaire (visites, demandes, mutuelles clientes)** et **Commissions et paiements**. Le jeton n'est affiché qu'une fois ; **Révoquer** le coupe immédiatement. Documentation : `https://m.araild.com/developpeurs/api`.

# Partie 5 — Circuits de travail

## W1 — De la candidature au premier lien

1. Le futur partenaire envoie sa candidature (`/partenaires`).
2. L'équipe MX-CONNECT l'examine et répond par e-mail.
3. ARAILD et le partenaire signent le contrat ; le responsable l'accepte dans l'espace.
4. L'équipe MX-CONNECT active le code.
5. Le responsable copie son lien, enregistre son QR code et ajoute ses agents.

## W2 — D'un prospect à une mutuelle cliente

1. L'agent enregistre le prospect, avec son accord pour garder les coordonnées.
2. Il partage le lien ; la mutuelle demande une démonstration (attribuée au code).
3. Il fait avancer l'étape : Contacté → Démonstration → Proposition.
4. La mutuelle s'abonne ; l'équipe MX-CONNECT la rattache au partenariat.
5. Le prospect passe **Gagné** ; la mutuelle apparaît dans **Mutuelles clientes**.

## W3 — Le suivi mensuel de la rémunération

1. Le responsable ouvre **Relevé mensuel** du mois écoulé.
2. Il vérifie les commissions et bonus gagnés, les paiements reçus et le reste à payer.
3. Il exporte le relevé (Excel) pour sa comptabilité.
4. Il rapproche chaque paiement reçu de sa référence.

# Partie 6 — Tableaux de bord et suivis

| Écran | Contenu | Exports |
|---|---|---|
| **Tableau de bord** | Visites (30 jours), demandes, équipe | — |
| **Programme partenaire** | Code, lien, QR, visites, demandes attribuées, mutuelles clientes | — |
| **Prospects** | Prospects par étape, prochaines actions | — |
| **Commissions** | Totaux par état et par devise, détail, paiements reçus | — |
| **Relevé mensuel** | Gagné, payé, reste à payer, détail | Excel, CSV |
| **Campagnes** | Campagnes en cours, progression | — |
| **API** | Programme et commissions en JSON | Lecture par jeton |

# Partie 7 — Sécurité, confidentialité et éthique

1. **Identité des personnes** : l'application ne vous montre jamais qui a demandé une démonstration par votre lien.
2. **Prospects** : enregistrez des coordonnées seulement avec l'accord de la personne, et notez comment il a été obtenu ; supprimez de vos notes toute information de santé.
3. **Honnêteté commerciale** : présentez seulement les fonctions réellement disponibles de MX-CONNECT ; n'annoncez ni prix ni remise sans accord écrit d'ARAILD.
4. **Argent** : la plateforme ne détient aucun fonds ; aucun paiement ne vous sera demandé pour recevoir une commission.
5. **Comptes** : un compte par personne, double authentification obligatoire ; désactivez les comptes des agents qui partent.
6. **Jetons d'API** : à garder comme des mots de passe, à révoquer en cas de doute.
7. **Cadre légal** : le partenaire reste responsable des données qu'il collecte, conformément aux règles en vigueur au Cameroun sur la protection des données personnelles.

# Partie 8 — Cas pratiques

Les noms et chiffres sont des **exemples fictifs**.

## Cas 1 — Présenter MX-CONNECT lors d'un atelier

**Situation** : un consultant anime un atelier avec dix mutuelles à Mbalmayo.

**Étapes** : il imprime le QR code (A2) sur le support de l'atelier ; à la fin, il enregistre les mutuelles intéressées comme prospects, avec leur accord (A5).

**Résultat attendu** : les visites et demandes venues du QR code apparaissent dans **Programme partenaire** sous 90 jours.

## Cas 2 — Une demande de démonstration sans nom

**Situation** : une demande « 1 000 à 5 000 adhérents » apparaît, sans nom.

**Étapes** : c'est normal (A3) ; l'équipe MX-CONNECT traite la demande. Si vous pensez connaître la mutuelle, contactez-la directement et enregistrez-la comme prospect avec son accord.

## Cas 3 — Un prospect perdu

**Situation** : la Mutuelle Exemple du Littoral choisit un autre outil.

**Étapes** : ouvrir la fiche, choisir l'étape **Perdu**, indiquer « Choix d'un autre outil » dans **Si perdu : pourquoi**, puis **Enregistrer** (A5).

## Cas 4 — Vérifier un paiement reçu

**Situation** : le responsable reçoit un virement et veut savoir à quoi il correspond.

**Étapes** : ouvrir **Commissions** → **Paiements reçus** et retrouver la référence ; ouvrir **Relevé mensuel** du mois pour voir les commissions concernées (B2, B3).

## Cas 5 — Une nouvelle version du contrat

**Situation** : le programme partenaire affiche « Le contrat de partenariat (version …) est à accepter ».

**Étapes** : le responsable clique sur **Lire le contrat**, lit la nouvelle version, coche la case puis **Accepter le contrat** (B1). En cas de question, il contacte l'équipe MX-CONNECT avant d'accepter.

# Partie 9 — Questions fréquentes

**1. Faut-il payer pour devenir partenaire ?**
Non. Aucun engagement et aucun paiement ne sont demandés pour candidater.

**2. Combien vais-je gagner ?**
Les conditions de rémunération sont celles de votre contrat signé avec ARAILD ; elles ne figurent pas dans ce guide.

**3. Pourquoi mon code n'est-il pas encore activé ?**
L'équipe MX-CONNECT l'active après la signature du contrat de partenariat.

**4. Combien de temps une visite reste-t-elle attribuée à mon code ?**
90 jours : une demande de démonstration envoyée dans ce délai vous est attribuée.

**5. Deux partenaires ont partagé leur lien à la même personne.**
C'est le premier lien visité qui compte.

**6. Pourquoi ne vois-je pas le nom des personnes qui demandent une démonstration ?**
Pour les protéger : seuls la date, la taille annoncée et l'état de traitement sont affichés.

**7. Puis-je rattacher moi-même une mutuelle cliente ?**
Non. Le rattachement est décidé par l'équipe MX-CONNECT ; une mutuelle n'a qu'un seul partenaire.

**8. Pourquoi les coordonnées de mon prospect n'ont-elles pas été enregistrées ?**
La case de consentement n'était pas cochée.

**9. Quand une commission apparaît-elle ?**
Quand une mutuelle rattachée à votre partenariat paie une facture d'abonnement.

**10. Que signifie « À régulariser » ?**
La facture a été annulée après paiement de la commission : le montant est à régulariser selon votre contrat.

**11. Un agent commercial peut-il voir les commissions ?**
Non. Les commissions, le relevé et le numéro de versement sont réservés au responsable du partenariat.

**12. Comment suis-je payé ?**
Hors plateforme (virement, Mobile Money, versement CamPay sur votre numéro) ; chaque paiement est enregistré avec sa référence.

**13. Mes commissions sont-elles converties dans une autre devise ?**
Non. Elles restent dans la devise de la facture.

**14. Mon code est « suspendu ».**
Le lien reste accessible mais ne compte plus de visites ni de demandes. Contactez l'équipe MX-CONNECT.

**15. Puis-je avoir plusieurs agents ?**
Oui, chacun avec son propre compte (**Équipe et accès**).

**16. Les visites sont-elles comptées plusieurs fois ?**
Non : une visite par navigateur et par jour.

**17. Puis-je annoncer un prix à une mutuelle ?**
Seulement les offres et prix communiqués par ARAILD ; ne promettez aucune remise sans accord écrit.

# Partie 10 — Check-lists

## 10.1 Mise en route

- [ ] Candidature acceptée ; contrat signé avec ARAILD
- [ ] Premier accès : mot de passe changé, double authentification activée
- [ ] Contrat en vigueur accepté dans l'espace
- [ ] Code activé ; lien copié ; QR code enregistré
- [ ] Numéro de versement Mobile Money vérifié et enregistré
- [ ] Agents commerciaux ajoutés

## 10.2 Chaque semaine

- [ ] Prospects mis à jour (étape, prochaine action)
- [ ] Nouvelles demandes de démonstration consultées

## 10.3 Chaque mois

- [ ] Relevé mensuel consulté et exporté
- [ ] Paiements reçus rapprochés de leurs références
- [ ] Campagnes en cours vérifiées

## 10.4 Chaque année

- [ ] Équipe revue ; comptes des agents partis désactivés
- [ ] Jetons d'API revus
- [ ] Prospects perdus ou inactifs nettoyés (coordonnées conservées seulement si nécessaire)

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
