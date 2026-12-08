# Guide de l'administrateur : formules, garanties, plafonds, carences, dérogations

MX-CONNECT, version 2026.11.24. Ce guide s'adresse à l'administrateur de la mutuelle, et au contrôleur pour les dérogations.

## 1. Où trouver le catalogue

Dans le menu **Paramètres** :

- **Catalogue des formules** ;
- **Dérogations**.

Sur la fiche d'un adhérent, le lien **Dérogations** ouvre les dérogations de cet adhérent.

## 2. Préparer les catégories de soins (une seule fois)

1. Ouvrez **Catalogue des formules → Catégories de soins**.
2. Chaque acte doit être rattaché à une catégorie (Consultation médicale, Pharmacie, Hospitalisation…). MX-CONNECT propose un rattachement pour les actes de la liste de référence. Ces propositions apparaissent avec la mention « proposé ».
3. Vérifiez la liste, corrigez si besoin, puis cliquez sur **Enregistrer le rattachement**. Rien n'est enregistré avant ce clic.
4. Vous pouvez ajouter vos propres catégories. Une catégorie ne porte aucun taux.

Un acte non rattaché n'est couvert que par une garantie « Toutes les prestations ».

## 3. Créer une formule

1. Cliquez sur **Nouvelle formule** : nom, cotisation, périodicité (mensuelle, trimestrielle, semestrielle, annuelle, personnalisée), date d'effet. Le taux unique demandé à cette étape ne sert qu'aux formules **sans** garanties détaillées.
2. Ouvrez la formule dans le catalogue et remplissez la **fiche** : statut, catégorie, population cible, âges, nombre maximal de bénéficiaires, période de vente.

   Seules les formules au statut **Active** sont proposées aux nouvelles souscriptions. Dans la mutuelle de test, les formules **En test** le sont aussi.

## 4. Ajouter les garanties

**+ Ajouter une garantie** :

- **Nom** : par exemple « Consultations ».
- **Catégorie de soins** : une catégorie, ou « Toutes les prestations ».
- **Bénéficiaires concernés** : tous, adulte, enfant de 0 à 5 ans, enfant de 6 à 17 ans, élève, senior, nouveau conjoint.

  Vous pouvez prévoir un taux différent pour les enfants : créez une 2e garantie « Consultations » avec « Enfant de 6 à 17 ans ». Le logiciel retient automatiquement la plus précise.
- **Taux de prise en charge** : obligatoire. Aucun taux n'est appliqué par défaut.
- **Ticket modérateur** : à titre indicatif.
- **Carence en cas d'accident** : laissez vide pour appliquer la carence habituelle.
- **Urgence sans carence** : cochée par défaut.
- **Base de calcul limitée au tarif conventionnel** : seulement si l'acte a un tarif.

Dès qu'une formule a une garantie détaillée, MX-CONNECT applique le calcul détaillé à cette version.

## 5. Ajouter les plafonds

**+ Ajouter un plafond** :

- **Montant maximal** (part de la mutuelle), **nombre maximal d'actes**, ou les deux.
- **Période** : par acte, par jour, par mois, par année civile.
- **Pour** : chaque bénéficiaire, ou toute la famille.
- **Garanties concernées** :
  - aucune cochée : toutes les garanties ;
  - une seule : plafond de cette garantie ;
  - plusieurs : **plafond partagé**.

Les prestations saisies, contrôlées et validées consomment le plafond. Une prestation rejetée le libère. Au-delà du plafond, le surplus est indiqué « non couvert » et reste à la charge du patient. Le logiciel refuse la prise en charge quand le plafond est épuisé, sauf dérogation accordée.

## 6. Ajouter les délais de carence

**+ Ajouter ou modifier un délai** : garantie (ou toutes), catégorie de bénéficiaire, nombre de jours.

Le délai court :

- depuis la date d'effet de la souscription ;
- pour un ayant droit, depuis son arrivée dans l'adhésion ;
- avec le **renouvellement continu** (dans « Paramètres de la version »), depuis la première adhésion. Un adhérent déjà couvert ne refait donc pas de carence.

En **urgence**, la carence ne s'applique pas aux garanties qui l'exemptent.

## 7. Vérifier avec le simulateur

En bas de la fiche, le **Simulateur** calcule une prise en charge sans adhérent et sans rien enregistrer. Indiquez :

- l'acte et le montant ;
- l'âge du bénéficiaire ;
- l'ancienneté de la couverture ;
- éventuellement ce qui a déjà été consommé ;
- élève, nouveau conjoint, urgence ou accident.

Le résultat donne :

