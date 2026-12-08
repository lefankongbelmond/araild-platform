<!-- COUVERTURE -->

# Historique des versions

| Version du guide | Date | Version de l'application | Changements |
|---|---|---|---|
| 1.0 | 08/12/2026 | 2027.01.11 | Première édition du livret 4 |

**Éditeur** : ARAILD — MX-CONNECT, avec l'appui technique de FENAMUSCAM.
**Contact** : mxconnect@araild.com · WhatsApp +237 650 708 330.

::: {custom-style="BonASavoir"}
**Bon à savoir —** ce livret suppose que la mutuelle encaisse déjà ses cotisations (**Livret 2**) et règle ses prestations (**Livret 3**) : la trésorerie, la comptabilité et les tableaux de bord s'alimentent de ces opérations.
:::

<!-- SAUT -->

<!-- SOMMAIRE -->

<!-- INCLURE ../../commun/fr/a-propos.md -->

# Partie 1 — Présentation du livret 4

## 1.1 Ce que couvre ce livret

Ce livret décrit la **tenue des comptes**, le **pilotage** et la **vie institutionnelle** de la mutuelle.

| Chapitre | Contenu |
|---|---|
| **F — Finances et comptabilité** | Trésorerie, mouvements, comptabilisation, arrêté de caisse, journal et plan comptable SYSCOHADA, opérations diverses, extournes, états comptables, clôture d'exercice, budget, solvabilité |
| **G — Pilotage et rapports** | Tableau de bord de pilotage, renouvellement et fidélisation, rapports d'activité, rapport mensuel par e-mail |
| **H — Gouvernance et conformité** | Organes, mandats et réunions, documents officiels, missions de la fédération, journal d'audit, qualité des données, risques et incidents, réclamations |
| **I — Présence sur le réseau social** | Page publique, publications, planning éditorial, questions fréquentes, messages, signalements (résumé ; détail dans le guide COMMUNITY) |

## 1.2 Qui utilise ce livret

- **Trésorier-comptable** : mouvements, comptabilisation, arrêté de caisse, opérations diverses, budget, clôture.
- **Contrôleur-validateur** : validation des opérations diverses, contrôle des états, risques, incidents et réclamations.
- **Auditeur / contrôle interne** : lecture des états, du journal d'audit et des registres, sans aucune saisie.
- **Administrateur** : adoption du budget, réouverture d'exercice, vie institutionnelle, documents officiels.
- **Chargé de communication** : réseau social de la mutuelle.

## 1.3 Les règles à garder en tête

1. **La plateforme ne détient jamais d'argent.** La trésorerie de MX-CONNECT **enregistre** les entrées et sorties réelles de la mutuelle (caisse, banque, Mobile Money) ; elle ne paie et n'encaisse rien elle-même.
2. **Seules les écritures validées** entrent dans les états comptables et dans l'exécution du budget.
3. **Une écriture validée ne se modifie pas** : elle se corrige par une **extourne**, validée par une autre personne.
4. **Personne ne valide sa propre saisie** (contrôle « 4 yeux »).
5. **Les montants ne sont jamais convertis** : chaque mutuelle tient ses comptes dans sa devise (par exemple XAF).
6. **Tous les chiffres sont réels**, calculés à l'instant depuis les données de la mutuelle : aucun chiffre d'exemple n'est affiché.
7. **Aucune donnée de santé** dans les documents officiels, les échanges avec la fédération, le réseau social ou les rapports envoyés par e-mail.

::: {custom-style="BonASavoir"}
**Bon à savoir —** MX-CONNECT applique le **plan comptable SYSCOHADA** et produit des états **simplifiés** (balance, grand livre, compte de résultat, bilan). Les états normalisés complets et leurs annexes restent à établir avec votre expert-comptable.
:::

# Partie 2 — Accès

L'accès à l'espace de gestion, la double authentification et l'interface sont décrits dans le **Livret 1, Partie 2**. Les écrans de ce livret se trouvent dans les groupes du menu :

- **Pilotage** : Tableau de bord, Renouvellement et fidélisation ;
- **Facturation et finances** : Rapports d'activité, Budget, Trésorerie, Journal, Opérations diverses, États comptables, Solvabilité ;
- **Vie de la mutuelle** : Organes et réunions, Documents officiels, Missions de la fédération ;
- **Conformité** : Journal d'audit, Qualité des données, Risques, Incidents, Réclamations, Signaler un incident ;
- **Réseau social** : page de la mutuelle.

Dans la comptabilité, une **barre de navigation** relie : Journal, Opérations diverses, États comptables, Plan comptable, Clôture de l'exercice.

# Partie 3 — Rôles et permissions pour ce livret

Extrait du tableau complet des droits (Livret 1, section 3.5). Abréviations : **Adm.** Administrateur · **Agent** Agent d'adhésion · **Contr.** Contrôleur-validateur · **Prest.** Gestionnaire des prestations · **Trés.** Trésorier-comptable · **Cotis.** Gestionnaire des cotisations · **Méd.** Médecin-conseil · **Com.** Chargé de communication · **Audit.** Auditeur / contrôle interne.

<!-- INCLURE matrice-livret4.md -->

::: {custom-style="BonASavoir"}
**Bon à savoir —** le trésorier-comptable et le contrôleur-validateur sont des rôles **incompatibles** : la même personne ne peut pas saisir une écriture et la valider.
:::

# Partie 4 — Chapitre F : finances et comptabilité

## F1 — La trésorerie

**Objectif** : connaître à tout moment le solde de la mutuelle, par mode (espèces, banque, Mobile Money).

**Profils** : Administrateur, Contrôleur, Trésorier-comptable, Auditeur.

