<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du livret 3 |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** ce livret suppose que la mutuelle est paramétrée (actes, médicaments, formules, prestataires conventionnés : **Livret 1**) et que les adhérents ont une souscription validée (**Livret 2**).
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

<!-- INCLURE ../../commun/fr/a-propos.md -->

# Partie 1 — Présentation du livret 3

## 1.1 Ce que couvre ce livret

Ce livret décrit tout ce qui se passe **quand un adhérent se soigne** : la vérification de ses droits, l'enregistrement des soins, leur contrôle, les accords préalables, la pharmacie, l'hospitalisation, puis la facture de l'établissement de soins et son paiement.

| Chapitre | Contenu |
|---|---|
| **D — Prestations et prises en charge** | Circuit d'une prise en charge, calcul de quote-part, recours et prestations, validation et rejet, remboursement de l'adhérent, accords préalables, urgences, hospitalisations, pharmacie, ruptures de stock, signaux anti-fraude, dérogations |
| **E — Factures des établissements** | Tableau de bord Facturation, registre des factures, contrôle ligne par ligne, rejet, paiement, messages et réclamations des établissements |

## 1.2 Qui utilise ce livret

- **Gestionnaire des prestations** : ouvre les recours, saisit les prestations, demande les accords préalables et les dérogations, suit les hospitalisations.
- **Contrôleur-validateur** : valide ou rejette les prestations, décide les accords préalables administratifs et les dérogations, contrôle les factures, traite les signaux.
- **Médecin-conseil** : décide les accords préalables soumis à examen médical et les dérogations.
- **Trésorier-comptable** : paie les remboursements et les factures validées (il voit les montants, pas le détail médical).
- **Administrateur** : supervision ; il peut valider, décider et contrôler, mais il **n'ouvre pas de recours** et **ne saisit pas de prestation** (droit réservé au gestionnaire des prestations).

## 1.3 Les règles à garder en tête

1. **Les droits sont vérifiés à chaque saisie** : adhérent actif, souscription validée et en vigueur, cotisations à jour (après le délai de grâce), carence, plafonds, acte couvert, établissement conventionné. Si un contrôle échoue, la prestation n'est pas enregistrée et le motif s'affiche.
2. **Celui qui saisit ne valide pas** (contrôle « 4 yeux ») : prestation, accord préalable, dérogation, facture, paiement.
3. **Une urgence n'est jamais bloquée** : les soins sont enregistrés, la prise en charge est régularisée ensuite.
4. **Un signal anti-fraude n'est jamais un refus** : il se vérifie, puis se classe « fondé » ou « non fondé ».
5. **Validée ne veut pas dire payée** : une prestation validée est payée plus tard, par la facture de l'établissement ou par un remboursement.
6. **La mutuelle paie hors de la plateforme** (virement, Mobile Money, espèces) ; MX-CONNECT enregistre le paiement et sa référence. Aucun argent ne transite par MX-CONNECT.
7. **Aucun diagnostic** n'est écrit dans un motif de rejet, un message à un établissement ou une notification à l'adhérent.

# Partie 2 — Accès

L'accès à l'espace de gestion, la double authentification et l'interface sont décrits dans le **Livret 1, Partie 2**.

Les écrans de ce livret se trouvent dans deux groupes du menu :

- **Gestion des adhérents** : Recours, Accords préalables, Hospitalisations, Pharmacie, Ruptures de stock, Signaux anti-fraude ;
- **Facturation et finances** : Facturation, Calcul de quote-part, Factures des prestataires, Messages des établissements.

Les **Dérogations** se trouvent dans le groupe **Paramètres** du menu (et sur la page **Tous les paramètres**).

::: {custom-style="BonASavoir"}
**Bon à savoir —** les établissements conventionnés travaillent dans leur propre espace (**Espace prestataire** et portail de la mutuelle) : ils vérifient les droits, déclarent les soins, demandent les accords préalables, ouvrent les séjours et envoient leurs factures. Ce côté est décrit dans le **guide MX-CONNECT PROVIDER**. Dans les écrans de la mutuelle, une prestation déclarée par l'établissement porte la mention **portail**.
:::

# Partie 3 — Rôles et permissions pour ce livret

Extrait du tableau complet des droits (Livret 1, section 3.5). Abréviations : **Adm.** Administrateur · **Agent** Agent d'adhésion · **Contr.** Contrôleur-validateur · **Prest.** Gestionnaire des prestations · **Trés.** Trésorier-comptable · **Cotis.** Gestionnaire des cotisations · **Méd.** Médecin-conseil · **Com.** Chargé de communication · **Audit.** Auditeur / contrôle interne.

<!-- INCLURE matrice-livret3.md -->

