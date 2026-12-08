<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du livret 2 de MX-CONNECT COMMUNITY |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** les captures de ce livret ont été réalisées sur une copie de l'application, avec des **comptes et des contenus fictifs** (publications, groupe, demandes, dossiers d'adhésion d'exemple). Aucune donnée réelle n'y figure.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

# À propos de ce livret

Le livret 2 de MX-CONNECT COMMUNITY s'adresse aux personnes qui **animent une page** sur le réseau :

- le **personnel d'une mutuelle** chargé du réseau social, depuis le back-office de la mutuelle (menu **Réseau social**) : administrateur, chargé de communication, agent d'adhésion, contrôleur ;
- les **membres qui gèrent une page** (association, établissement de santé, organisation), depuis leur compte MX-CONNECT.

Les fonctions des membres (fil, publications personnelles, Mon adhésion…) sont décrites dans le **livret 1**. Il décrit la version **2027.01.11** de l'application.

**Comment lire les procédures** : les noms de menus, de boutons et de champs sont écrits **en gras**, tels qu'ils apparaissent à l'écran. Un chemin s'écrit **Menu → Écran**.

| Encadré | Signification |
|---|---|
| **Astuce** | Un conseil pour gagner du temps |
| **Attention** | Une erreur à éviter, une action définitive |
| **Bon à savoir** | Une règle de fonctionnement de l'application |
| **Données de santé** | Une information couverte par le secret médical |

# Partie 1 — Présentation

## 1.1 Deux sortes de pages

| | Page d'une mutuelle | Page créée par un membre |
|---|---|---|
| **Qui la gère** | Le personnel de la mutuelle, depuis le back-office | Le membre qui l'a créée et les gestionnaires qu'il désigne |
| **Où** | `https://<mutuelle>.m.araild.com` → **Réseau social** | `https://m.araild.com/pages` |
| **Badge vérifié** | Possible (agrément vérifié par le réseau) | Jamais |
| **Adhésions en ligne** | Oui | Non |
| **Groupes, questions fréquentes, signalements** | Oui | Non |
| **Publications, projets, opportunités, demandes, planning** | Oui | Oui |

## 1.2 Les principes à connaître

1. **Aucune donnée médicale ni personnelle d'adhérent** dans une publication, un document, une photo, une réponse ou un projet ; une case de confirmation le rappelle à chaque publication.
2. **Photos** : jamais de patient, de soin, d'ordonnance ni de visage sans accord ; les métadonnées (dont la position GPS) sont supprimées automatiquement.
3. **Aucun fonds** ne transite par MX-CONNECT : un soutien financier se convient directement avec le partenaire ; une publication sponsorisée se paie hors plateforme ou par Mobile Money (CamPay) pour le compte d'ARAILD.
4. **Résultats « Déclaré »** : les chiffres d'un projet sont déclarés par la page ; seule l'administration du réseau peut les marquer « Vérifié ».
5. **Données des demandeurs** (adhésions, engagements, candidatures) : à utiliser uniquement pour répondre à la demande.
6. **Assistants (IA)** : ils peuvent proposer des publications, jamais publier sans la validation d'une personne si la relecture est demandée.

## 1.3 Ce qui n'existe pas dans cette version

Il n'y a pas de diffusion en direct, ni de publication sur d'autres réseaux sociaux depuis MX-CONNECT, ni de statistiques d'audience détaillées par personne. Une page de membre ne reçoit pas de demandes d'adhésion.

# Partie 2 — Accès

- **Personnel d'une mutuelle** : connexion au back-office de la mutuelle (adresse de la mutuelle, mot de passe, double authentification), puis menu **Réseau social**. Voir le guide MX-CONNECT MUTUELLE, livret 1.
- **Gestionnaire d'une page de membre** : connexion au réseau (`/compte/connexion`), puis **menu du compte → Mes pages** (`/pages`).
- **Publier au nom de la mutuelle depuis le fil** : un administrateur peut autoriser des comptes MX-CONNECT (fiche A2).

# Partie 3 — Rôles et permissions

## 3.1 Dans le back-office d'une mutuelle