**Chemin** : **Facturation et finances → Trésorerie**.

![Trésorerie : solde, entrées, sorties, solde par mode (données fictives)](../captures/f-tresorerie.png){width=16cm}

**Ce que montre l'écran** : **Solde**, **Entrées**, **Sorties**, **Caisse théorique (jour)**, graphique **Entrées / sorties (6 mois)**, **Solde par mode** (Espèces, Banque, Mobile Money) et, s'il y en a, le nombre de **mouvements non comptabilisés** avec le bouton **Comptabiliser maintenant**.

**D'où viennent les mouvements** : ils sont créés **automatiquement** par les encaissements de cotisations et de droits d'adhésion (Livret 2), les remboursements payés et les factures d'établissements payées (Livret 3), les annulations d'encaissement validées. Il n'y a rien à ressaisir.

## F2 — Mouvements et écriture manuelle

**Chemin** : **Trésorerie → Mouvements** (filtres **Tous**, **Entrées**, **Sorties**).

![Liste des mouvements et écriture manuelle](../captures/f-mouvements.png){width=16cm}

**Écriture manuelle** (Trésorier-comptable seulement) : pour une entrée ou une sortie qui ne vient d'aucun écran (par exemple des frais bancaires).

1. Choisissez **Entrées** ou **Sorties**.
2. Choisissez l'origine : **Cotisation**, **Droit d'adhésion**, **Facture prestataire**, **Remboursement** ou **Autre**.
3. Choisissez le mode : **Espèces**, **Banque** ou **Mobile Money**.
4. Saisissez le montant, la date et, si possible, la référence (n° de bordereau, de transaction).
5. Cliquez sur **Enregistrer**.

**Résultat attendu** : « Mouvement enregistré. »

::: {custom-style="Attention"}
**Attention —** n'utilisez pas l'écriture manuelle pour une cotisation ou une facture : passez par l'encaissement (Livret 2, fiche C2) ou le paiement de la facture (Livret 3, fiche E4), qui mettent aussi à jour l'échéancier ou la facture. Un mouvement ne peut pas être daté dans un exercice clôturé ni dans une journée arrêtée.
:::

## F3 — Comptabiliser la trésorerie

**Objectif** : transformer les mouvements de trésorerie en écritures comptables.

**Profil** : Trésorier-comptable.

**Procédure** : sur l'écran **Trésorerie**, cliquez sur **Comptabiliser maintenant**.

**Résultat attendu** : « … écriture(s) comptabilisée(s), … ignorée(s). » Chaque mouvement devient une écriture validée : le compte de trésorerie du mode (**571** Caisse, **521** Banque, **585** Mobile Money) contre le compte de l'origine (par exemple **7561** Cotisations des membres, **7011** Droits d'adhésion, **6011** Prestations remboursées aux membres, **6041** Factures prestataires).

**Contrôles** : le message « mouvement(s) non comptabilisé(s) » disparaît ; les écritures apparaissent dans le **Journal** avec l'origine « Trésorerie ».

::: {custom-style="BonASavoir"}
**Bon à savoir —** un mouvement daté d'une journée déjà arrêtée est « ignoré » : il reste à traiter manuellement. Comptabilisez donc **avant** d'arrêter la caisse.
:::

## F4 — Arrêter la caisse du jour

**Objectif** : comparer l'argent réellement compté dans la caisse avec la caisse théorique calculée par l'application, et figer la journée.

**Profil** : Trésorier-comptable.

**Chemin** : **Trésorerie → Arrêté de caisse**.

**Procédure**

1. Comptez les espèces de la caisse.
2. Vérifiez la **Journée** et lisez la **Caisse théorique du jour**.
3. Saisissez le **Montant compté**.
4. Cliquez sur **Arrêter la caisse**.

![Arrêté de caisse : la journée est clôturée sans écart](../captures/f-arrete-fait.png){width=16cm}

**Résultat attendu** : « Caisse arrêtée : aucun écart. » ou « Caisse arrêtée : écart de … ». La journée passe à **Clôturée** dans le tableau (Théorique, Compté, Écart).

**Après l'arrêté** : aucun mouvement ne peut plus être daté de cette journée (« Journée comptable clôturée : mouvement refusé. »). Un écart se signale à l'administrateur et se justifie (Signaler un incident, fiche H6).

## F5 — Le journal et le plan comptable

**Chemin** : **Facturation et finances → Journal** ; **Plan comptable** dans la barre de navigation.

![Journal : écritures de trésorerie et opérations diverses](../captures/f-journal.png){width=16cm}

**Le journal** liste toutes les écritures, des plus récentes aux plus anciennes : date, **pièce**, compte débité, compte crédité, libellé, montant, origine (**Trésorerie** ou **Opération diverse**, avec la mention **À valider** tant qu'elle n'est pas validée) et le bouton **Extourner**.

**Le plan comptable** présente les comptes par classe.

![Plan comptable SYSCOHADA de la mutuelle](../captures/f-plan.png){width=16cm}

- **Ajouter un compte** : **Numéro** et **Intitulé**, puis **Ajouter** (la classe est le premier chiffre, de 1 à 8).
- **Comptes usuels d'une mutuelle** : **Ajouter les comptes manquants** ajoute 38 comptes SYSCOHADA courants, sans montant, à adapter avec votre expert-comptable.
- Un compte qui a des écritures, qui figure dans un budget ou qui sert à la comptabilisation automatique **ne peut pas être supprimé**.

**Profils** : ajout et renommage — Administrateur, Trésorier-comptable.

## F6 — Opérations diverses et extournes