- le statut (DROITS ACTIFS, DÉLAI DE CARENCE EN COURS, PLAFOND ÉPUISÉ…) ;
- la garantie appliquée ;
- les montants : éligible, part de la mutuelle, ticket modérateur, non couvert, part du patient ;
- les plafonds restants.

## 8. Modifier une formule déjà utilisée

Si la version a déjà servi à une prestation, chaque formulaire demande une **date d'effet**, et éventuellement une note.

La modification ouvre une **nouvelle version** à cette date. Les soins déjà réalisés gardent leur calcul. Les plafonds de l'année continuent de se consommer, car les garanties gardent leur identité.

## 9. Dérogations (contrôle « 4 yeux »)

1. **Demander** (gestionnaire des prestations ou administrateur) : n° d'adhérent, bénéficiaire, type, catégorie ou acte, dates, motif et justification.

   Les trois types :
   - dispense de carence ;
   - plafond supplémentaire, avec un montant ;
   - acte exclu accordé.

   N'indiquez aucun diagnostic.
2. **Décider** (contrôleur ou administrateur) : **Accorder**, ou **Refuser** avec un motif. La personne qui a demandé ne peut pas décider.
3. **Retirer** une dérogation accordée, avec un motif : elle cesse de s'appliquer aux soins suivants.

Une dérogation ne modifie jamais la formule. La prestation qui l'utilise en garde la trace.

## 10. Mutuelle de test

Le super-administrateur peut marquer une mutuelle comme **MUTUELLE TEST**. Le bandeau « Environnement de test » s'affiche alors partout.

Dans cette mutuelle seulement, le bouton **Charger les formules d'exemple** crée ESSENTIEL, FAMILLE, SCOLAIRE, CONFORT, SENIOR et PERSONNALISÉE, marquées « Exemple ». Seules les valeurs données en exemple sont reprises :

- FAMILLE est complète (taux, carences, plafond pharmacie) ;
- les autres formules sont en brouillon, à compléter ;
- aucune cotisation n'est fixée.

## 11. Accords préalables (depuis le 19/11/2026)

1. **Paramétrer.** Dans une garantie (Catalogue → formule → Modifier), cochez « Exiger un accord préalable ». Choisissez :
   - l'examen : administratif, ou médical (médecin-conseil) ;
   - éventuellement un montant : l'accord n'est exigé qu'au-delà.
2. **Recevoir les demandes.** **Gestion des adhérents → Accords préalables**. Pour chaque demande s'affichent :
   - les contrôles automatiques : droits, garantie, carence, plafonds ;
   - la justification médicale, seulement pour les personnes habilitées.
3. **Décider** : une autre personne que celle qui a saisi la demande. Pour un examen médical, seul le médecin-conseil décide.
   - **Accorder** : un numéro AUT-… est attribué. Vous pouvez limiter la part de la mutuelle et fixer une date de validité.
   - **Rejeter** : le motif est obligatoire et communiqué au prestataire.
4. **Utilisation.** Le prestataire voit la décision dans son portail. L'accord sert une seule fois, pour son établissement.
5. **Urgences.** Un prestataire peut soigner en urgence sans accord : les soins ne sont jamais bloqués. Une demande « Urgence » arrive alors dans la liste. La prise en charge ne peut être validée qu'après cet examen.

Pour ajouter un **médecin-conseil** : Paramètres → Équipe et rôles → rôle « Médecin-conseil ».

## 12. Pharmacie

- **Politique pharmaceutique** (Gestion des adhérents → Pharmacie → Politique pharmaceutique) :
  - validité d'une ordonnance ;
  - délai de surveillance des délivrances rapprochées ;
  - validité d'un accord préalable.

  Un réglage vide n'est pas appliqué.
- **Médicaments pris en charge** :
  - « Liste » : médicament de la liste positive ;
  - « Exclu » : jamais pris en charge ;
  - « Générique » ;
  - quantité maximale par ordonnance.

  Le surplus et les médicaments hors liste restent à la charge du patient. La prescription n'est jamais modifiée.
- **Plafonds de pharmacie** : dans chaque formule, avec les plafonds. « Par acte » correspond à une ordonnance délivrée.
- **Registre des délivrances** : ordonnance, médicaments, lignes non prises en charge, état de la prise en charge.

Une même ordonnance ne peut jamais être facturée deux fois, même dans une autre pharmacie. Les prix au-dessus du prix de référence et les délivrances rapprochées créent des alertes à examiner.

## 13. Tableau de bord de pilotage (depuis le 21/11/2026)

Menu **Pilotage → Tableau de bord**. Accès : administrateur, contrôleur, gestionnaire des prestations, trésorier, auditeur.