| Fonction (menu Réseau social) | Administrateur | Chargé de communication | Agent d'adhésion | Contrôleur |
|------------------------------------------|:-----:|:-----:|:-----:|:-----:|
| Page publique, publications, événements, questions fréquentes | ✓ | ✓ | — | — |
| Groupes et modération des groupes | ✓ | ✓ | — | — |
| Signalements, planning éditorial, jetons d'assistant | ✓ | ✓ | — | — |
| Projets, emplois et opportunités ; demandes Je m'engage et Soutien | ✓ | ✓ | — | — |
| Candidatures aux offres (CV) | ✓ | — | — | — |
| Messagerie avec les membres | ✓ | ✓ | ✓ | — |
| Adhésions en ligne | ✓ | — | ✓ | ✓ |

## 3.2 Sur une page de membre

| Fonction | Créateur / administrateur de la page | Éditeur |
|---|:---:|:---:|
| Publier au nom de la page depuis le fil | ✓ | ✓ |
| Projets, opportunités, planning | ✓ | ✓ |
| Demandes reçues (Je m'engage, soutien, candidatures) | ✓ | — |
| Jetons d'assistant, modifier la page, gestionnaires, supprimer la page | ✓ | — |

# Partie 4 — Guide pratique

# Chapitre A — La page d'une mutuelle

## A1 — Le tableau de bord Réseau social

**Profils** : Administrateur, Chargé de communication. **Chemin** : **Réseau social**.

![Tableau de bord Réseau social (données fictives)](../captures/r-reseau-social.png){width=16cm}

En tête : **Voir la page publique**, **Modifier la page**, **Groupes**, **Planning éditorial** (avec le nombre à valider), **Questions fréquentes**, **Signalements** (nombre à traiter), **Messages** (formulaire de contact des visiteurs) et **+ Nouvelle publication**.

Les chiffres (abonnés, publications en ligne et publiées sur 30 jours, réactions, commentaires, partages) sont calculés sur vos publications réelles. La liste des publications se filtre par statut (**En ligne**, **Brouillon**, **Archivée**, **Masquées**) ; pour chacune : **Voir**, **Modifier**, **Archiver**, **Supprimer**, et l'accès aux commentaires ou aux inscrits.

## A2 — Compléter la page publique et ses gestionnaires

**Chemin** : **Réseau social → Modifier la page**.

![Page publique de la mutuelle](../captures/r-page.png){width=16cm}

1. **Catégorie**, **Accroche**, **Présentation**, **Mission**, **Domaines d'intervention**, **Services**, **Zone couverte**.
2. Coordonnées publiques : **Téléphone public**, **E-mail public**, **Site web**, **Adresse**.
3. **E-mail d'alerte** (privé, jamais affiché) : reçoit une alerte sans données personnelles à chaque nouvelle demande d'adhésion, nouveau message ou demande d'entrée dans un groupe privé.
4. **Logo** (carré, 6 Mo au plus) et **Image de couverture** (format paysage).
5. **Enregistrer la page**.

**Publier depuis le réseau social** : ajoutez les comptes MX-CONNECT (téléphone ou e-mail) autorisés à publier au nom de la mutuelle depuis le fil, avec le rôle **Administrateur** ou **Éditeur (publie au nom de la page)**, puis **Ajouter**. Sans compte autorisé, les publications se font seulement depuis le back-office.

::: {custom-style="Attention"}
**Attention —** « N'y mettez aucune donnée personnelle d'adhérent. » La page est visible par tous.
:::

## A3 — Publier

**Chemin** : **Réseau social → + Nouvelle publication**.

![Nouvelle publication](../captures/r-publier.png){width=16cm}

1. **Type** : Annonce, Campagne de santé, Activité, Événement, Offre de santé, Document public, Publication ou Lien ; **Thème** facultatif.
2. **Texte**.
3. Pour un **Événement** : date et heure, lieu, et le cadre **Inscriptions** (fiche A4).
4. **Lien** (obligatoire pour le type Lien).
5. **Images** : 6 au plus, 6 Mo chacune, converties en WebP. **Documents PDF publics** : 3 au plus, 10 Mo chacun (rapport, affiche, compte rendu).
6. **Visibilité** : **Public — tout le monde** ou **Abonnés uniquement**. **Statut** : **Publier maintenant** ou **Brouillon**.
7. Cochez la confirmation « aucune donnée médicale ou personnelle d'adhérent », puis **Publier**.

::: {custom-style="Sante"}
**Données de santé —** pas de nom de malade, de diagnostic, de dossier ni de numéro d'adhérent ; une photo de personne seulement avec son accord.
:::

## A4 — Événements et inscriptions

Dans une publication de type **Événement**, le cadre **Inscriptions** permet de :

- choisir le **Format** (Sur place, En ligne, Sur place et en ligne) et le **Lien de connexion** pour un événement en ligne ;
- fixer la **Fin de l'événement**, le **Nombre de places** (vide = sans limite) et la **Clôture des inscriptions** (vide = au début) ;
- cocher **Ouvrir les inscriptions**.

Les membres s'inscrivent depuis la publication et reçoivent une confirmation, puis un rappel la veille. Le lien de connexion n'est montré qu'aux inscrits.

**Suivre les inscrits** : depuis la liste des publications, ouvrez les inscrits de l'événement.

![Inscrits à un événement (données fictives)](../captures/r-inscrits.png){width=15cm}

Seuls le nom et la date d'inscription sont visibles ; **Exporter (CSV)** produit la liste d'émargement.

## A5 — Commentaires et signalements

**Commentaires** : depuis une publication, ouvrez ses commentaires ; **Masquer** retire un commentaire inapproprié.

![Commentaires d'une publication (données fictives)](../captures/r-commentaires.png){width=15cm}

**Signalements** : **Réseau social → Signalements** liste les signalements des membres sur vos publications, celles de vos groupes et leurs commentaires (onglets **À traiter**, **Traités**, **Classés**).

![Signalements (données fictives)](../captures/r-signalements.png){width=15cm}

Vous pouvez **masquer** le contenu signalé ; ce que vous ne traitez pas reste examiné par l'équipe de modération du réseau. Le nom de la personne qui signale n'est jamais montré.

## A6 — Questions fréquentes

**Chemin** : **Réseau social → Questions fréquentes**.

![Questions fréquentes de la mutuelle](../captures/r-questions.png){width=16cm}

1. Dans **Ajouter une question** : **Thème** (Droits et garanties, Cotisations, Adhésion et démarches, Soins et remboursements, Autres questions), **Question**, **Réponse**.
2. Cochez **Publier sur la page publique** et la confirmation « La réponse est générale… ».
3. **Ajouter la question**. Les flèches **↑ ↓** changent l'ordre ; **Modifier**, **Supprimer**.

Les réponses apparaissent dans l'onglet **Questions fréquentes** de la page et dans le centre d'aide du réseau. 60 questions au plus.

## A7 — Les groupes

**Chemin** : **Réseau social → Groupes**.

![Groupes animés par la mutuelle (données fictives)](../captures/r-groupes.png){width=15cm}

**Créer un groupe** : **+ Nouveau groupe** → **Nom du groupe**, **Thème**, **Description**, **Règles du groupe**, **Type** (**Public** : tout le monde lit, adhésion libre ; **Privé** : seuls les membres lisent, vous approuvez chaque demande), image de couverture → **Créer le groupe**.

![Nouveau groupe](../captures/r-groupe-creer.png){width=15cm}

**Membres** : pour un groupe privé, **Accepter** ou **Refuser** chaque demande ; **Retirer** un membre.

![Membres d'un groupe privé (données fictives)](../captures/r-groupe-membres.png){width=15cm}

**Publications** du groupe : les modérer (masquer). **Archiver** un groupe qui n'est plus animé.

## A8 — Les adhésions en ligne

**Profils** : Administrateur, Agent d'adhésion, Contrôleur. **Chemin** : **Réseau social → Adhésions en ligne**.

![Demandes d'adhésion reçues en ligne (données fictives)](../captures/r-adhesions.png){width=16cm}

![Dossier d'adhésion en ligne (données fictives)](../captures/r-adhesion.png){width=16cm}

1. Ouvrez le dossier : identité, contact, foyer, formule souhaitée, pièces jointes (privées), historique.
2. Dans **Décision**, choisissez le **Nouveau statut** : **Passer en étude**, **Demander un complément**, **Accepter** ou **Refuser**.
3. Pour un complément ou un refus, le **Message au demandeur** est obligatoire. **Enregistrer**.
4. Après acceptation : **Ouvrir la fiche préremplie** pour créer l'adhérent (vérifiez puis enregistrez), puis **Relier** le compte du demandeur à sa fiche (code adhérent) pour lui ouvrir **Mon adhésion**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** accepter un dossier en ligne ne crée pas seul l'adhérent : la fiche, la souscription et la première cotisation se font au back-office (guide MX-CONNECT MUTUELLE, livret 2). Les données du dossier servent uniquement à l'instruction.
:::

## A9 — La messagerie

**Profils** : Administrateur, Chargé de communication, Agent d'adhésion. **Chemin** : **Réseau social → Messagerie**.

![Messagerie (données fictives)](../captures/r-messagerie.png){width=15cm}

Les conversations ouvertes par les membres depuis la page (onglets **Ouvertes**, **Non lues**, **Closes**). Ouvrez une conversation, écrivez la réponse puis **Envoyer** ; **Clore** une conversation terminée.

![Une conversation (données fictives)](../captures/r-conversation.png){width=15cm}

Les messages des visiteurs non inscrits (formulaire de contact) se trouvent dans **Réseau social → Messages**.

::: {custom-style="Sante"}
**Données de santé —** « Ne demandez pas d'information médicale par ce canal. »
:::

## A10 — Projets, emplois et opportunités

**Chemin** : **Réseau social → Projets et opportunités**.

![Projets, emplois et opportunités (données fictives)](../captures/r-engagement.png){width=16cm}

**Projet** (**Nouveau projet**) : titre, résumé, description, objectifs, domaines, **Avancement déclaré (%)**, **Bénéficiaires** (chiffres globaux, jamais de noms), état (En préparation, En cours, Terminé), zone, dates, besoins en bénévoles (bouton **Je m'engage**) et en partenaires (bouton **Soutenir ou devenir partenaire**), partenaires actuels, photo, statut ; puis la confirmation et **Enregistrer**. Ensuite, ajoutez des **Résultats chiffrés** avec leur source.

![Fiche d'un projet](../captures/r-projet.png){width=16cm}

**Offre** (**Nouvelle offre**) : emploi, stage, consultance, bénévolat, appel d'offres, appel à partenaires, formation ou bourse ; contrat, lieu, région, date limite, mode de candidature.

**Demandes reçues** : Je m'engage, Soutien / partenariat et Candidatures, filtrées par statut.

![Une demande Je m'engage (données fictives)](../captures/r-demande.png){width=15cm}

1. Ouvrez la demande : sujet, type, disponibilités, coordonnées, message, historique.
2. Choisissez **Passer en étude**, **Accepter** ou **Ne pas retenir**, ajoutez si besoin un **Message au demandeur**, puis **Enregistrer**. Le demandeur est notifié.

Les **candidatures** aux offres (avec CV) ne sont visibles que par l'**administrateur** de la mutuelle.

![Une candidature (données fictives)](../captures/r-candidature.png){width=15cm}

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Accepter ne déclenche aucun paiement : la suite se convient directement avec lui. »
:::

## A11 — Le planning éditorial et les assistants

**Chemin** : **Réseau social → Planning éditorial**.

![Planning éditorial (données fictives)](../captures/r-planning.png){width=16cm}

**Calendrier** : le mois en cours avec les publications à valider, programmées, publiées, en échec et parues hors planning ; un clic sur un jour affiche sa liste et **+ Programmer ce jour**.

**Programmer une publication** : **Texte**, **Photos** (4 au plus), **Date et heure de publication**, **Visibilité**, confirmation « aucune donnée médicale ni nom d'adhérent », puis **Programmer**. La publication part à l'heure prévue, à quelques minutes près. Pour une vidéo ou un document, passez par **Nouvelle publication**.

**Valider une proposition** : une proposition « À valider » (par exemple rédigée par un assistant, avec la mention « Rédigé avec l'aide de l'IA ») se **Valide** (après la confirmation), se **Corrige** ou se **Refuse** (motif). Une publication programmée peut être **Modifiée** ou **Annulée**.

**Assistants autorisés (jetons)** : un jeton permet à un assistant (Claude, ChatGPT…) de proposer des publications pour **cette page seulement**, sans accès à aucune autre donnée de la mutuelle.

1. **Nom du jeton**, **Validité** (30, 90 ou 365 jours).
2. Choisissez **Relecture obligatoire** (recommandé) ou **Sans relecture** (la mutuelle assume alors la responsabilité des textes publiés automatiquement).
3. **Créer le jeton** : il est affiché **une seule fois**, avec les adresses à donner à l'assistant. Il est révocable à tout moment.

::: {custom-style="Attention"}
**Attention —** gardez un jeton comme un mot de passe. Préférez toujours la relecture obligatoire. Le mode d'emploi détaillé avec Claude et ChatGPT figure sur `https://m.araild.com/developpeurs/api`.
:::

# Chapitre B — Les pages créées par les membres

## B1 — Créer une page

**Chemin** : **menu du compte → Mes pages → Créer une page** (`/pages/creer`).

![Créer une page](../captures/r-page-creer.png){width=15cm}

1. **Nom de la page**, **Catégorie**, **Pays**, ville, région, slogan, présentation, coordonnées, **Domaines d'intervention**, logo et photo de couverture.
2. Cochez « Je confirme être autorisé(e) à représenter cette organisation… ».
3. **Créer la page**.

Un membre peut créer jusqu'à 5 pages.

::: {custom-style="BonASavoir"}
**Bon à savoir —** « Une page n'est pas une mutuelle gérée sur MX-CONNECT : elle ne reçoit pas de demandes d'adhésion. » Le badge vérifié est réservé aux organisations validées par l'administration du réseau.
:::

## B2 — Gérer sa page

**Chemin** : **Mes pages**.

![Mes pages](../captures/r-mes-pages.png){width=15cm}

Pour chaque page : **Voir**, **Modifier** (informations, logo, **Gestionnaires de la page** : administrateur ou éditeur, et **Supprimer la page** en recopiant son nom), **Projets**, **Opportunités**, **Planning**, **Demandes**. Pour publier au nom de la page, choisissez « Publier en tant que » dans le cadre de publication du fil.

![Modifier une page](../captures/r-mp-modifier.png){width=15cm}

## B3 — Projets, opportunités et demandes d'une page

Mêmes fonctions qu'en A10, depuis **Gérer la page** : **Projets** (avec résultats chiffrés « Déclaré »), **Opportunités**, **Demandes reçues** (Je m'engage, Soutien / partenariat, Candidature).

![Projets d'une page de membre (données fictives)](../captures/r-mp-projets.png){width=15cm}

![Demandes reçues par une page (données fictives)](../captures/r-mp-demandes.png){width=15cm}

![Une demande de soutien (données fictives)](../captures/r-mp-demande.png){width=15cm}

Les données personnelles des demandes sont visibles par le créateur et les administrateurs de la page, et ne servent qu'à répondre.

## B4 — Planning d'une page de membre

**Chemin** : **Gérer la page → Planning**.

![Planning d'une page de membre (données fictives)](../captures/r-mp-planning.png){width=16cm}

Même fonctionnement qu'en A11 (calendrier, programmation, validation, jetons d'assistant). Différences : au plus **20 publications programmées par jour** pour une page ; une publication programmée part au nom du gestionnaire qui l'a validée, seulement s'il gère toujours la page ; seul un administrateur de la page crée des jetons.

# Chapitre C — Sponsoriser une publication

**Chemin** : menu **⋯** d'une de vos publications (ou d'une publication de votre page) → **Sponsoriser cette publication**, ou **Compte annonceur** (`/annonceur`).

![Ouvrir un compte annonceur](../captures/r-sponsoriser.png){width=15cm}

1. **Ouvrir mon compte annonceur** (une seule fois) : nom affiché, organisation, téléphone, e-mail, ville, acceptation des règles de la publicité.
2. Pour la publication : **Début**, **Durée (jours)**, **Budget total**, ville ou centre d'intérêt ciblés (facultatif), bouton, puis **Envoyer la demande**. Le tarif pour 1 000 affichages et le budget minimum sont affichés par l'application.
3. **Paiement** : payez selon les instructions et indiquez la **Référence de votre paiement** (par exemple l'identifiant de la transaction Mobile Money), ou, si le service est ouvert, **Payer avec CamPay** (MTN ou Orange).
4. L'administration du réseau vérifie la publication et le paiement, puis active la campagne.

Dans **Compte annonceur**, suivez **Mes campagnes** : affichages, clics, budget consommé ; **Mettre en pause**, **Reprendre**, **Annuler la demande**.

::: {custom-style="Attention"}
**Attention —** règles de la publicité : aucune promesse de guérison, aucun médicament sans autorisation, aucune donnée médicale personnelle. La publication porte la mention « Sponsorisé » ; une même personne la voit au plus 3 fois par jour.
:::

# Partie 5 — Circuits de travail

## W1 — De la demande d'adhésion en ligne à Mon adhésion

| Étape | Qui | Action | Fiche |
|---|---|---|---|
| 1 | Membre | Envoie sa demande depuis l'onglet Offres | livret 1, B1 |
| 2 | Agent d'adhésion | Passe en étude, demande un complément si besoin | A8 |
| 3 | Agent d'adhésion | Accepte ; ouvre la fiche préremplie et crée l'adhérent | A8 |
| 4 | Contrôleur | Valide la souscription au back-office | MUTUELLE, livret 2 |
| 5 | Guichet | Encaisse la première cotisation | MUTUELLE, livret 2 |
| 6 | Agent d'adhésion | Relie le compte du demandeur à sa fiche | A8 |

## W2 — Organiser un événement

1. Publier l'événement avec les inscriptions ouvertes (A3, A4).
2. Suivre les inscrits ; exporter la liste la veille (A4).
3. Publier un compte rendu (Activité) avec photos autorisées.

## W3 — Planifier le mois avec un assistant

1. L'administrateur crée un jeton **avec relecture obligatoire** (A11).
2. L'assistant propose des textes ; ils arrivent « À valider ».
3. Le chargé de communication corrige, valide ou refuse chaque proposition.
4. Les publications partent à l'heure prévue ; le calendrier montre le résultat.

## W4 — Accueillir des bénévoles

1. Publier un projet en cochant « Nous cherchons des bénévoles » (A10).
2. Traiter les demandes Je m'engage : étude, acceptation, message.
3. Mettre à jour les résultats chiffrés du projet.

# Partie 6 — Tableaux de bord et suivis

| Écran | Ce qu'on y suit |
|---|---|
| **Réseau social** (tableau de bord) | Abonnés, publications, réactions, commentaires, partages ; compteurs à traiter |
| **Inscrits** | Nombre d'inscrits, places, clôture ; export CSV |
| **Adhésions en ligne** | Dossiers par statut |
| **Projets et opportunités** | Demandes par statut, projets, offres |
| **Planning éditorial** | Calendrier, propositions à valider, historique |
| **Signalements** | À traiter, traités, classés |
| **Compte annonceur** | Affichages, clics, budget consommé |

# Partie 7 — Sécurité, confidentialité et déontologie

1. **Secret médical** : rien de médical ni d'identifiant d'adhérent sur la page, dans les photos, documents, réponses, projets ou publications sponsorisées.
2. **Droit à l'image** : une photo de personne seulement avec son accord ; jamais de patient ni de soin.
3. **Données des demandeurs** : réservées à l'instruction des demandes ; les candidatures (CV) sont réservées à l'administrateur.
4. **Jetons d'assistant** : relecture obligatoire recommandée ; révoquer en cas de doute.
5. **Modération** : traiter les signalements rapidement ; masquer plutôt que débattre.
6. **Argent** : aucun fonds ne transite par la plateforme pour les projets ; la sponsorisation se paie à ARAILD selon les instructions affichées.
7. **Cadre légal** : chaque page reste responsable de ses contenus et des données qu'elle traite, conformément aux règles en vigueur au Cameroun sur la protection des données personnelles et la publicité.

# Partie 8 — Cas pratiques

Les noms et chiffres sont des **exemples fictifs**.

## Cas 1 — Annoncer l'assemblée générale

**Étapes** : Nouvelle publication de type Événement, date, lieu, inscriptions ouvertes avec 150 places (A3, A4) ; la veille, export CSV des inscrits.

## Cas 2 — Un commentaire publicitaire signalé

**Étapes** : **Signalements → À traiter** ; lire le commentaire ; **Masquer le commentaire** (A5).

## Cas 3 — Un dossier d'adhésion incomplet

**Étapes** : ouvrir le dossier, **Demander un complément** avec le message « Merci d'apporter votre pièce d'identité au guichet » (A8) ; le membre est notifié.

## Cas 4 — Une proposition de l'assistant contient un nom d'adhérent

**Étapes** : **Planning → À valider → Corriger** pour retirer le nom, ou **Refuser** avec motif (A11). Ne jamais valider un texte contenant une donnée personnelle.

## Cas 5 — Une association veut sa page

**Étapes** : le responsable crée la page (B1), ajoute un éditeur, publie son premier projet (B3) et programme ses publications du mois (B4).

# Partie 9 — Questions fréquentes

**1. Qui peut publier au nom de la mutuelle ?**
L'administrateur et le chargé de communication au back-office, et les comptes autorisés dans **Modifier la page**.

**2. Un agent d'adhésion peut-il publier ?**
Non. Il traite les adhésions en ligne et la messagerie.

**3. Pourquoi le chargé de communication ne voit-il pas les adhésions en ligne ?**
Elles contiennent des données personnelles : elles sont réservées à l'administrateur, à l'agent d'adhésion et au contrôleur.

**4. Combien de photos par publication ?**
Six au plus (quatre dans le planning).

**5. Peut-on joindre un document ?**
Oui, jusqu'à 3 PDF publics de 10 Mo, sans donnée médicale ni personnelle.

**6. Comment limiter les inscriptions à un événement ?**
Avec le **Nombre de places** et la **Clôture des inscriptions**.

**7. Accepter un dossier d'adhésion crée-t-il l'adhérent ?**
Non : ouvrez la fiche préremplie, enregistrez-la, puis reliez le compte.

**8. Un groupe privé est-il visible ?**
Son nom l'est ; seuls les membres acceptés lisent ses publications.

**9. Qui voit les CV des candidats ?**
L'administrateur de la mutuelle seulement (ou les administrateurs d'une page de membre).

**10. Peut-on recevoir de l'argent pour un projet sur MX-CONNECT ?**
Non. Un soutien financier se convient directement avec le partenaire.

**11. Un chiffre de projet peut-il être « Vérifié » ?**
Seule l'administration du réseau peut le marquer vérifié ; le modifier annule la vérification.

**12. Un assistant peut-il publier directement ?**
Seulement avec un jeton **sans relecture**, sous la responsabilité de la page. La relecture obligatoire est recommandée.

**13. Que se passe-t-il si un gestionnaire quitte une page de membre ?**
Ses publications programmées ne partent plus en son nom : elles passent en échec et doivent être revalidées par un autre gestionnaire.

**14. Une page de membre peut-elle recevoir des adhésions ?**
Non.

**15. Comment sponsoriser une publication ?**
Menu **⋯ → Sponsoriser cette publication**, après l'ouverture d'un compte annonceur ; activation après vérification du paiement.

**16. Les signalements que je ne traite pas sont-ils perdus ?**
Non : l'équipe de modération du réseau les examine.

**17. Où sont les messages des visiteurs sans compte ?**
Dans **Réseau social → Messages**.

# Partie 10 — Check-lists

## 10.1 Mise en route de la page

- [ ] Page complétée (logo, présentation, coordonnées, domaines)
- [ ] E-mail d'alerte renseigné
- [ ] Questions fréquentes publiées
- [ ] Gestionnaires autorisés ajoutés si besoin

## 10.2 Chaque semaine

- [ ] Signalements traités
- [ ] Messages et demandes reçues traités
- [ ] Adhésions en ligne instruites
- [ ] Propositions du planning validées ou refusées

## 10.3 Chaque mois

- [ ] Planning du mois préparé
- [ ] Résultats des projets mis à jour
- [ ] Groupes vérifiés (membres en attente, publications)
- [ ] Jetons d'assistant revus

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