::: {custom-style="Sante"}
**Données de santé —** seuls l'administrateur, le contrôleur-validateur, le gestionnaire des prestations et le médecin-conseil voient le détail médical (actes, motifs, informations cliniques). Le trésorier voit une **vue « montants »** : « Prestation n° … » au lieu de l'acte. Chaque consultation du détail médical (recours, accord préalable, pièce d'un établissement, registre de pharmacie, tableau des signaux, séjour) est inscrite au **Journal d'audit**.
:::

# Partie 4 — Chapitre D : prestations et prises en charge

## D1 — Comprendre le circuit d'une prise en charge

**Objectif** : savoir où en est un soin et qui doit agir.

Un **recours** est le dossier d'un épisode de soins d'un bénéficiaire (adhérent ou personne à charge). Il contient une ou plusieurs **prestations** (un acte, une date, un montant, un établissement).

| Étape | Statut affiché | Qui agit |
|---|---|---|
| Soins déclarés (par l'établissement ou par la mutuelle) | **Saisie** | Gestionnaire des prestations, ou l'établissement depuis son portail |
| Contrôle « 4 yeux » | **Validée** ou **Rejetée** (avec motif) | Contrôleur-validateur ou administrateur |
| Facture de l'établissement (tiers payant) | Facture **À contrôler**, puis **Validée, à payer** | L'établissement envoie ; le contrôleur contrôle les lignes |
| Paiement | Facture **Payée** | Trésorier-comptable |

Deux façons de régler une prestation validée :

- **Tiers payant** : l'adhérent ne paie que sa part (ticket modérateur) ; la mutuelle paie sa part à l'établissement sur **facture** (chapitre E).
- **Remboursement** : l'adhérent a tout payé ; la mutuelle lui rembourse sa part (fiche D6).

![Liste des recours (données fictives)](../captures/d-recours.png){width=16cm}

**Chemin** : **Gestion des adhérents → Recours**. Les onglets **Ouvert** et **Clôturé** filtrent la liste ; **Ouvrir** affiche le recours.

## D2 — Vérifier les droits et calculer une quote-part

**Objectif** : avant ou pendant les soins, savoir si l'adhérent est couvert et combien la mutuelle prendra en charge.

**Profils autorisés** : Administrateur, Contrôleur-validateur, Gestionnaire des prestations, Trésorier-comptable.

**Chemin** : **Facturation et finances → Calcul de quote-part**.

**Procédure**

1. Saisissez le **Code adhérent** (ou choisissez une **garantie** pour une simulation sans adhérent).
2. Vérifiez la **Date des soins** et, si vous le souhaitez, la **Formation sanitaire**.
3. Dans **Actes**, choisissez l'acte et saisissez le montant facturé (laissez vide pour utiliser le tarif conventionnel de l'acte) ; **+ Ajouter un acte** si besoin.
4. Dans **Médicaments**, ajoutez les médicaments (prix vide = prix de référence du catalogue).
5. Cliquez sur **Calculer la quote-part**.

**Résultat attendu** : un **Bon de prise en charge — simulation** indique si les droits sont ouverts, la part mutuelle et le montant **À payer par l'adhérent**. Il s'imprime (icône imprimante). Rien n'est enregistré.

![Bon de prise en charge — simulation (données fictives)](../captures/d-quote-part-resultat.png){width=15cm}

::: {custom-style="Attention"}
**Attention —** le calcul de quote-part applique le **taux unique** d'une garantie du mode simple (**Garanties**, Livret 1, fiche A7). Pour une formule paramétrée dans le **Catalogue des formules** (garanties par catégorie de soins, Livret 1, fiche A6), il n'applique pas ces garanties et peut afficher « 0 % pris en charge ». Pour ces formules, utilisez le **simulateur de la formule** (Livret 1, fiche A6.6) ; le montant réel est de toute façon calculé à la saisie de la prestation. Ce point a été signalé à l'équipe MX-CONNECT.
:::

**Motifs de droits non ouverts** (affichés tels quels par l'application, ici et à la saisie)

| Motif affiché | Que faire |
|---|---|
| Adhérent non actif | Vérifier la fiche (suspension, Livret 2, fiche B4) |
| Cotisation en retard | Échéance impayée au-delà du délai de grâce : encaisser (Livret 2, fiche C2) |
| Aucune garantie active | Pas de souscription validée à la date des soins (Livret 2, fiches B5–B6) |
| Adhésion saisie ou validée mais pas encore en vigueur (droits non activés) | Attendre la date d'effet |
| Période d'observation en cours / Délai de carence en cours pour cette garantie | Attendre la fin de la carence, ou demander une dérogation (D13) |
| Acte non couvert / Aucune garantie de la formule ne couvre cette catégorie de soins pour ce bénéficiaire | L'acte reste à la charge de l'adhérent, sauf dérogation |
| Plafond épuisé pour cette garantie / Nombre maximal d'actes atteint pour cette garantie | Reste à la charge de l'adhérent, sauf dérogation « Plafond supplémentaire » |
| Prestataire non conventionné | Choisir un établissement conventionné (Livret 1, fiche A9) |
| Ayant droit retiré de l'adhésion / Ayant droit pas encore intégré à cette date | Vérifier les personnes à charge |
| Autorisation administrative préalable requise | Demander un accord préalable (D7) |

## D3 — Ouvrir un recours

**Objectif** : créer le dossier d'un épisode de soins.

**Profil autorisé** : Gestionnaire des prestations.

**Prérequis** : l'adhérent existe et est actif.

**Chemin** : **Recours → Nouveau recours**.

![Formulaire Nouveau recours](../captures/d-recours-nouveau.png){width=15cm}

**Procédure**

1. Choisissez l'adhérent dans **Adhérents**.
2. Vérifiez la date **Ouvert le**.
3. Indiquez un **Motif** court (facultatif), sans diagnostic détaillé.
4. Cliquez sur **Ouvrir le recours**.

**Résultat attendu** : « Recours ouvert. » La page du recours s'affiche, avec le cadre **Ajouter une prestation**.

::: {custom-style="BonASavoir"}
**Bon à savoir —** quand l'établissement déclare des soins depuis son portail, le recours est créé automatiquement : vous n'avez rien à ouvrir.
:::

## D4 — Saisir une prestation

**Objectif** : enregistrer un acte de soins et calculer automatiquement la part de la mutuelle.

**Profil autorisé** : Gestionnaire des prestations.

**Chemin** : **Recours → Ouvrir** → cadre **Ajouter une prestation**.

**Procédure**

1. Choisissez l'**Acte** et le **Prestataire** (seuls les établissements conventionnés actifs sont proposés).
2. Saisissez la **Date de soin** et le **Montant total** facturé.
3. Choisissez le mode prévu : **Remboursement** ou **Tiers payant**. Le règlement se fait ensuite dans le cadre **Règlement** (D6) ou par la facture de l'établissement (chapitre E).
4. Cochez **Urgence** pour une stabilisation du patient, ou **Accident**, si c'est le cas.
5. Cliquez sur **Ajouter une prestation**.

![Recours vu par le gestionnaire : la prestation saisie attend la validation d'une autre personne](../captures/d-recours-gestionnaire.png){width=16cm}

**Résultat attendu** : « Prestation saisie. » La ligne apparaît avec le statut **Saisie**, la **Part mutuelle** calculée, et la mention « Votre saisie : à valider par une autre personne ». Si des signaux ont été posés, le message l'indique (« … alerte(s) anti-fraude générée(s). ») et la ligne porte un triangle rouge.

**Si les droits ne sont pas ouverts** : rien n'est enregistré et un cadre rouge « Prestation refusée — droits non ouverts : » donne le motif (tableau de la fiche D2).

![Prestation refusée : un accord préalable est requis](../captures/d-droits-refuses.png){width=16cm}

**Contrôles** : la part mutuelle correspond à la garantie (taux, plafonds, consommation de l'année déjà déduite) ; un montant supérieur au tarif conventionnel de l'acte pose un signal à examiner.

::: {custom-style="Attention"}
**Attention —** la case **Urgence** ne sert qu'aux vraies urgences : elle lève la carence pour les garanties qui le prévoient et, pour un soin soumis à accord, enregistre les soins sans accord avec une demande de régularisation (D8) et un signal.
:::

## D5 — Valider ou rejeter une prestation

**Objectif** : contrôler chaque prestation saisie par une autre personne.

**Profils autorisés** : Contrôleur-validateur, Administrateur — jamais la personne qui a saisi la prestation.

**Chemin** : **Recours → Ouvrir** → boutons **Valider** / **Rejeter** sur la ligne en statut **Saisie**.

![Recours vu par le contrôleur : Valider ou Rejeter](../captures/d-recours-controleur.png){width=16cm}

**Valider** : cliquez sur **Valider**. Résultat : « Prestation validée. » ; l'engagement de la mutuelle augmente dans le cadre **Règlement**.

**Rejeter**

1. Cliquez sur **Rejeter**.
2. Saisissez le **Motif du rejet (visible par le prestataire, sans diagnostic)** — 5 caractères au moins.
3. Cliquez sur **Confirmer le rejet**.

![Rejet d'une prestation avec son motif](../captures/d-rejet-formulaire.png){width=15cm}

**Résultat attendu** : la ligne passe à **Rejetée** et affiche « Motif : … ». L'établissement voit le motif dans son portail.

**Ce qui se passe ensuite** :

- l'établissement reçoit un avis (prestation validée ou rejetée) ;
- si l'adhérent a relié son compte MX-CONNECT, il reçoit une notification sans aucun détail médical ;
- un rejet libère l'accord préalable ou la dérogation éventuellement utilisés.

**Erreurs fréquentes**

| Message | Signification | Solution |
|---|---|---|
| « Vous avez saisi cette prestation : une autre personne doit la valider (contrôle « 4 yeux »). » | Vous êtes l'auteur de la saisie | Laissez la validation à une autre personne |
| « Urgence soignée sans accord préalable : la demande de régularisation doit d'abord être examinée (Accords préalables). » | La prestation attend la décision sur la régularisation | Décidez d'abord la demande (D8) |

**Clôturer un recours** : quand tout est réglé, **Clôturer le recours** (Contrôleur-validateur, Administrateur). Le recours passe dans l'onglet **Clôturé**.

## D6 — Rembourser un adhérent

**Objectif** : rembourser à l'adhérent la part de la mutuelle quand il a payé lui-même les soins.

**Profils** : demande — Administrateur, Contrôleur-validateur, Trésorier-comptable ; paiement — Trésorier-comptable, **autre que la personne qui a demandé**.

**Prérequis** : au moins une prestation **Validée** dans le recours.

**Procédure**

1. Dans le recours, cadre **Règlement**, vérifiez l'**Engagement de la mutuelle**.
2. Cliquez sur **Demander le remboursement**. Le cadre affiche « Remboursement: Demandé ».
3. Le trésorier ouvre le recours (vue « montants ») et, **après avoir effectué le paiement** hors plateforme, clique sur **Payer**.

![Recours vu par le trésorier : vue « montants » et bouton Payer](../captures/d-recours-tresorier.png){width=16cm}

**Résultat attendu** : « Remboursement payé. » Une sortie de trésorerie référencée **RMB-…** est enregistrée à la date du jour.

::: {custom-style="Attention"}
**Attention —** le bouton **Payer** ne demande ni mode ni référence : conservez la preuve du paiement (reçu signé par l'adhérent, bordereau de virement ou de transaction) et classez-la avec la référence RMB-… affichée en trésorerie.
:::

**Erreur fréquente** : « Vous ne pouvez pas payer un règlement que vous avez saisi (séparation des tâches). » — une autre personne paie.

## D7 — Accords préalables

**Objectif** : décider, avant les soins, de la prise en charge des actes que la formule soumet à accord (par exemple un scanner au-delà d'un montant, une hospitalisation programmée).

**Profils** : consulter — Administrateur, Contrôleur, Gestionnaire des prestations, Médecin-conseil ; demander — Administrateur, Gestionnaire ; décider — Administrateur, Contrôleur ou **Médecin-conseil seul** pour un examen médical.

**Prérequis** : la garantie concernée exige un accord (case « accord préalable » de la garantie, Livret 1, fiche A6.3) ; la durée de validité d'un accord se règle dans **Politique pharmaceutique** (Livret 1, fiche A5.2).

**Chemin** : **Gestion des adhérents → Accords préalables**.

![Accords préalables : demandes à examiner, accordées, urgences](../captures/d-accords.png){width=16cm}

Les onglets filtrent : **À examiner**, **Accordée**, **Utilisée**, **Rejetée**, **Urgences**.

### D7.1 Examiner et décider une demande

1. Cliquez sur **Ouvrir**.
2. Lisez la demande : bénéficiaire, montant prévu, **part mutuelle estimée**, justification médicale (visible seulement des profils habilités).
3. Lisez les **Contrôles automatiques** faits par le moteur de prise en charge à l'enregistrement : droits, garantie appliquée, part mutuelle / part patient, plafonds restants.
4. Dans **Décider** : facultativement, fixez la **Part mutuelle accordée au plus** et la date **Valable jusqu'au** ; saisissez un **Commentaire ou motif**.
5. Cliquez sur **Accorder** ou **Rejeter** (motif obligatoire pour un rejet : il est communiqué à l'établissement).

![Demande à examiner (examen médical)](../captures/d-accord-medical.png){width=16cm}

**Résultat attendu** : un accord reçoit un numéro **AUT-AAAA-NNNNN** ; il est utilisable **une seule fois** pour les soins, jusqu'à sa date de validité (champ « Valable jusqu'au » ou, à défaut, la durée réglée par la mutuelle). L'établissement reçoit un avis avec le numéro et, le cas échéant, le montant accordé ou le motif — jamais l'information clinique.

![Accord accordé : numéro, validité, décision](../captures/d-accord-accorde.png){width=16cm}

**Erreurs fréquentes**

| Message | Solution |
|---|---|
| « Cette demande relève d'un examen médical : seul un médecin-conseil peut décider. » | Confiez la demande au médecin-conseil |
| « Vous avez saisi cette demande : une autre personne doit décider (contrôle « 4 yeux »). » | Une autre personne décide |
| « Indiquez le motif du rejet : il est communiqué au prestataire. » | Saisissez le motif |
| « Cette demande a déjà été traitée. » | Rien à faire : actualisez la page |

### D7.2 Saisir une demande reçue par un autre canal

Pour une demande arrivée par courrier ou téléphone, remplissez **Saisir une demande** : **N° d'adhérent**, **Établissement conventionné**, **Acte**, **Date prévue**, **Montant (XAF)**, **Justification médicale** (facultative), puis **Enregistrer la demande**. Une autre personne l'examinera.

::: {custom-style="BonASavoir"}
**Bon à savoir —** si la prestation qui a utilisé un accord est ensuite rejetée, l'accord redevient disponible.
:::

## D8 — Urgences soignées sans accord préalable

**Objectif** : régulariser des soins urgents donnés sans attendre l'accord.

**Principe** : l'urgence n'est **jamais bloquée**. Les soins sont enregistrés ; une **demande de régularisation** (onglet **Urgences**) et un signal « Urgence soignée sans accord préalable : régularisation à examiner » sont créés.

![Demande de régularisation d'une urgence](../captures/d-accord-urgence.png){width=16cm}

**Procédure**

1. Ouvrez la demande (mention « Urgence soignée sans accord préalable. Les soins n'ont pas été bloqués. Cette demande régularise la prise en charge n° … »).
2. Décidez comme en D7.1 (médecin-conseil si l'examen est médical).
3. Si l'accord est donné, la demande passe à **Utilisée** et la prestation peut être validée (D5). En cas de rejet, rejetez ensuite la prestation avec un motif.
4. Classez le signal correspondant (D12).

## D9 — Hospitalisations

**Objectif** : suivre les séjours ouverts par les établissements (entrée, sortie, soins rattachés) et appliquer les plafonds « par séjour ».

**Profils** : consulter — Administrateur, Contrôleur, Gestionnaire, Médecin-conseil ; enregistrer la sortie ou annuler — Administrateur, Gestionnaire.

**Chemin** : **Gestion des adhérents → Hospitalisations**.

![Hospitalisations : séjours en cours](../captures/d-hospitalisations.png){width=16cm}

Chaque séjour porte une référence **SEJ-AAAA-NNNNN**, le type (**Hospitalisation complète** ou **Hospitalisation de jour**), la date d'entrée, le nombre de journées et la mention **urgence** s'il y a lieu. **Aucun diagnostic n'est enregistré.**

![Fiche d'un séjour : soins, totaux, sortie](../captures/d-sejour.png){width=16cm}

**Sur la fiche du séjour**

- **Soins du séjour** : chaque prestation et son statut ; totaux **Total**, **Part mutuelle**, **Part patient**.
- **Enregistrer la sortie** : normalement fait par l'établissement ; à utiliser pour une correction (la date de sortie ne peut pas être future ni antérieure à l'entrée ou à un soin).
- **Annuler le séjour (ouvert par erreur)** : seulement pour un séjour sans soin, avec un motif.
- L'alerte « À vérifier : séjour qui chevauche un autre séjour de la même personne » n'est montrée qu'à la mutuelle.

::: {custom-style="BonASavoir"}
**Bon à savoir —** un plafond « par séjour » se fixe dans le Catalogue des formules (Plafonds, Livret 1, fiche A6.4) : les soins rattachés au même séjour se cumulent.
:::

## D10 — Pharmacie : registre des délivrances

**Objectif** : contrôler les ordonnances délivrées par les pharmacies et établissements conventionnés.

**Profils** : Administrateur, Contrôleur, Gestionnaire, Médecin-conseil. La **Politique pharmaceutique** (réglages et liste des médicaments pris en charge) est réservée à l'administrateur (Livret 1, fiche A5.2).

**Chemin** : **Gestion des adhérents → Pharmacie**.

![Registre des délivrances en pharmacie](../captures/d-pharmacie.png){width=16cm}

**Lecture d'une délivrance** : numéro et date de l'ordonnance, prescripteur, bénéficiaire, pharmacie, montant total « dont … non pris en charge », prise en charge liée, puis chaque médicament : quantité délivrée / prescrite et mentions :

- **Hors liste des médicaments pris en charge** ou exclu : la ligne reste à la charge du patient ;
- au-delà de la **quantité maximale** par ordonnance : la part en trop reste à la charge du patient ;
- **au-dessus du prix de référence** : signal à examiner.

**Contrôles automatiques de l'application** : une même ordonnance ne peut pas être facturée deux fois ; une ordonnance périmée (selon la validité réglée) est refusée ; une redélivrance rapprochée du même médicament et une délivrance pendant une rupture déclarée créent des signaux (D12).

## D11 — Ruptures de stock

**Objectif** : savoir quels médicaments de la liste manquent dans le réseau, pour orienter les adhérents et préparer les substitutions.

**Profils** : Administrateur, Contrôleur, Gestionnaire, Médecin-conseil, Auditeur (aucune donnée de santé).

**Chemin** : **Gestion des adhérents → Ruptures de stock** (onglets **En cours**, **Terminées**).

![Ruptures de stock déclarées par les établissements](../captures/d-ruptures.png){width=16cm}

Pour chaque médicament : nombre d'établissements en rupture, établissement, date de début, retour prévu et note. Les ruptures sont **déclarées par les établissements** depuis leur portail ; cet écran est en lecture seule.

::: {custom-style="BonASavoir"}
**Bon à savoir —** le message « Aucune pharmacie conventionnée active (type « Pharmacie » du registre) dans votre réseau. » signifie qu'aucun prestataire de type Pharmacie n'est conventionné : le nombre de pharmacies du réseau ne peut pas être calculé.
:::

## D12 — Signaux anti-fraude

**Objectif** : vérifier les situations inhabituelles repérées automatiquement à la saisie, et garder la trace de la décision.

**Profils autorisés** : Administrateur, Contrôleur-validateur — jamais la personne qui a saisi la prestation concernée.

**Chemin** : **Gestion des adhérents → Signaux anti-fraude**.

![Tableau des signaux](../captures/d-signaux.png){width=16cm}

**Les signaux posés par l'application** : événement de soin en doublon ; date de soin dans le futur ; soumission tardive (> 90 jours) ; plafond atteint ; acte répété fréquemment ; montant supérieur au tarif conventionnel de l'acte ; prix d'un médicament supérieur au prix de référence ; même médicament délivré récemment au même bénéficiaire ; médicament délivré pendant une rupture déclarée ; urgence soignée sans accord préalable.

**Lire le tableau** : filtres **Du / Au** (366 jours au plus), **Statut**, **Niveau** (Critique, À surveiller, Normal), **Signal**, **Établissement** ; compteurs **À traiter**, **Fondés**, **Non fondés**, **Délai moyen de traitement** ; répartition **Par type de signal** et **Par établissement** (part des prestations signalées : un taux élevé appelle une vérification, pas une conclusion).

**Traiter un signal**

1. Cliquez sur **Ouvrir le recours** pour vérifier la prestation.
2. Revenez au signal, cliquez sur **Traiter ce signal**.
3. Choisissez **Fondé** ou **Non fondé** et saisissez le motif (vérification faite, pièce consultée, échange avec l'établissement…).
4. Cliquez sur **Enregistrer la décision**.

**Traitement groupé** : cochez plusieurs signaux de la page, choisissez **Fondé** ou **Non fondé**, saisissez un **motif commun**, puis **Traiter la sélection**. Les signaux que vous ne pouvez pas traiter (votre propre saisie) sont écartés.

**Export** : **Exporter (CSV)** selon les filtres (l'acte n'y figure que pour les profils habilités aux données de santé).

::: {custom-style="Attention"}
**Attention —** un signal **fondé** n'annule rien tout seul : rejetez la prestation (D5) ou la ligne de facture (E3) si nécessaire. Un signal n'est **jamais montré à l'établissement**.
:::

## D13 — Dérogations

**Objectif** : accorder une prise en charge exceptionnelle à un bénéficiaire, sans modifier la formule.

**Profils** : demander — Administrateur, Gestionnaire des prestations ; accorder, refuser, retirer — Administrateur, Contrôleur, Médecin-conseil, **jamais le demandeur**.

**Chemin** : **Paramètres → Dérogations**.

![Dérogations : demande à décider et formulaire](../captures/d-derogations.png){width=16cm}

**Les trois types** : **Dispense de délai de carence** ; **Plafond supplémentaire (montant)** ; **Prise en charge d'un acte exclu**.

**Demander une dérogation**

1. Saisissez le **N° d'adhérent** (et choisissez l'ayant droit s'il y a lieu).
2. Choisissez le **Type**, puis la **Catégorie de soins** ou l'**acte précis** (obligatoire sauf pour une dispense de carence).
3. Pour un plafond supplémentaire, saisissez le **Montant supplémentaire (XAF)**.
4. Indiquez la période **Du** (et **Au**).
5. Saisissez le **Motif** et la **Justification** (pièce, avis du médecin-conseil, contexte — **aucun diagnostic**).
6. Cliquez sur **Demander**.

**Résultat attendu** : « Dérogation demandée. Elle n'a aucun effet tant qu'une autre personne ne l'a pas accordée. »

**Décider** : **Accorder** (commentaire facultatif) ou **Refuser** (motif obligatoire). Une dérogation accordée peut être **retirée** avec un motif : le retrait vaut pour les soins futurs, les prestations déjà faites restent. Chaque prestation qui utilise une dérogation en garde la trace (montant « utilisé »).

# Partie 4 (suite) — Chapitre E : factures des établissements

## E1 — Le tableau de bord Facturation

**Profils** : Administrateur, Contrôleur, Gestionnaire des prestations, Trésorier-comptable.

**Chemin** : **Facturation et finances → Facturation** (choix de l'**Exercice**).

![Tableau de bord Facturation (données fictives)](../captures/d-facturation.png){width=16cm}

Il rassemble les chiffres réels de la mutuelle : **Cotisations appelées**, **Cotisations encaissées**, **Taux de recouvrement**, **Retards de cotisation** ; les **Factures des formations sanitaires** par statut (Saisies, Traitées, Prêtes à payer, Payées, Rejetées) ; les **Prestations** de l'année (montant des soins, part mutuelle, part adhérents, prise en charge moyenne) ; les **Derniers encaissements**.

## E2 — Le registre des factures des prestataires

**Objectif** : suivre toutes les factures de tiers payant, de leur réception à leur paiement.

**Profils** : Administrateur, Contrôleur, Gestionnaire, Trésorier-comptable, Auditeur.

**Chemin** : **Facturation et finances → Factures des prestataires**.

![Registre des factures des prestataires](../captures/d-factures.png){width=16cm}

**Lire le registre** : totaux **À contrôler**, **Validées, à payer**, **Payées**, **Rejetées** ; filtres **Prestataire**, **Du / Au** ; chaque facture porte sa référence **BOR-AAAA-NNNNN** (bordereau), le nombre de prestations, la référence de l'établissement et la date de réception. Exports : **Exporter (CSV)** et **Exporter les lignes (CSV)**.

**D'où viennent les factures** : l'établissement les envoie depuis son portail (bordereau de ses prises en charge validées non encore facturées). Pour une facture papier reçue au guichet, la mutuelle peut la préparer depuis le recours : cadre **Règlement → Créer une facture (tiers payant)** (Administrateur, Contrôleur, Gestionnaire) ; elle est ensuite contrôlée comme une facture en ligne.

## E3 — Contrôler une facture ligne par ligne

**Profils** : Contrôleur-validateur, Administrateur — jamais la personne qui a saisi la facture.

**Chemin** : registre → **Contrôler les lignes**.

![Détail d'une facture à contrôler](../captures/d-facture.png){width=16cm}

**Procédure**

1. Pour chaque ligne (date, prestation, bénéficiaire, acte, montant), cliquez sur **Voir le recours** si un doute existe.
2. Cliquez sur **Accepter**, ou saisissez le **Motif du rejet (visible de l'établissement)** puis **Rejeter la ligne**.
3. Si tout est conforme, **Accepter les … lignes en attente** accepte toutes les lignes en une fois (confirmation demandée).

**Résultat attendu** : quand plus aucune ligne n'est en attente, la facture passe à **Validée, à payer** au montant accepté (ou **Rejetée** si toutes les lignes sont rejetées). L'**Historique** garde chaque étape et l'établissement est prévenu.

![Facture contrôlée : Validée, à payer](../captures/d-facture-validee.png){width=16cm}

**Rejeter toute la facture** (doublon, pièce illisible…) : **Rejeter toute la facture…**, motif visible du prestataire, puis **Rejeter la facture**. Toutes les lignes sont rejetées ; l'établissement peut les renvoyer dans une nouvelle facture.

## E4 — Enregistrer le paiement d'une facture

**Profil autorisé** : Trésorier-comptable — ni la personne qui a saisi la facture, ni celle qui l'a contrôlée.

**Prérequis** : facture **Validée, à payer** ; **le paiement a été effectué** hors de la plateforme.

**Procédure**

1. Ouvrez la facture, cliquez sur **Enregistrer le paiement…**.
2. Choisissez le **Mode** : **Virement bancaire**, **Mobile Money** ou **Espèces**.
3. Saisissez la **Référence du paiement** (n° de virement, de transaction ou de reçu) — obligatoire.
4. Vérifiez la **Date du paiement** (ni future, ni dans un exercice clôturé, ni dans une journée de caisse arrêtée).
5. Cliquez sur **Confirmer le paiement** et confirmez.

![Enregistrement du paiement d'une facture validée](../captures/d-facture-paiement.png){width=15cm}

**Résultat attendu** : la facture passe à **Payée** ; une sortie de trésorerie datée du paiement est enregistrée avec la référence BOR-… ; l'établissement reçoit un avis.

**Erreur fréquente** : « Vous avez saisi ou contrôlé cette facture : une autre personne enregistre le paiement. » — le paiement est réservé au rôle **Trésorier-comptable** et doit être enregistré par une personne différente de celle qui a saisi ou contrôlé la facture. Prévoyez donc au moins deux personnes distinctes pour le contrôle et le paiement.

::: {custom-style="BonASavoir"}
**Bon à savoir —** tant que les lignes ne sont pas contrôlées, le trésorier voit « Contrôlez d'abord les lignes de cette facture : seule une facture validée se paie. »
:::

## E5 — Messages et réclamations des établissements

**Objectif** : répondre aux questions des établissements sur leurs factures et décider leurs réclamations.

**Profils** : lire — Administrateur, Contrôleur, Gestionnaire, Trésorier, Auditeur ; répondre et clore — les mêmes sauf l'Auditeur ; décider une réclamation — Administrateur, Contrôleur.

**Chemin** : **Facturation et finances → Messages des établissements** (ou le bouton **Messages des établissements (n)** du registre).

![Messages des établissements](../captures/d-messages.png){width=16cm}

Chaque fil porte une référence **FIL-AAAA-NNNNN**, se rattache à une facture et a un état : **En attente de réponse**, **Réponse de la mutuelle**, **Clos**, **Réclamation acceptée**, **Réclamation refusée**, **Réclamation retirée**. Les onglets filtrent : **En cours**, **Non lus**, **Réclamations**, **Tous**.

![Fil de messages sur une facture](../captures/d-message.png){width=16cm}

**Répondre** : saisissez le texte dans **Répondre à l'établissement**, puis **Envoyer**. Quand la question est traitée : **Clore le fil**.

**Décider une réclamation** (motifs possibles : Montant contesté, Ligne ou facture rejetée, Retard de paiement, Autre motif) : saisissez le **Motif ou commentaire** (obligatoire pour un refus), puis **Accepter** ou **Refuser**.

::: {custom-style="Attention"}
**Attention —** une décision sur une réclamation **ne modifie pas la facture** : si une ligne doit être revue ou payée, faites-le depuis la facture (E3, E4). N'écrivez aucun diagnostic dans un message.
:::

# Partie 5 — Circuits de travail du livret 3

## W9 — Tiers payant, de l'accueil au paiement

1. **Établissement** : vérifie les droits de l'adhérent et déclare les soins depuis son portail (statut **Saisie**, mention **portail**).
2. **Contrôleur** : valide ou rejette chaque prestation (D5).
3. **Établissement** : envoie un bordereau de ses prestations validées.
4. **Contrôleur** : contrôle les lignes ; la facture passe à **Validée, à payer** (E3).
5. **Trésorier** : paie hors plateforme, puis enregistre le paiement avec sa référence (E4).
6. **Établissement** : reçoit l'avis « payée ».

## W10 — Remboursement d'un adhérent

1. **Gestionnaire** : ouvre le recours et saisit la prestation sur présentation de la facture acquittée (D3, D4).
2. **Contrôleur** : valide (D5).
3. **Contrôleur ou trésorier** : **Demander le remboursement** (D6).
4. **Un autre trésorier que le demandeur** : paie l'adhérent, puis clique sur **Payer**.

## W11 — Acte soumis à accord préalable

1. **Établissement** (ou gestionnaire, D7.2) : demande l'accord avant les soins.
2. **Contrôleur** (examen administratif) ou **médecin-conseil** (examen médical) : accorde (numéro AUT-…) ou rejette avec motif.
3. **Établissement** : réalise les soins dans le délai de validité et les déclare ; l'accord est utilisé.
4. **Contrôleur** : valide la prestation.

## W12 — Urgence hospitalière

1. **Établissement** : ouvre le séjour (urgence) et déclare les soins, sans attendre d'accord.
2. **Application** : enregistre les soins, crée la demande de régularisation et le signal.
3. **Médecin-conseil** : décide la régularisation (D8).
4. **Contrôleur** : valide la prestation, puis classe le signal (D12).
5. **Établissement** : enregistre la sortie ; facture comme en W9.

## W13 — Facture contestée par un établissement

1. **Contrôleur** : rejette une ligne avec motif (E3).
2. **Établissement** : ouvre une réclamation sur la facture (motif, somme contestée).
3. **Contrôleur** : répond, vérifie, puis **Accepte** ou **Refuse** (motif) (E5).
4. Si la réclamation est acceptée : l'établissement renvoie la prestation dans une nouvelle facture, qui suit le circuit W9.

# Partie 6 — Tableaux de bord et suivis du livret 3

| Écran | Indicateurs | Usage |
|---|---|---|
| **Facturation** | Cotisations appelées et encaissées, recouvrement, factures par statut, prestations de l'année | Vue d'ensemble financière |
| **Factures des prestataires** | À contrôler, Validées à payer, Payées, Rejetées (montants et nombre) | Organiser le contrôle et les paiements |
| **Accords préalables** | À examiner, Accordée, Utilisée, Rejetée, Urgences | File de travail du contrôleur et du médecin-conseil |
| **Signaux anti-fraude** | À traiter, Fondés, Non fondés, délai moyen, par type, par établissement | Contrôle interne, dialogue avec les établissements |
| **Hospitalisations** | Séjours en cours, sorties, annulés ; totaux par séjour | Suivi des séjours longs |
| **Ruptures de stock** | Médicaments en rupture, nombre d'établissements | Orientation des adhérents |
| **Messages des établissements** | En cours, Non lus, Réclamations | Délai de réponse aux établissements |

**Exports** : registre des factures (CSV), lignes de factures (CSV), signaux (CSV).

**Limites** : les montants sont ceux enregistrés dans l'application ; un paiement effectué mais non enregistré n'apparaît pas. Les rapports d'activité, le tableau de bord de pilotage (sinistralité, consommation des plafonds) et la comptabilité sont décrits dans le **Livret 4**.

# Partie 7 — Sécurité et confidentialité pour ce livret

Les règles générales sont dans le **Livret 1, Partie 7**. Points propres aux prestations :

1. **Secret médical** : seuls les profils habilités voient les actes et les informations cliniques ; chaque consultation est tracée au Journal d'audit. Ne communiquez jamais ces informations par téléphone ou par WhatsApp.
2. **Motifs sans diagnostic** : un motif de rejet, une note de séjour, un message ou une justification de dérogation décrit une **raison administrative** (« pièce manquante », « acte déjà déclaré »), jamais une maladie.
3. **Notifications aux adhérents** : elles ne contiennent jamais de détail médical.
4. **Établissements** : ils ne voient que leurs propres prises en charge et factures ; ils ne voient jamais les signaux anti-fraude ni les soins faits ailleurs.
5. **Exports** : les CSV de factures ne contiennent pas l'acte ; l'export des signaux ne le contient que pour les profils habilités. Supprimez les fichiers après usage.
6. **Séparation des tâches** : saisie, contrôle et paiement par trois personnes différentes ; le médecin-conseil et le trésorier sont des rôles incompatibles.
7. **Paiements** : la plateforme ne détient jamais de fonds ; n'enregistrez un paiement qu'après l'avoir effectivement réalisé, avec sa référence.

# Partie 8 — Cas pratiques

Les noms, montants et taux sont des **exemples fictifs**.

## Cas 1 — Consultation de Junior en tiers payant

**Situation** : Junior Mballa (ayant droit de Paul) consulte au Centre de santé de Mvog-Ada. Consultation : 5 000 FCFA ; garantie consultations : 80 %.

**Étapes**

1. L'accueil du centre vérifie les droits et déclare la consultation depuis son portail : part mutuelle 4 000 FCFA, ticket modérateur 1 000 FCFA payé par la famille.
2. Le contrôleur valide la prestation (D5).
3. En fin de mois, le centre envoie son bordereau ; le contrôleur accepte la ligne (E3).
4. La trésorière paie par virement et enregistre la référence (E4).

**Résultat attendu** : facture **Payée** de 4 000 FCFA pour cette ligne ; avis reçu par le centre.

**Erreurs à éviter** : enregistrer le paiement avant le virement ; valider sa propre saisie.

## Cas 2 — Scanner au-delà du seuil d'accord

**Situation** : la formule exige un accord pour un scanner de plus de 50 000 FCFA. Le gestionnaire tente de saisir un scanner de 90 000 FCFA pour M. Tchoua.

**Étapes**

1. L'application refuse : « Autorisation administrative préalable requise » (D4).
2. Le gestionnaire saisit une demande d'accord (D7.2).
3. Le contrôleur examine les contrôles automatiques et accorde : numéro AUT-…, valable 30 jours (exemple).
4. Les soins sont réalisés et déclarés ; l'accord est utilisé ; le contrôleur valide.

**Résultat attendu** : prestation validée avec l'accord ; l'accord passe à **Utilisée**.

**Erreurs à éviter** : cocher « Urgence » pour contourner l'accord ; décider soi-même la demande qu'on a saisie.

## Cas 3 — Hospitalisation en urgence de Mme Ngono

**Situation** : Mme Ngono est admise en urgence. L'hospitalisation est soumise à accord médical.

**Étapes**

1. Le centre ouvre le séjour SEJ-… (urgence) et déclare 120 000 FCFA de soins.
2. L'application crée la régularisation (onglet **Urgences**) et le signal.
3. Le médecin-conseil accorde la régularisation (D8).
4. Le contrôleur valide la prestation et classe le signal « Non fondé » avec le motif « urgence confirmée par le médecin-conseil ».
5. Le centre enregistre la sortie, puis facture.

**Résultat attendu** : séjour **Sortie enregistrée**, prestation validée, signal traité.

**Erreurs à éviter** : refuser les soins faute d'accord ; écrire le diagnostic dans un motif.

## Cas 4 — Ordonnance avec un médicament hors liste

**Situation** : la pharmacie délivre du paracétamol, de l'amoxicilline (12 boîtes pour un maximum de 10 par ordonnance) et de la vitamine C (hors liste).

**Étapes**

1. Le registre de pharmacie affiche « 5 100 FCFA · dont 1 100 FCFA non pris en charge » (vitamine C et les 2 boîtes au-delà du maximum).
2. Le prix de l'amoxicilline dépasse le prix de référence : un signal est posé.
3. Le contrôleur vérifie le prix avec la pharmacie, classe le signal, puis valide la prestation.

**Résultat attendu** : seule la part éligible est prise en charge.

**Erreurs à éviter** : modifier les quantités prescrites (l'application ne le fait jamais) ; ignorer le signal.

## Cas 5 — Ligne de facture contestée

**Situation** : le contrôleur rejette une ligne « montant différent du tarif conventionnel ». Le centre ouvre une réclamation « Montant contesté ».

**Étapes**

1. Le contrôleur répond dans le fil et demande la pièce.
2. Après vérification, il **accepte** la réclamation avec un commentaire.
3. Le centre renvoie la prestation dans une nouvelle facture ; elle est contrôlée et payée normalement.

**Résultat attendu** : réclamation **acceptée** ; la ligne est payée via la nouvelle facture.

**Erreurs à éviter** : croire que l'acceptation modifie la facture d'origine.

# Partie 9 — Questions fréquentes

**1. Je suis administrateur : pourquoi ne puis-je pas ouvrir un recours ?**
L'ouverture des recours et la saisie des prestations sont réservées au **Gestionnaire des prestations**. L'administrateur valide, décide et contrôle.

**2. La prestation est refusée alors que l'adhérent a payé sa cotisation ce matin.**
Lisez le motif affiché. Si c'est « Cotisation en retard », vérifiez que l'encaissement a bien été enregistré (Livret 2, fiche C2), puis recommencez la saisie.

**3. Je ne peux pas valider une prestation.**
Soit vous l'avez saisie (contrôle « 4 yeux »), soit c'est une urgence dont la régularisation n'est pas encore décidée (D8).

**4. Le motif de rejet est-il vu par l'établissement ?**
Oui. Écrivez une raison administrative, jamais un diagnostic.

**5. Que voit le trésorier d'un recours ?**
Une vue « montants » : « Prestation n° … », l'établissement, les montants et le règlement, sans acte ni motif.

**6. L'adhérent a payé lui-même : comment le rembourser ?**
Faites valider la prestation, **Demander le remboursement**, puis un autre trésorier paie et clique sur **Payer** (D6).

**7. Pourquoi « Examen médical : seul un médecin-conseil peut décider » ?**
La garantie demande un examen médical pour cet acte. Attribuez le rôle **Médecin-conseil** à un médecin de la mutuelle (Livret 1, fiche A2).

**8. Combien de temps un accord préalable est-il valable ?**
Jusqu'à la date « Valable jusqu'au » saisie, sinon selon la durée réglée par la mutuelle (Politique pharmaceutique). Il ne sert qu'une fois.

**9. Un établissement a soigné une urgence sans accord. Doit-on refuser ?**
Non. L'urgence n'est jamais bloquée : décidez la régularisation (D8).

**10. Le calcul de quote-part affiche 0 % pour une formule du catalogue.**
C'est une limite connue de cet écran : utilisez le simulateur de la formule (Livret 1, fiche A6.6). La part réelle est calculée correctement à la saisie.

**11. Un signal veut-il dire fraude ?**
Non. C'est une situation à vérifier. Classez-le « fondé » ou « non fondé » avec un motif.

**12. Je ne peux pas traiter un signal.**
Vous avez saisi la prestation concernée : une autre personne le traite.

**13. Comment accorder un peu plus de plafond à un enfant malade chronique ?**
Demandez une dérogation **Plafond supplémentaire (montant)** ; une autre personne l'accorde (D13).

**14. Le trésorier ne voit pas le bouton de paiement d'une facture.**
La facture n'est pas encore contrôlée (statut **À contrôler**), ou il a lui-même saisi ou contrôlé la facture.

**15. Peut-on payer une facture par Mobile Money ?**
Oui, hors plateforme : payez depuis le compte de la mutuelle, puis enregistrez le paiement avec le mode **Mobile Money** et la référence de la transaction.

**16. Un établissement dit ne pas avoir reçu le paiement.**
Ouvrez la facture : l'**Historique** montre la date, le mode et la référence du paiement. Répondez dans le fil de messages avec ces éléments.

**17. Un séjour a été ouvert par erreur.**
S'il ne contient aucun soin : **Annuler le séjour (ouvert par erreur)** avec un motif (D9).

**18. Les champs de date s'affichent « mm/dd/yyyy ».**
Le format des champs de date dépend de la langue de votre navigateur. Réglez le navigateur en français pour obtenir « jj/mm/aaaa ».

# Partie 10 — Check-lists du livret 3

## 10.1 Chaque jour (contrôleur)

- [ ] Prestations en statut **Saisie** validées ou rejetées (motif sans diagnostic)
- [ ] Accords préalables **À examiner** décidés ; urgences à régulariser traitées
- [ ] Signaux **À traiter** vérifiés
- [ ] Messages **Non lus** des établissements lus et répondus

## 10.2 À chaque facture d'établissement

- [ ] Chaque ligne vérifiée (recours, montant, tarif conventionnel)
- [ ] Lignes rejetées avec un motif clair
- [ ] Facture **Validée, à payer** transmise au trésorier

## 10.3 À chaque paiement (trésorier)

- [ ] Paiement effectué hors plateforme (virement, Mobile Money, espèces)
- [ ] Référence du paiement saisie, date exacte
- [ ] Preuve classée (bordereau, reçu)

## 10.4 Chaque mois

- [ ] Registre des factures : plus de facture **À contrôler** ancienne
- [ ] Hospitalisations en cours vérifiées (séjours longs, sorties non enregistrées)
- [ ] Ruptures de stock consultées, adhérents orientés
- [ ] Dérogations accordées relues (période, montant utilisé)
- [ ] Export des signaux traités pour le contrôle interne
- [ ] Recours entièrement réglés clôturés

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