1. **Choisissez la période** (ce mois-ci, le mois dernier, ce trimestre, cette année, l'année dernière ou des dates au choix), puis les filtres utiles : formule, établissement, antenne, type de soins, statut de traitement. Cliquez sur **Afficher**.
2. **Lisez les cartes** :
   - adhérents : actifs, suspendus, expirés ;
   - cotisations attendues et taux de recouvrement ;
   - prise en charge et tickets modérateurs ;
   - taux de sinistralité.
3. **Graphique mois par mois** : cotisations encaissées et part de la mutuelle. Survolez ou touchez un mois pour voir ses montants.
4. **Consommation** : par formule, par établissement et, pour les personnes habilitées aux données de santé, par garantie et en pharmacie.
5. **Plafonds consommés** : nombre de familles ou de bénéficiaires ayant atteint 80 % ou la totalité d'un plafond annuel.
6. **Exporter** : **Exporter (Excel)** télécharge un classeur avec les filtres appliqués, une feuille par tableau. **Imprimer ou PDF** imprime la page ou l'enregistre en PDF.

Bon à savoir :

- Tous les chiffres sont réels et calculés à l'instant. Dans la MUTUELLE TEST, ce sont les données d'essai.
- Le taux de sinistralité compare la part payée par la mutuelle aux cotisations encaissées sur la même période. Au-delà de 100 %, la mutuelle paie plus qu'elle n'encaisse.
- Le filtre par adhérent n'est proposé qu'aux personnes habilitées aux données de santé.

## 14. Réinitialiser la MUTUELLE TEST (depuis le 22/11/2026)

Seule une mutuelle marquée « mutuelle de test » par l'administration du réseau propose cette fonction. Dans une vraie mutuelle, elle n'existe pas.

1. Dans le bandeau jaune **Environnement de test**, cliquez sur **Réinitialiser les données de test**. Ce lien est réservé à l'administrateur.
2. La page indique **ce qui sera effacé**, avec le nombre de lignes : adhérents, cotisations, soins, pharmacie, trésorerie, comptabilité, réclamations, etc.

   Elle indique aussi **ce qui est conservé** : l'équipe, les rôles, le plan comptable, les listes de référence, les prestataires conventionnés, les réglages et les journaux d'audit.
3. Si vous voulez repartir de formules neuves, cochez **Effacer aussi les formules et garanties**. Laissez **recharger les formules d'exemple** coché pour retrouver les formules de la mission.
4. Indiquez le **motif**, puis recopiez l'**identifiant** de la mutuelle affiché (par exemple `mutueltest`).
5. Cliquez sur **Réinitialiser les données de test**, puis confirmez.

Une **sauvegarde complète** de la mutuelle est faite juste avant. Si elle échoue, rien n'est effacé.

L'opération est inscrite dans le **Journal d'audit** et dans l'historique de la mutuelle, visible par l'administration du réseau.

Les comptes MX-CONNECT reliés à des adhérents d'essai sont déliés. Il faudra générer de nouveaux codes d'activation.

L'administration du réseau peut faire la même opération depuis la fiche de la mutuelle.

## 15. Rôle « gestionnaire des cotisations » et traces des accès aux données de santé

- **Gestionnaire des cotisations** (Équipe et rôles) : pour la personne du guichet. Elle peut :
  - consulter les adhérents et les souscriptions ;
  - encaisser les cotisations et le droit d'adhésion ;
  - tenir les échéanciers et les relevés ;
  - demander l'annulation d'un encaissement.

  Elle ne voit **ni la trésorerie, ni la comptabilité, ni les données de santé**. Ce rôle ne se cumule pas avec celui de contrôleur-validateur.
- **Journal d'audit → Accès aux données de santé** : chaque ouverture d'un recours, d'un accord préalable, d'une pièce de prestataire ou du registre de la pharmacie, par une personne habilitée, est inscrite (qui, quoi, quand, adresse IP). Le contenu médical n'y est jamais recopié.

## 16. Faire changer de formule un groupe d'adhérents (depuis le 23/11/2026)

Exemple : la mutuelle ferme la formule ESSENTIEL et fait passer ses adhérents à FAMILLE au 1er janvier.

1. **Paramètres → Changements de formule → Nouveau changement** (administrateur).
2. Choisissez la **formule actuelle**, la **formule cible** et la **date d'effet** (aujourd'hui ou plus tard), puis **Voir les adhérents**.
3. Vérifiez la liste :
   - pour chaque adhérent : sa cotisation actuelle, sa nouvelle cotisation et le nombre d'échéances de l'ancienne formule qui seront retirées ;
   - les adhérents **écartés** apparaissent en jaune avec le motif. Exemple : une échéance future déjà payée ; annulez d'abord cet encaissement au guichet.