**Objectif** : enregistrer les écritures qui ne viennent pas de la trésorerie (achats, salaires, amortissements, affectation du résultat…), et corriger une écriture.

**Profils** : saisie et extourne — Trésorier-comptable ; validation ou rejet — Administrateur, Contrôleur-validateur, **jamais l'auteur de la saisie**.

**Chemin** : **Facturation et finances → Opérations diverses**.

![Opérations diverses : saisie, en attente, dernières décisions](../captures/f-operations.png){width=16cm}

**Saisir une opération**

1. Renseignez la **Date**, la **Pièce** (facultative : une référence OD-… est attribuée sinon) et le **Montant**.
2. Choisissez le **Compte débité** et le **Compte crédité** (ils doivent être différents).
3. Saisissez le **Libellé**.
4. Cliquez sur **Enregistrer (à valider)**.

**Résultat attendu** : l'opération apparaît dans **En attente de validation**. Elle n'entre dans aucun état tant qu'elle n'est pas validée.

**Valider ou rejeter** (contrôleur ou administrateur) : boutons **Valider** ou **Rejeter** (avec motif) sur l'opération en attente.

![Opération diverse vue par le contrôleur : Valider ou Rejeter](../captures/f-operations-controleur.png){width=16cm}

**Extourner une écriture validée** (corriger une erreur) : bouton **Extourner** dans le journal ou dans les dernières opérations décidées. L'application prépare la **contre-passation** (mêmes comptes, sens inverse), qui doit être **validée** par une autre personne. Une écriture ne s'extourne qu'une fois.

::: {custom-style="Attention"}
**Attention —** les écritures de trésorerie s'extournent depuis le **Journal**. Pour une cotisation encaissée à tort, préférez l'**annulation d'encaissement** (Livret 2, fiche C5), qui corrige aussi l'échéancier et la trésorerie.
:::

## F7 — Les états comptables

**Objectif** : produire la balance, le grand livre, le compte de résultat et le bilan simplifié.

**Profils** : Administrateur, Contrôleur, Trésorier-comptable, Auditeur.

**Chemin** : **Facturation et finances → États comptables** (onglets **Balance générale**, **Grand livre**, **Compte de résultat**, **Bilan**).

**Réglages communs** : **Exercice** (une année civile), dates **Du / Au** facultatives à l'intérieur de l'exercice, puis **Afficher**. Boutons **Imprimer** et **Exporter (CSV)**. Si des écritures de la période attendent leur validation, un avertissement l'indique : elles ne sont **pas** comptées.

![Balance générale à six colonnes](../captures/f-balance.png){width=16cm}

| État | Contenu |
|---|---|
| **Balance générale** | Pour chaque compte : soldes d'ouverture, mouvements de la période, soldes de clôture (débit et crédit). Le message « Balance équilibrée » confirme que les totaux sont égaux |
| **Grand livre** | Pour le compte choisi : chaque écriture avec sa contrepartie et le solde progressif |
| **Compte de résultat** | Charges (classe 6), produits (classe 7), résultat des activités ordinaires et résultat net (excédent ou déficit) |
| **Bilan** | Actif et passif simplifiés ; le résultat de l'exercice et le report à nouveau sont calculés. Le message « Bilan équilibré » confirme l'égalité actif = passif |

![Compte de résultat (données fictives)](../captures/f-resultat.png){width=16cm}

::: {custom-style="BonASavoir"}
**Bon à savoir —** les comptes de gestion (classes 6 à 8) repartent de zéro au 1er janvier ; les résultats des années précédentes apparaissent sur une ligne « Report à nouveau ». Le pied de chaque état indique qui l'a édité et quand.
:::

## F8 — Clôturer (ou rouvrir) un exercice

**Objectif** : arrêter définitivement les comptes d'une année.

**Profils** : clôture — Administrateur, Trésorier-comptable ; réouverture — Administrateur seul, avec un motif.

**Chemin** : **Comptabilité → Clôture de l'exercice**.