4. Décochez au besoin, laissez **Conserver l'ancienneté** coché (pas de nouvelle carence), indiquez le **motif**, puis **Envoyez la demande**.
5. **Une autre personne valide**, l'administrateur ou le contrôleur, jamais vous-même. Une fois validé, le changement s'applique **à la date d'effet**, la nuit. Si la date est atteinte, il s'applique tout de suite, ou par **Appliquer maintenant**.

Bon à savoir :

- **Rien ne change dans le passé** : les soins faits avant la date d'effet restent pris en charge selon l'ancienne formule.
- **L'ancienne souscription n'est pas effacée** : elle porte une date de fin.
- **La nouvelle cotisation** est la cotisation de base de la formule cible multipliée par le nombre de bénéficiaires.
- **Formule cible sans cotisation fixée** (0, comme les formules d'exemple) : le changement est refusé. Fixez d'abord la cotisation dans le catalogue.
- **Pas de prorata** : choisissez de préférence une date d'effet qui tombe le jour d'une échéance.
- **Les adhérents concernés** sont prévenus par une notification.

## 17. Délai de grâce avant suspension (depuis le 24/11/2026)

Par défaut, une échéance impayée suspend les droits aux soins **dès le lendemain** de sa date. Votre règlement intérieur peut laisser quelques jours à l'adhérent.

1. **Cotisations → Règle de suspension** (administrateur).
2. Saisissez le **délai de grâce** en jours (0 à 180), puis **Enregistrer**. Laissez vide ou mettez 0 pour revenir à la règle d'origine.

Pendant le délai :

- l'échéance reste **en retard** : elle figure dans les arriérés, les exports de relance et les rapports ;
- seuls les droits aux soins restent ouverts ;
- le prestataire voit « droits maintenus jusqu'au … » et l'adhérent « vos droits restent ouverts jusqu'au … ».

À la fin du délai, les droits sont suspendus jusqu'au règlement.

## 18. Vie de la mutuelle : organes, réunions et documents officiels (depuis le 11/12/2026)

Nouveau groupe de menu **Vie de la mutuelle**.

**Organes et réunions** (administrateur ; lecture pour le contrôleur-validateur, le trésorier-comptable et l'auditeur) :

1. **Ajouter un organe** : assemblée générale, conseil d'administration, bureau exécutif, comité de contrôle ou autre.
2. Sur la fiche de l'organe, **ajouter un membre** : nom, fonction (président(e), secrétaire, trésorier(ère)…), début du mandat, échéance facultative. Le code adhérent est facultatif ; s'il est saisi, il doit exister.
3. **Clore un mandat** : date de fin (pas dans le futur) et motif facultatif. Le mandat reste dans « Anciens mandats » : rien n'est supprimé.
4. Les mandats qui arrivent à échéance dans les **90 jours**, ou déjà échus, sont listés en tête de page (« Mandats à renouveler »).
5. **Prévoir une réunion** : date et heure, session ordinaire ou extraordinaire, lieu, ordre du jour. Elle reçoit une référence `REU-AAAA-NNNN`.
6. À partir de sa date, **déclarer la réunion tenue** : nombre de présents, quorum requis (facultatif ; la page indique s'il est atteint), décisions prises, procès-verbal signé en PDF (10 Mo au plus). On peut corriger ce compte rendu plus tard.
7. Une réunion prévue peut être **annulée** avec un motif (5 caractères au moins).

**Documents officiels** (tout le personnel lit et télécharge ; seul l'administrateur dépose) :

- Déposez les statuts, le règlement intérieur, l'agrément, les rapports, les procédures : un vrai PDF de 10 Mo au plus.
- **Nouvelle version** : la version en vigueur passe automatiquement dans les **versions archivées**, qui restent téléchargeables.
- Les fichiers sont privés : ils ne sont jamais publiés sur le réseau social et se téléchargent seulement depuis le back-office.

## 19. Renouvellements à venir (depuis le 12/12/2026)

Dans MX-CONNECT, une adhésion ne « s'arrête » pas à une date fixe : elle se renouvelle en réglant les échéances suivantes (l'échéancier est préparé 12 mois à l'avance). L'écran **Gestion des adhérents → Renouvellements à venir** montre ce qui arrive dans les **30, 60 ou 90 prochains jours** :

1. **Échéances à régler**, par adhérent : date de la prochaine échéance, nombre d'échéances dans la période, reste à régler, et la date à partir de laquelle les droits seront **suspendus sans règlement** (elle tient compte du délai de grâce de votre mutuelle, § 17). Les adhérents déjà en retard sont signalés ; les retards eux-mêmes se traitent dans **Cotisations → En retard**.
2. **Souscriptions qui se terminent** (par exemple après un changement de formule), avec l'indication « remplacée » ou « aucune souscription ne lui succède ».
3. **Changements de catégorie d'âge** : adhérents et ayants droit qui auront 6 ans, 18 ans ou l'âge senior de leur formule. Seulement pour les formules à garanties, où la prise en charge peut changer selon l'âge.
4. **Formules qui ne seront plus proposées** (fin de commercialisation), avec le nombre d'adhérents couverts.

**Rappels** (administrateur, trésorier-comptable, gestionnaire des cotisations) : cochez les adhérents, puis **Envoyer un rappel aux adhérents cochés**.

- Le rappel est une notification dans l'application MX-CONNECT (et un e-mail si l'adhérent l'accepte). Il indique seulement la date et le montant : aucune information médicale.
- Seuls les adhérents **reliés à un compte MX-CONNECT** (portail adhérent) peuvent le recevoir. Les autres sont signalés « relancer par SMS ou appel ».
- Une même échéance n'est **jamais rappelée deux fois**. La date du dernier rappel s'affiche sur la ligne.

**Exporter (CSV)** donne la liste de la période (code, nom, téléphone, échéance, reste à régler, date de suspension, compte relié, dernier rappel) pour une campagne SMS ou d'appels.

## 20. Hospitalisations et plafond par séjour (depuis le 13/12/2026)

- **Gestion des adhérents → Hospitalisations** : les séjours ouverts par les établissements (entrée, sortie, durée, soins rattachés, part mutuelle). Accès : administrateur, contrôleur-validateur, gestionnaire des prestations, médecin-conseil. Aucun diagnostic n'est enregistré.
- **À vérifier** : un séjour qui chevauche un autre séjour de la même personne dans un autre établissement est signalé sur sa fiche. Ce signal n'est jamais montré aux établissements.
- **Corrections** (administrateur, gestionnaire des prestations) : enregistrer la sortie, ou annuler un séjour vide avec un motif.
- **Plafond par séjour** :
  - dans une formule à garanties, choisissez la période **« par séjour »** pour un plafond. Il s'applique à l'ensemble des soins rattachés à un même séjour ;
  - un plafond « par séjour » d'une ancienne formule (sans garanties) est désormais réellement appliqué au séjour. Avant, il était traité comme un plafond par acte ;
  - des soins déclarés hors séjour gardent le plafond entier, comme avant.

## 21. Ruptures de stock des établissements (depuis le 14/12/2026)

**Gestion des adhérents → Ruptures de stock** montre :

- les médicaments de votre liste que des pharmacies ou établissements conventionnés ont déclarés en rupture ;
- pour chaque médicament : les établissements concernés, depuis quand, le retour prévu (« retour prévu dépassé » s'il est passé) ;
- le nombre de pharmacies conventionnées actives de votre réseau ;
- l'onglet « Terminées » : l'historique.

Accès : administrateur, contrôleur-validateur, gestionnaire des prestations, médecin-conseil, auditeur.

Une délivrance d'un médicament que la pharmacie avait déclaré en rupture crée une alerte « à surveiller » (menu Alertes).

## 22. Missions de la fédération (depuis le 18/12/2026)
Menu **Vie de la mutuelle → Missions de la fédération** (administrateur et contrôleur ; l'auditeur lit seulement).
- Une fédération à laquelle votre mutuelle est **affiliée** (affiliation acceptée par vous) peut ouvrir une **mission de supervision** : objet, thème, période prévue.
- **Échanges** : vous répondez par message et pouvez joindre des **PDF** (10 Mo au plus). Vous choisissez ce que vous transmettez : jamais de liste nominative d'adhérents ni de donnée de santé.
- **Recommandations** numérotées (R1, R2…), avec priorité et échéance : pour chacune, indiquez « en cours de mise en œuvre » ou « réalisée », avec ce qui a été fait. La fédération la **lève** ou la **rouvre** avec un motif.
- La fédération **clôture** la mission avec ses conclusions, visibles ici, seulement quand toutes les recommandations sont levées ou retirées.
- Si vous mettez fin à l'affiliation, les missions passent en **lecture seule**.
- La fédération n'a **aucun accès** à votre base : elle ne voit que ce que vous écrivez ou joignez dans la mission.

## 23. Contrats collectifs des entreprises (depuis le 19/12/2026)
Menu **Gestion des adhérents → Contrats collectifs** (lecture : administrateur, agent d'adhésion, contrôleur, trésorier, auditeur, guichet cotisations ; contrats : administrateur ; salariés : administrateur et agent d'adhésion).
1. **Partenariat** : l'équipe MX-CONNECT propose le partenariat d'une entreprise ; vous l'acceptez dans **Paramètres → Affiliations** (« Accepter le partenariat »).
2. **Contrat** : entreprise partenaire, **formule**, **part patronale en pourcentage** de la cotisation (0 à 100), date de début, contact RH. Référence `CC-AAAA-NNN`.
3. **Salariés** : chaque salarié est un **adhérent existant** (jamais de doublon), rattaché avec son **matricule**. Il doit avoir une **souscription validée à la formule du contrat**. Un adhérent n'appartient qu'à un seul contrat collectif en vigueur ; un matricule n'est utilisé qu'une fois par contrat.
   - Rattachement un par un (code adhérent + matricule) ou **import CSV** : `matricule;code adhérent;date facultative`, 500 lignes au plus, compte rendu des lignes refusées.
   - **Sortie** d'un salarié avec date et motif.
4. **Répartition** : pour chaque salarié, cotisation de sa souscription (par échéance), part patronale et part salariale ; totaux ; **export CSV** pour l'entreprise.
5. **Statut** : suspendre (motif), réactiver, terminer (motif ; tous les salariés sortent ce jour-là, l'historique est conservé). Les souscriptions ne changent jamais.
- La fiche de l'adhérent indique son contrat collectif.
- Les cotisations s'encaissent au guichet comme pour tout adhérent, ou par un **appel groupé** à l'employeur (§ 25).

## 24. Demandes des entreprises (depuis le 20/12/2026)
L'entreprise dispose d'un espace RH (MX-CONNECT, espace organisation) : elle voit ses salariés, leur statut de couverture **sans motif** (Couvert / Couverture suspendue / Non couvert) et la répartition des cotisations ; elle ne voit ni le code adhérent ni aucune donnée de santé.
- Elle vous envoie des **demandes d'ajout** (identité déclarée : matricule, nom, prénom, date de naissance, sexe, téléphone) ou de **retrait** (date, motif). Elles apparaissent sur la fiche du contrat, panneau **Demandes de l'entreprise** (badge sur la liste des contrats).
- **Ajout** : inscrivez d'abord la personne et sa souscription à la formule du contrat si elle n'est pas adhérente, puis indiquez son **code adhérent** et cliquez **Rattacher** (mêmes contrôles qu'un rattachement manuel).
- **Retrait** : **Appliquer le retrait** sort le salarié à la date demandée.
- **Refuser** : motif obligatoire, montré à l'entreprise.
- Droits : administrateur et agent d'adhésion. Une demande n'est décidée qu'une fois ; l'entreprise peut retirer une demande encore en attente.

## 25. Appels de cotisation groupés à l'employeur (depuis le 21/12/2026)
Fiche du contrat collectif → panneau **Appels de cotisation à l'employeur**.
1. **Émettre un appel** (administrateur, trésorier, guichet cotisations) : période des échéances (12 mois au plus), montant appelé — **cotisation entière** (l'employeur précompte la part salariale sur la paie) ou **part patronale seule** (le salarié paie sa part au guichet) —, date limite et message facultatifs. L'appel reprend les échéances **non réglées** des salariés actifs dont la date tombe dans la période (hors droit d'adhésion) ; une échéance n'est jamais dans deux appels en cours. Pour une période à venir, actualisez d'abord les échéanciers (Cotisations).
2. **Transmettre** : l'entreprise voit l'appel dans son espace ; vous pouvez aussi lui envoyer l'**export CSV**.
3. **Enregistrer un versement reçu** (trésorier, guichet cotisations) : montant, date de réception, mode, **référence du virement obligatoire**. Seulement un argent déjà reçu par la mutuelle. Le versement est réparti, échéance la plus ancienne d'abord, en **encaissements ordinaires** : un reçu ENC-… et un mouvement de trésorerie par salarié et par échéance. Un versement partiel est possible.
4. **Corriger** : un encaissement erroné s'annule depuis le relevé de cotisations de l'adhérent (contrôle « 4 yeux ») ; l'appel se met à jour seul. Un appel **sans aucun règlement** peut être annulé (administrateur, trésorier ; motif obligatoire) : ses échéances redeviennent appelables.

## 26. Événements : inscriptions des membres (depuis le 23/12/2026)
Menu **Réseau social → Publications** (administrateur, community manager). Une publication de type **Événement** (date, heure, lieu) peut recevoir des inscriptions.
1. Dans le formulaire, cadre **Inscriptions** : format (sur place, en ligne, sur place et en ligne), lien de connexion (https, obligatoire en ligne), fin de l'événement, nombre de places (vide = sans limite), clôture des inscriptions (vide = au début, jamais après le début), case **Ouvrir les inscriptions**.
2. Les membres s'inscrivent depuis la publication : confirmation, puis rappel la veille (dans l'application et par e-mail s'ils l'acceptent). Le lien de connexion n'est montré qu'aux inscrits. Ils peuvent se désinscrire jusqu'au début ; une place libérée redevient disponible.
3. Dans la liste des publications, le lien **« N inscrits »** ouvre la liste : nom et dates seulement, export CSV. Pour fermer les inscriptions, décochez la case et enregistrez.
- Aucun paiement, aucune donnée médicale. Les événements des pages de démonstration n'acceptent pas d'inscription.

## 27. Questions fréquentes publiques (depuis le 24/12/2026)
Menu **Réseau social → Questions fréquentes** (administrateur, community manager).
- **Ajouter une question** : thème (droits et garanties, cotisations, adhésion et démarches, soins et remboursements, autres), question, réponse, case « Publier sur la page publique ». La case de confirmation « réponse générale, sans donnée personnelle ni médicale » est obligatoire à chaque enregistrement.
- **Ordre** : flèches ↑ / ↓ ; **Modifier**, **Supprimer**. 60 questions au plus.
- Les questions publiées apparaissent dans l'onglet **Questions fréquentes** de votre page publique (regroupées par thème) et dans la **recherche du centre d'aide** du réseau (`/aide`). Une question masquée reste visible seulement ici.
- Pour une question personnelle, la personne vous écrit par la messagerie de votre page : n'y répondez jamais dans une question fréquente.


## 28. Signalements sur vos publications (depuis le 26/12/2026)
Menu **Réseau social → Signalements** (administrateur, community manager). Un compteur rouge indique les signalements à traiter.
- La liste montre les signalements envoyés par des membres sur **vos publications**, **celles publiées dans vos groupes** et **les commentaires** publiés sous celles-ci : motif, extrait du contenu, date. Le nom de la personne qui a signalé n'est jamais affiché.
- **Masquer le commentaire** / **Masquer la publication** : le contenu n'est plus visible du public (il reste en base) et le signalement est clos. Un motif facultatif est inscrit au journal de modération.
- Vous ne pouvez pas **classer sans suite** : ce que vous ne masquez pas reste examiné par l'équipe de modération MX-CONNECT, qui peut aussi suspendre un compte.
- Onglets **Traités** et **Classés** : la décision, sa date, qui l'a prise (votre mutuelle ou l'équipe MX-CONNECT) et le motif.
- Le bouton **Masquer** d'un commentaire, déjà présent sous vos publications, clôt maintenant aussi ses signalements et laisse une trace au journal.

## 29. Renouvellement et fidélisation (depuis le 27/12/2026)
Menu **Pilotage → Renouvellement et fidélisation** (mêmes droits que le tableau de bord : administrateur, contrôleur, gestionnaire des prestations, trésorier, auditeur). Lien aussi en tête du tableau de bord.
- Choisissez l'**année étudiée** (l'année en cours ou l'une des 4 précédentes). L'année en cours est calculée à la date du jour et comparée à l'année précédente **au même jour** (« à date égale »).
- **Chiffres clés** : taux de renouvellement (renouvelés sur cotisants de l'année précédente, avec l'écart en points), non renouvelés, nouveaux cotisants, retours, cotisants de l'année, adhésions enregistrées.
- **Renouvellement cumulé, mois par mois**, pour l'année étudiée et l'année précédente.
- **Fidélité** : nombre d'années avec au moins une cotisation payée (1, 2, 3, 4 ou plus).
- **Par formule** : taux de renouvellement selon la formule sous laquelle le cotisant a payé en dernier l'année précédente.
- **Cotisants sans paiement cette année** : liste à contacter en priorité (les 300 premiers à l'écran, liste complète dans l'export), avec le dernier paiement et un lien vers le relevé.
- Tout repose sur les **paiements de cotisation enregistrés**, hors paiements annulés et hors droit d'adhésion. Les définitions sont rappelées en bas de la page. **Exporter (Excel)** donne cinq feuilles : synthèse, fidélité, par formule, par mois, non renouvelés.

## 30. Rapport mensuel par e-mail (depuis le 29/12/2026)
En bas du **tableau de pilotage** (Pilotage → Tableau de bord), le cadre **Rapport mensuel par e-mail** permet à chaque personne ayant accès au pilotage de s'abonner **pour elle-même**.
- **Recevoir chaque mois** : au début de chaque mois, un e-mail résume le mois écoulé.
  - Adhérents couverts, suspendus et en attente.
  - Cotisations appelées et réglées, avec le taux de recouvrement.
  - Cotisations encaissées et arriérés.
  - Prestations validées, prise en charge et sinistralité.
  - Un lien ouvre le tableau de pilotage sur ce mois.
  - L'e-mail ne contient que des totaux, jamais de nom ni de donnée de santé.
- **Lire les chiffres de cotisations** : « réglées » compte les échéances du mois déjà payées, même si elles l'ont été un autre mois. « Encaissées sur le mois » compte les paiements datés du mois. Ce sont les mêmes définitions que le tableau de pilotage.
- **Ne plus recevoir** : arrête l'envoi.
- **M'envoyer le rapport du mois dernier maintenant** : envoi réel et immédiat, pour vérifier la réception (6 essais par heure au plus).
- Si l'envoi d'e-mails n'est pas configuré sur la plateforme, un message l'indique et rien ne part. Votre choix est gardé.
- Si votre compte est désactivé ou perd l'accès au pilotage, l'abonnement s'arrête de lui-même.

## 31. Annuler une partie d'un encaissement (depuis le 10/01/2027)
Un encaissement peut désormais être annulé **en partie**, par exemple 10 000 saisis au lieu de 5 000. Le contrôle « 4 yeux » reste le même.
- **Demander** (trésorier) : Cotisations → relevé de l'adhérent → encaissement → **Demander l'annulation**.
  - Indiquez le motif.
  - **Montant à annuler** : la somme saisie en trop. Laissez vide pour annuler tout l'encaissement.
- **Décider** (administrateur ou contrôleur, jamais le demandeur) : **Valider l'annulation** ou **Refuser** avec un motif.
- **À la validation** :
  - la somme est retirée des échéances réglées **en dernier** ; les plus anciennes restent réglées ;
  - une ligne de paiement réduite est remplacée par une ligne au montant maintenu, et l'ancienne ligne reste en base pour l'historique ;
  - une sortie de trésorerie du **montant annulé exactement** est créée, puis contre-passée en comptabilité après « Poster la trésorerie » ;
  - le reçu d'origine reste valable, avec le bandeau **« PARTIELLEMENT ANNULÉ »**, le détail et le montant maintenu.
- **Relevé** : l'encaissement affiche le montant maintenu (« sur … encaissés ») et chaque annulation (montant, date, demandeur, décideur, motif).
- **Plusieurs annulations** sont possibles sur le même encaissement, une à la fois. Si l'encaissement a changé entre la demande et la décision, la validation est refusée : refusez la demande et faites-en une nouvelle.
- **Trop-perçu** : il ne peut pas naître au guichet, car un montant supérieur au reste à payer est refusé. Une somme saisie en trop se corrige par cette annulation partielle.

## 32. Tableau des signaux anti-fraude (depuis le 11/01/2027)
Menu **Recours et prestations → Signaux anti-fraude** (`/alertes`). Réservé à l'administrateur et au contrôleur.
- **Ce qu'est un signal** : une alerte posée automatiquement à la saisie d'une prestation (montant supérieur au tarif de l'acte, doublon, même acte répété, soins tardifs ou datés dans le futur, plafond atteint, pharmacie, urgence sans accord préalable). Un signal n'est **jamais un refus** ni une sanction, et il n'est **jamais montré à l'établissement**.
- **Filtres** : période (366 jours au plus, 90 derniers jours par défaut), statut, niveau, type de signal, établissement.
- **Chiffres de la période**, calculés sur les signaux réels :
  - à traiter (dont critiques), fondés, non fondés, délai moyen de traitement ;
  - **par type de signal** : nombre, à traiter, fondés, non fondés ;
  - **par établissement** : part des prestations enregistrées sur la période qui ont reçu au moins un signal (par exemple « 2 prestations signalées sur 3 enregistrées »). Un taux élevé appelle une vérification, pas une conclusion.
- **Traiter un signal** : **Traiter ce signal** → « Fondé » ou « Non fondé » + motif (5 caractères au moins). La décision est définitive et garde qui l'a prise et quand.
- **Jamais votre propre saisie** : si vous avez saisi la prestation, une autre personne de l'équipe traite son signal.
- **Traitement groupé** : cochez des signaux de la page, choisissez la décision et un motif commun. Les signaux déjà traités ou saisis par vous sont laissés tels quels.
- **Historique** : statuts « Fondés », « Non fondés », « Tous les traités », avec le motif. Les signaux traités avant cette version apparaissent « Traité », sans décision.
- **Export (CSV)** : avec les filtres choisis. L'acte n'apparaît qu'avec le droit « Voir le détail médical » ; chaque ouverture du tableau par une personne habilitée est inscrite au journal d'audit (« Tableau des signaux »).