![Clôture de l'exercice : conditions à remplir](../captures/f-cloture.png){width=16cm}

**Conditions affichées par l'application** (toutes doivent être remplies) : l'année est terminée (clôture possible à partir du 1er janvier suivant) ; aucune écriture de l'année n'attend sa validation ; tous les mouvements de trésorerie de l'année sont comptabilisés.

**Ce que fait la clôture** : elle solde les comptes de charges et de produits dans le résultat (**131** bénéfice ou **139** perte) par des écritures de clôture (pièce **CLOT-AAAA** au 31/12) et **verrouille l'année** : plus aucune écriture, opération diverse ni mouvement de trésorerie ne peut y être daté.

**Réouverture** : réservée à l'administrateur, avec un motif ; elle est refusée si le résultat a déjà été affecté ou si l'exercice suivant est clôturé.

## F9 — Le budget

**Objectif** : prévoir les recettes et les dépenses de l'année et suivre leur exécution.

**Profils** : consulter — Administrateur, Contrôleur, Trésorier, Auditeur ; préparer — Trésorier-comptable ; adopter — Administrateur seul.

**Chemin** : **Facturation et finances → Budget** (choix de l'**Exercice**).

**Créer le budget**

![Création du budget d'un exercice](../captures/f-budget-nouveau.png){width=15cm}

1. Choisissez l'exercice, puis un point de départ : **Budget vide**, **Une ligne par compte** (comptes 6 et 7 à 0) ou **Reprendre le réalisé** de l'année précédente.
2. Cliquez sur **Créer le budget AAAA** : il est créé en brouillon.
3. Ajoutez, modifiez ou supprimez des lignes (un compte par ligne, ou un libellé libre), puis enregistrez les montants et les **Notes et justification**.

**Adopter** : l'administrateur saisit la date d'adoption (par exemple celle de l'assemblée générale) et adopte. Le budget n'est **plus modifiable** ; son exécution reste suivie automatiquement.

![Budget adopté et exécution réelle (données fictives)](../captures/f-budget.png){width=16cm}

**Lire l'exécution** : pour chaque ligne, **Prévu**, **Réalisé** et pourcentage d'**Exécution** ; totaux **Recettes prévues**, **Dépenses prévues**, **Solde prévu** et **Solde réalisé**. Le réalisé vient des écritures validées ou comptabilisées de l'exercice (hors écritures de clôture).

## F10 — Solvabilité

**Chemin** : **Facturation et finances → Solvabilité** (choix de l'année).

![Actuariat et solvabilité (données fictives)](../captures/f-solvabilite.png){width=16cm}

| Indicateur | Définition appliquée par l'application |
|---|---|
| **Ratio S/P (sinistres/primes)** | Sinistres (part mutuelle) ÷ cotisations encaissées. Repère affiché : **Sain** en dessous de 75 %, **À surveiller** de 75 à 100 %, **Critique** au-delà de 100 % (la mutuelle paie plus qu'elle n'encaisse) |
| **Résultat technique** | Cotisations encaissées − sinistres |
| **Ratio de solvabilité** | Réserves disponibles ÷ réserve requise |
| **Réserve requise** | 3 mois de sinistres moyens (12 derniers mois) |

::: {custom-style="BonASavoir"}
**Bon à savoir —** ces repères sont des **réglages généraux de la plateforme**, pas des normes réglementaires. Les exigences de votre autorité de tutelle s'appliquent en priorité.
:::

# Partie 4 (suite) — Chapitre G : pilotage et rapports

## G1 — Le tableau de bord de pilotage

**Objectif** : suivre en un écran les adhésions, les cotisations, les prestations et la sinistralité.

**Profils** : Administrateur, Contrôleur, Gestionnaire des prestations, Trésorier-comptable, Auditeur.

**Chemin** : **Pilotage → Tableau de bord**.

![Tableau de bord de pilotage (données fictives)](../captures/g-pilotage.png){width=16cm}

**Filtres** : **Période** (Ce mois-ci, Le mois dernier, Ce trimestre, Cette année, L'année dernière, Dates au choix), **Formule**, **Prestataire**, **Antenne (zone)**, **Type de soins**, **Statut de traitement**, **Adhérent (n°)** (réservé aux personnes habilitées aux données de santé), puis **Afficher** ou **Effacer**.

| Indicateur | Définition |
|---|---|
| **Adhérents** | Bénéficiaires couverts ou suspendus |
| **Adhésions actives / suspendues / expirées** | Suspendues : adhérents suspendus ou cotisations en retard ; expirées : sortis, radiés ou sans formule en cours |
| **Cotisations attendues** | Échéances de la période (hors droit d'adhésion), avec ce qui est déjà encaissé dessus |
| **Taux de recouvrement** | Encaissé sur ces échéances ÷ cotisations attendues |
| **Prise en charge (mutuelle)** | Part mutuelle des soins validés ; avec le montant facturé et les tickets modérateurs |
| **Taux de sinistralité** | Prise en charge ÷ cotisations encaissées |
| **Arriérés de cotisations** | Échéances échues non réglées |

Le tableau de bord présente aussi l'**évolution mois par mois**, le **traitement des prestations** (validées, en attente, rejetées), la consommation par **formule**, par **établissement**, par **garantie**, la **pharmacie** et les **plafonds consommés** (titulaires ayant atteint 80 % ou la totalité d'un plafond annuel).

**Imprimer ou PDF** imprime l'écran ; **Exporter (Excel)** produit un vrai classeur Excel. Les feuilles et le détail touchant aux données de santé ne sont disponibles que pour les personnes habilitées.

::: {custom-style="BonASavoir"}
**Bon à savoir —** la « zone » correspond aux **antennes** de la mutuelle : la région n'est pas enregistrée sur les fiches.
:::

## G2 — Renouvellement et fidélisation

**Objectif** : savoir quels cotisants de l'an dernier ont renouvelé, qui est nouveau, et qui relancer.

**Chemin** : **Pilotage → Renouvellement et fidélisation** (choix de l'**Année étudiée**).

![Renouvellement et fidélisation (données fictives)](../captures/g-fidelisation.png){width=16cm}

**Indicateurs** : **Taux de renouvellement**, **Non renouvelés**, **Nouveaux cotisants** (et retours), **Cotisants de l'année**, comparés à l'année précédente **à date égale** ; renouvellement cumulé mois par mois ; fidélité (1, 2, 3, 4 années ou plus) ; répartition par formule ; liste des **cotisants de l'année précédente sans paiement cette année**, à contacter en priorité.

**Définitions** (affichées en bas de l'écran) : tout repose sur les **paiements de cotisation enregistrés** (hors paiements annulés et hors droit d'adhésion). Une adhésion n'a pas de date de fin : seul le paiement montre qu'elle est renouvelée.

**Exporter (Excel)** et **Imprimer ou PDF** sont disponibles.

## G3 — Rapports d'activité

**Chemin** : **Facturation et finances → Rapports d'activité**.

![Rapport d'activité (données fictives)](../captures/g-rapports.png){width=16cm}

Le rapport couvre la **période** choisie : adhérents et souscriptions, cotisations (appelées, encaissées, recouvrement, arriérés), prestations (validées, montants, part mutuelle, tickets modérateurs, en attente, rejetées), trésorerie et tiers payant (entrées, sorties, factures payées et à payer), répartition par prestataire et — pour les personnes habilitées — par acte, ainsi que l'évolution mois par mois. Boutons **Imprimer** et **Exporter (CSV)**.

::: {custom-style="Astuce"}
**Astuce —** imprimez le rapport de l'année (ou enregistrez-le en PDF depuis la fenêtre d'impression) pour le joindre au rapport d'activité présenté à l'assemblée générale.
:::

## G4 — Le rapport mensuel par e-mail

**Objectif** : recevoir chaque début de mois les chiffres clés du mois écoulé.

**Chemin** : en bas du **Tableau de bord de pilotage**, cadre **Rapport mensuel par e-mail**.

**Procédure** : cliquez sur **Recevoir chaque mois**. L'abonnement est **personnel** : chacun s'abonne pour lui-même, à l'adresse de son compte.

**Contenu** : uniquement des totaux (adhérents, cotisations, prestations, sinistralité), **jamais de nom ni de donnée de santé**, dans la langue de votre compte.

::: {custom-style="Attention"}
**Attention —** si le message « L'envoi d'e-mails n'est pas encore configuré sur la plateforme » s'affiche, aucun rapport ne part ; votre choix est gardé et les envois commenceront quand l'équipe MX-CONNECT aura configuré l'envoi. Si vous perdez l'accès au tableau de bord (changement de rôle, compte désactivé), l'abonnement s'arrête de lui-même.
:::

# Partie 4 (suite) — Chapitre H : gouvernance et conformité

## H1 — Organes, mandats et réunions

**Objectif** : tenir le registre des organes de la mutuelle, de leurs membres et de leurs réunions.

**Profils** : consulter — Administrateur, Contrôleur, Trésorier, Auditeur ; gérer — Administrateur.

**Chemin** : **Vie de la mutuelle → Organes et réunions**.

![Organes et réunions : mandats à renouveler, prochaines réunions](../captures/h-vie.png){width=16cm}

**Créer un organe** : **Ajouter un organe** → **Type** (Assemblée générale, Conseil d'administration, Bureau exécutif, Comité de contrôle, Autre organe), **Nom**, **Description**, puis **Enregistrer**.

**Gérer les membres** (fiche de l'organe) : **Ajouter un membre** → **Nom et prénom**, **Fonction** (Président(e), Vice-président(e), Secrétaire, Trésorier(ère), Commissaire aux comptes, Membre, Autre fonction), **Code adhérent** (facultatif), **Début du mandat**, **Échéance**. Un mandat se termine par **Clore le mandat** (date de fin, motif facultatif) : il n'est jamais supprimé.

![Fiche d'un organe : membres en fonction et réunions](../captures/h-organe.png){width=16cm}

**Réunions** : **Prévoir une réunion** (date et heure, type de session **Ordinaire** ou **Extraordinaire**, lieu, ordre du jour). Après la réunion, ouvrez-la et enregistrez le compte rendu : **Nombre de présents**, **Quorum requis**, **Décisions prises** et **Procès-verbal signé (PDF, 10 Mo au plus)**. L'application indique si le quorum est atteint. Une réunion ne peut être déclarée tenue qu'à partir de sa date ; une réunion prévue peut être annulée avec un motif.

![Réunion tenue : compte rendu et procès-verbal](../captures/h-reunion.png){width=16cm}

**Alertes** : le cadre **Mandats à renouveler** signale les mandats qui arrivent à échéance dans les 90 jours.

## H2 — Documents officiels

**Objectif** : disposer toujours de la version en vigueur des statuts, du règlement intérieur, de l'agrément et des rapports.

**Profils** : consulter et télécharger — tout le personnel ; déposer — Administrateur.

**Chemin** : **Vie de la mutuelle → Documents officiels**.

![Documents officiels en vigueur](../captures/h-documents.png){width=16cm}

**Déposer un document** : **Catégorie** (Statuts, Règlement intérieur, Agrément et autorisations, Rapports, Procédures et politiques, Autres documents), **Titre**, **Version**, **En vigueur depuis le**, **Fichier PDF (10 Mo au plus)**, puis **Enregistrer**.

**Nouvelle version** : sur un document en vigueur, **Nouvelle version** dépose le nouveau fichier ; l'ancien passe dans **Versions archivées** et reste téléchargeable.

::: {custom-style="BonASavoir"}
**Bon à savoir —** seuls de vrais fichiers PDF sont acceptés ; ils sont rangés dans un espace privé de la mutuelle et ne sont jamais publiés sur Internet.
:::

## H3 — Missions de la fédération

**Objectif** : répondre aux missions de supervision ouvertes par la fédération à laquelle la mutuelle est affiliée (Livret 1, fiche A11).

**Profils** : consulter — Administrateur, Contrôleur, Auditeur ; répondre — Administrateur, Contrôleur.

**Chemin** : **Vie de la mutuelle → Missions de la fédération**.

![Fiche d'une mission : recommandations et échanges](../captures/h-mission.png){width=16cm}

**Sur la fiche d'une mission** : l'objet et la période, les **Recommandations** (priorité, échéance) et les **Échanges et documents**.

1. Pour une recommandation, **Répondre à la fédération** : indiquez si elle est en cours de mise en œuvre ou réalisée, avec un commentaire. La fédération la clôt ou la rouvre.
2. Pour échanger : **Votre message** et, si besoin, un **Document PDF** (10 Mo au plus), puis **Envoyer**.

::: {custom-style="Attention"}
**Attention —** « Ne transmettez aucune donnée nominative d'adhérent ni aucune donnée de santé : seulement des documents de gestion. » La fédération n'a aucun accès à vos adhérents ; elle ne voit que ce que vous lui transmettez et des totaux (au moins 10 adhérents).
:::

## H4 — Journal d'audit

**Profils** : Administrateur, Contrôleur, Auditeur.

**Chemin** : **Conformité → Journal d'audit**.

![Journal d'audit et accès aux données de santé](../captures/h-audit.png){width=16cm}

**Partie haute** : la trace des créations, modifications et suppressions (date, événement, objet, utilisateur), filtrable par type d'objet.

**Partie basse — Accès aux données de santé et opérations sensibles** : qui a ouvert un dossier au détail médical (recours, accord préalable, séjour, registre de pharmacie, tableau des signaux…) et quand, avec l'adresse IP (50 derniers). Aucune donnée médicale n'y est recopiée.

::: {custom-style="BonASavoir"}
**Bon à savoir —** la partie haute affiche des noms techniques (par exemple « updated », « User #1 ») : c'est le format brut du journal dans cette version.
:::

## H5 — Qualité des données

**Profils** : Administrateur, Agent d'adhésion, Contrôleur, Auditeur.

**Chemin** : **Conformité → Qualité des données**.

![Score qualité des données (données fictives)](../captures/h-qualite.png){width=15cm}

Un **score global** sur 100 pondère des contrôles : membres avec téléphone, avec pièce d'identité, rattachés à une antenne, avec date de naissance, membres actifs avec une adhésion, adhésions avec échéancier généré. Chaque ligne indique les conformes, le taux et le poids. Améliorez d'abord les contrôles à fort poids.

## H6 — Risques et incidents

**Signaler** (tout le personnel) : **Conformité → Signaler un incident** propose deux formulaires.

![Signaler un incident ou un risque](../captures/h-signaler.png){width=16cm}

- **Un incident s'est produit** : intitulé, ce qui s'est passé, catégorie (Opérationnel, Sécurité, Fraude, Violation de données, Service, Autre), gravité (Faible, Moyenne, Élevée, Critique), dates, puis **Signaler l'incident**.
- **Un risque pourrait se produire** : intitulé, description, catégorie, **Probabilité (1-5)**, **Impact (1-5)**, puis **Signaler le risque**.

Votre nom est joint au signalement. **Ne mettez aucune donnée médicale dans la description.**

**Traiter** (Administrateur, Contrôleur) : **Conformité → Risques** et **Incidents**.

![Registre des risques : cotation probabilité × impact](../captures/h-risques.png){width=16cm}

- **Risque** : la cotation = probabilité × impact (1 à 4 Faible, 5 à 9 Moyen, 10 à 15 Élevé, au-delà Critique — réglage de la plateforme). Sur la fiche : traitement / mesures, responsable (rôle), date de revue, statut **Ouvert**, **En traitement**, **Clôturé**.
- **Incident** : statut **Ouvert**, **En analyse**, **Résolu**, **Clôturé** ; « La résolution est requise pour passer en « résolu » ou « clôturé ». »

## H7 — Réclamations des adhérents

**Profils** : consulter — Administrateur, Agent, Contrôleur, Gestionnaire des prestations, Chargé de communication ; enregistrer et répondre — Administrateur, Agent, Contrôleur, Chargé de communication ; changer le statut — Administrateur, Contrôleur.

**Chemin** : **Conformité → Réclamations**.

![Registre des réclamations](../captures/h-reclamations.png){width=16cm}

**Enregistrer** une réclamation reçue au guichet, par téléphone ou par écrit : **Nouvelle réclamation** (adhérent, canal **En personne**, **Téléphone**, **Écrit** ou **Autre**, objet, date de réception). L'échéance est calculée **15 jours** après la réception.

**Les réclamations en ligne** envoyées par l'adhérent depuis son portail arrivent dans le même registre. Sur la fiche, **Échanges avec l'adhérent** permet de **Répondre** ; l'adhérent reçoit une notification.

**Statuts** : **Reçue**, **En cours**, **Résolue**, **Clôturée** (la résolution est requise pour résoudre ou clore).

# Partie 4 (suite) — Chapitre I : présence sur le réseau social

Ce chapitre résume les écrans du réseau social de la mutuelle. L'utilisation détaillée sera décrite dans le **guide MX-CONNECT COMMUNITY**.

**Profils** : Administrateur, Chargé de communication.

**Chemin** : **Réseau social** (menu de la mutuelle).

![Réseau social de la mutuelle : chiffres réels et publications](../captures/i-reseau.png){width=16cm}

| Écran | Usage |
|---|---|
| **Modifier la page** | Page publique : catégorie, accroche, présentation, mission, domaines, coordonnées publiques, logo, couverture, comptes autorisés à publier au nom de la mutuelle |
| **+ Nouvelle publication** | Annonce, campagne de santé, activité, événement (avec inscriptions), offre de santé, document public, lien ; images converties et débarrassées de leurs métadonnées |
| **Groupes** | Groupes publics ou privés animés par la mutuelle |
| **Planning éditorial** | Calendrier, publications programmées, propositions d'un assistant (Claude, ChatGPT) à valider |
| **Questions fréquentes** | Questions-réponses générales publiées sur la page et dans le centre d'aide |
| **Messages** | Demandes reçues depuis la page publique |
| **Signalements** | Signalements de membres sur vos publications : vous pouvez masquer le contenu |

::: {custom-style="Sante"}
**Données de santé —** aucune donnée médicale ni donnée personnelle d'adhérent sur la page publique, dans une publication, une réponse de la foire aux questions ou un message public. N'utilisez la photo d'une personne qu'avec son accord.
:::

# Partie 5 — Circuits de travail du livret 4

## W14 — Journée de caisse

1. **Trésorier** : encaissements au guichet (Livret 2), paiements enregistrés (Livret 3).
2. **Trésorier** : en fin de journée, **Comptabiliser maintenant** (F3).
3. **Trésorier** : compte la caisse et l'**arrête** (F4).
4. **Trésorier** : signale tout écart (H6) ; l'administrateur l'examine.

## W15 — Clôture mensuelle

1. Vérifier que toutes les journées du mois sont arrêtées.
2. **Contrôleur** : valider ou rejeter les opérations diverses en attente (F6).
3. Rapprocher le solde **Banque** avec le relevé bancaire et le solde **Mobile Money** avec le relevé de l'opérateur.
4. Éditer la balance du mois et vérifier qu'elle est équilibrée (F7).
5. Consulter le tableau de bord et la fidélisation ; relancer les non-renouvelés (G1, G2).
6. Revoir les signaux, risques, incidents et réclamations ouverts (Livret 3, H6, H7).

## W16 — Cycle annuel

1. **Novembre–décembre** : le trésorier prépare le budget de l'année suivante (F9).
2. **Janvier** : clôture de l'exercice écoulé (F8) ; édition des états (F7) et du rapport d'activité annuel (G3).
3. **Assemblée générale** : présentation des comptes et du budget ; l'administrateur adopte le budget avec la date de l'assemblée (F9) et enregistre la réunion et son procès-verbal (H1).
4. **Après l'assemblée** : dépôt des documents mis à jour (H2), renouvellement des mandats (H1).

## W17 — Mission de supervision de la fédération

1. **Fédération** : ouvre la mission et émet des recommandations.
2. **Administrateur ou contrôleur** : répond, transmet les documents de gestion demandés (H3).
3. **Mutuelle** : met en œuvre et déclare la recommandation réalisée.
4. **Fédération** : clôt la recommandation, puis la mission avec son rapport.

# Partie 6 — Tableaux de bord et rapports du livret 4

| Écran | Indicateurs | Exports |
|---|---|---|
| **Trésorerie** | Solde, entrées, sorties, caisse théorique, solde par mode | — |
| **Balance, grand livre, résultat, bilan** | États SYSCOHADA simplifiés | Imprimer, CSV |
| **Budget** | Prévu, réalisé, exécution par ligne, soldes | — |
| **Solvabilité** | Ratio S/P, résultat technique, ratio de solvabilité, réserves | — |
| **Tableau de bord de pilotage** | Adhésions, cotisations, recouvrement, prise en charge, sinistralité, consommation, plafonds | Excel, impression |
| **Renouvellement et fidélisation** | Renouvellement, non renouvelés, nouveaux, fidélité | Excel, impression |
| **Rapports d'activité** | Adhérents, cotisations, prestations, trésorerie, par prestataire et par acte | Imprimer, CSV |
| **Qualité des données** | Score global et contrôles | — |

**Limites** : tous les chiffres viennent des données enregistrées ; une opération non saisie n'apparaît nulle part. Les états comptables sont simplifiés ; MX-CONNECT ne produit pas, dans cette version, le format d'une autorité de tutelle, les annexes SYSCOHADA, les amortissements automatiques ni le lettrage.

# Partie 7 — Sécurité et confidentialité pour ce livret

Les règles générales sont dans le **Livret 1, Partie 7**. Points propres aux finances et à la gouvernance :

1. **Séparation des tâches** : le trésorier saisit, le contrôleur valide ; l'administrateur adopte le budget et rouvre un exercice.
2. **Arrêté de caisse quotidien** : il protège le caissier autant que la mutuelle.
3. **Exports** (CSV, Excel) : ils contiennent des données financières de la mutuelle ; rangez-les dans un dossier protégé et supprimez les copies inutiles.
4. **Documents officiels et procès-verbaux** : uniquement des PDF signés, sans données de santé.
5. **Fédération** : jamais de liste nominative d'adhérents ni de données de santé dans les échanges.
6. **Journal d'audit** : l'auditeur et le contrôleur le consultent régulièrement, en particulier les accès aux données de santé.
7. **Rapport mensuel par e-mail** : il ne contient que des totaux ; désabonnez-vous si vous changez de fonction.

# Partie 8 — Cas pratiques

Les noms et montants sont des **exemples fictifs**.

## Cas 1 — Une journée de guichet se termine avec 500 FCFA de moins

**Situation** : caisse théorique 4 500 FCFA, montant compté 4 000 FCFA.

**Étapes**

1. Le trésorier comptabilise la trésorerie (F3), recompte, puis arrête la caisse avec 4 000 FCFA (F4).
2. L'application affiche « Caisse arrêtée : écart de 500 FCFA ».
3. Il signale un incident « Écart de caisse » (H6) ; l'administrateur l'analyse et le clôt avec la résolution.

**Résultat attendu** : journée clôturée, écart tracé, incident résolu.

**Erreurs à éviter** : saisir 4 500 FCFA « pour que ça tombe juste » ; arrêter la caisse avant de comptabiliser.

## Cas 2 — Achat de fournitures de bureau

**Situation** : 2 000 FCFA de fournitures payés en espèces.

**Étapes**

1. Le trésorier saisit une opération diverse : débit **6580** Autres charges, crédit **571** Caisse, libellé « Achat de fournitures de bureau » (F6).
2. Le contrôleur la valide.

**Résultat attendu** : l'écriture apparaît au journal et dans le compte de résultat ; la ligne budgétaire 6580 est exécutée d'autant.

**Erreurs à éviter** : enregistrer en plus une sortie de trésorerie manuelle (la dépense serait comptée deux fois).

## Cas 3 — Une écriture validée est erronée

**Situation** : un versement de caisse à banque de 10 000 FCFA a été saisi et validé au lieu de 1 000 FCFA.

**Étapes**

1. Le trésorier clique sur **Extourner** : la contre-passation de 10 000 FCFA est préparée.
2. Le contrôleur valide l'extourne.
3. Le trésorier saisit la bonne opération de 1 000 FCFA ; le contrôleur la valide.

**Résultat attendu** : la balance reflète 1 000 FCFA ; les trois écritures restent visibles au journal.

## Cas 4 — Préparation et adoption du budget 2027

**Étapes**

1. En novembre, le trésorier crée le budget 2027 en reprenant le réalisé 2026 (F9), puis ajuste les montants et la justification.
2. Le conseil d'administration l'examine (réunion enregistrée en H1).
3. Le jour de l'assemblée générale, l'administrateur l'adopte avec cette date.

**Résultat attendu** : budget adopté, non modifiable, exécution suivie au fil des écritures.

## Cas 5 — La fédération demande le procès-verbal de l'assemblée générale

**Étapes**

1. Le contrôleur ouvre la mission (H3) et lit la demande.
2. Il télécharge le procès-verbal depuis la réunion de l'assemblée (H1) et le joint à sa réponse.
3. Pour la recommandation « arrêté de caisse quotidien », l'administrateur répond « en cours », puis « réalisée » un mois plus tard.

**Résultat attendu** : échanges tracés dans la mission ; aucune donnée d'adhérent transmise.

# Partie 9 — Questions fréquentes

**1. Faut-il ressaisir les cotisations dans la trésorerie ?**
Non. Chaque encaissement crée son mouvement de trésorerie. Il reste seulement à **comptabiliser** (F3).

**2. Pourquoi mon opération diverse n'apparaît-elle pas dans la balance ?**
Elle n'est pas encore validée. Seules les écritures validées sont comptées.

**3. Puis-je modifier une écriture validée ?**
Non. Extournez-la (contre-passation validée par une autre personne), puis saisissez la bonne écriture.

**4. Le bouton Comptabiliser indique des écritures « ignorées ».**
Leur journée est déjà arrêtée (ou leur exercice clôturé). Signalez-le au contrôleur et à l'administrateur pour décider du traitement avec votre expert-comptable.

**5. Je ne peux pas dater un mouvement d'hier.**
La journée d'hier est arrêtée, ou l'exercice est clôturé.

**6. Pourquoi ne puis-je pas clôturer l'exercice ?**
L'écran **Clôture de l'exercice** liste ce qui manque : année non terminée, écritures à valider, mouvements non comptabilisés.

**7. Nous avons clôturé trop tôt. Que faire ?**
L'administrateur rouvre l'exercice avec un motif, sauf si le résultat est déjà affecté ou si l'année suivante est clôturée.

**8. Peut-on modifier un budget adopté ?**
Non. L'adoption verrouille le budget ; l'exécution continue d'être suivie.

**9. Le taux de sinistralité est différent dans le pilotage et dans la solvabilité.**
Vérifiez la période : le pilotage suit la période choisie ; la solvabilité porte sur l'année.

**10. Pourquoi le « Taux de renouvellement » affiche-t-il un tiret ?**
Il n'y avait aucun cotisant l'année précédente à date égale : le taux ne peut pas être calculé.

**11. Je ne reçois pas le rapport mensuel.**
Vérifiez que vous êtes abonné et que l'envoi d'e-mails est configuré (message affiché dans le cadre). Il part au début du mois.

**12. L'auditeur peut-il corriger une erreur ?**
Non : son rôle est en lecture seule. Il signale ce qu'il constate (H6).

**13. Peut-on supprimer un ancien mandat ?**
Non : un mandat se clôt (date de fin), il reste dans l'historique.

**14. Comment remplacer les statuts après une assemblée extraordinaire ?**
Documents officiels → **Nouvelle version** sur les statuts en vigueur : l'ancienne version est archivée.

**15. La fédération voit-elle nos adhérents ?**
Non. Elle voit les documents que vous lui envoyez et des totaux agrégés (au moins 10 adhérents).

**16. Qui traite un incident signalé ?**
L'administrateur et le contrôleur-validateur (Conformité → Incidents).

**17. Une réclamation dépasse son échéance.**
L'échéance (15 jours) apparaît dans le registre : traitez en priorité les réclamations proches ou dépassées.

**18. Le journal d'audit est-il modifiable ?**
Non. C'est une trace ; il se consulte seulement.

# Partie 10 — Check-lists du livret 4

## 10.1 Chaque jour (trésorier)

- [ ] Encaissements et paiements du jour enregistrés
- [ ] **Comptabiliser maintenant**
- [ ] Caisse comptée et arrêtée ; écart signalé s'il y en a un

## 10.2 Chaque mois

- [ ] Toutes les journées arrêtées
- [ ] Opérations diverses validées ou rejetées
- [ ] Soldes Banque et Mobile Money rapprochés des relevés
- [ ] Balance équilibrée éditée et classée
- [ ] Tableau de bord, fidélisation et rapport d'activité consultés
- [ ] Risques, incidents et réclamations revus
- [ ] Journal d'audit consulté (accès aux données de santé)

## 10.3 Chaque année

- [ ] Budget préparé, examiné et adopté
- [ ] Exercice clôturé après validation de toutes les écritures
- [ ] États comptables et rapport d'activité annuels édités
- [ ] Assemblée générale enregistrée, procès-verbal déposé
- [ ] Mandats échus renouvelés ; documents officiels à jour
- [ ] Score qualité des données amélioré

<!-- INCLURE ../../commun/fr/glossaire.md -->

<!-- INCLURE ../../commun/fr/contacts.md -->
