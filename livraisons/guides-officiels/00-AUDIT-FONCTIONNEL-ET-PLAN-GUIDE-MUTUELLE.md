# Bibliothèque officielle MX-CONNECT — Étape 1

## Audit fonctionnel des six produits et plan détaillé du guide MX-CONNECT MUTUELLE

Document de travail à valider · 08/12/2026 · application examinée : **version 2027.01.11**

---

## 0. Méthode, sources et limites de l'audit

### 0.1 Ce qui a été examiné

| Source | Contenu | Fiabilité |
|---|---|---|
| Code de l'application (`production/`, version 2027.01.11) | 872 routes nommées, menus, formulaires, contrôles, messages d'erreur | Élevée : c'est ce que l'application exécute |
| Matrices de droits du code | `TenantAccess` (mutuelle, 10 rôles), `ProviderAccess` (établissement, 9 rôles, 12 droits), `OrganizationAccess` (fédération, entreprise, partenaire), `NetworkAccess` (super-admin ARAILD) | Élevée : appliquées à chaque écran |
| Copie fidèle du site LWS (Apache, PHP 8.4, base MariaDB) | Comptes locaux par rôle, données fictives | Élevée pour l'affichage |
| Tests automatisés | 307 tests réussis le 08/12/2026, dont des parcours complets dans une vraie base de mutuelle | Élevée |
| Parcours en navigateur réel faits à chaque livraison | 320 à 1366 px, double authentification, plusieurs rôles | Élevée |
| Guides déjà rédigés | Guide administrateur (32 sections), guide prestataire (17 sections), guide adhérent, guide organisation, guide publication par assistant, guide CamPay, guide statistiques | À reprendre et compléter |

### 0.2 Ce qui n'a PAS pu être vérifié

1. **Le site en ligne `https://m.araild.com`** : il n'est pas joignable depuis cet environnement de travail. **La version réellement installée n'est pas connue.** Les dernières installations confirmées datent de novembre 2026 (design du Lot 4 en ligne, application Android installée le 10/11). Les guides décriront la version 2027.01.11 : **il faut l'installer avant toute formation**, sinon des menus décrits manqueront.
2. **Les services extérieurs en conditions réelles** :
   - envoi réel d'e-mails (testé avec un serveur fictif) ;
   - paiements CamPay (jamais appelés en réel) ;
   - notifications push vers les téléphones (testées par simulation).
3. **Les fonctions absentes par décision** : SMS (fournisseur non choisi), paiement en ligne des cotisations, cartes géographiques.

### 0.3 Légende des matrices

- **Disponible** : l'écran existe, il est relié au menu, il est protégé par les droits et couvert par des tests.
- **Partiel** : une partie seulement existe, ou la fonction dépend d'une action d'un autre acteur (par exemple ARAILD).
- **Absente** : rien dans l'application. Le guide ne la présentera pas comme disponible.

---

## 1. Vue d'ensemble : où vit chaque produit

L'application ne contient pas six applications séparées. Elle contient **quatre espaces** et **un réseau social**, qui portent les six produits :

| Produit | Statut communiqué | Statut constaté dans le code | Où il se trouve | Type de compte |
|---|---|---|---|---|
| MUTUELLE | Disponible | **Disponible** | `https://<nom>.m.araild.com` (une adresse par mutuelle) ; application installable propre à la mutuelle | Compte du personnel, **créé par la mutuelle** |
| PROVIDER | Disponible | **Disponible** | Espace central `https://m.araild.com/espace-prestataire` (application installable « MX-CONNECT PRO ») + portail ouvert dans chaque mutuelle (`/prestataire`) | Compte d'établissement, inscription libre puis rattachement aux mutuelles |
| FEDERATION | À confirmer | **Disponible** | `https://m.araild.com/espace-organisation` (menus réservés aux fédérations) | Compte d'organisation, **premier accès créé par ARAILD** |
| ENTREPRISE | À confirmer | **Disponible** | Même espace organisation (menus réservés aux entreprises) | Idem |
| COMMUNITY | Disponible | **Disponible** | `https://m.araild.com` (fil, pages, groupes…), application Android bêta, application installable « MX-CONNECT Social » | Compte membre (téléphone ou e-mail), inscription libre |
| PARTNERS | À vérifier | **Disponible, avec 3 réglages d'ARAILD encore à faire** (voir § 2.6) | Page publique `/partenaires` + espace organisation (menus « Programme partenaire ») | Candidature publique, validée par ARAILD |

À noter :

- **L'application connaît un 7e produit, ANALYTICS** : tableau de pilotage des mutuelles, statistiques du réseau du super-admin et rapports mensuels par e-mail. Il n'est pas dans votre liste. Je propose de le documenter **dans les guides concernés** (MUTUELLE pour le pilotage, guide n° 11 pour les statistiques du réseau) plutôt que dans un guide à part.
- **L'espace « Réseau » d'ARAILD** (`/reseau`, super-admin) n'est pas un produit, mais c'est lui qui crée les mutuelles, les organisations et les partenaires. Il sera décrit dans le **guide n° 11 (administrateurs et responsables de déploiement)**.
- **Noms à l'écran** : l'application n'affiche pas « MX-CONNECT FEDERATION » ni « MX-CONNECT ENTREPRISE ». Elle affiche « Espace organisation », puis les menus réels. Les couvertures porteront le nom commercial du produit, et le texte reprendra **exactement** les libellés des menus.

### 1.1 Qui crée quoi : dépendances entre produits

| Pour obtenir… | Il faut d'abord… | Fait par |
|---|---|---|
| Une mutuelle en service | Créer le sous-domaine et la mutuelle | ARAILD (super-admin) |
| Le personnel de la mutuelle | L'administrateur ajoute chaque personne (Équipe et rôles) | Mutuelle |
| Un établissement conventionné | L'établissement s'inscrit, demande l'affiliation, la mutuelle accepte | Établissement + mutuelle |
| Une fédération ou une entreprise active | ARAILD crée l'organisation et son premier accès | ARAILD |
| Une mutuelle membre d'une fédération | ARAILD enregistre la demande, la mutuelle accepte | ARAILD + mutuelle |
| Un contrat collectif d'entreprise | Partenariat accepté par la mutuelle, puis contrat créé **par la mutuelle** | ARAILD + mutuelle |
| Un partenaire commercial | Candidature publique, acceptée par ARAILD | Partenaire + ARAILD |
| Le portail adhérent (« Mon adhésion ») | Code d'activation remis par la mutuelle | Mutuelle + adhérent |

---

## 2. Matrices de vérification par produit

### 2.1 MX-CONNECT MUTUELLE

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires (libellés réels) |
|---|:-:|:-:|:-:|---|
| Connexion du personnel, double authentification obligatoire, mot de passe provisoire | ● | | | Adresse de la mutuelle ; MFA pour tous les rôles |
| Équipe, rôles, contrôle « 4 yeux » | ● | | | « Équipe et rôles », « Rôles et droits » ; 10 rôles (§ 3.3) |
| Fiche adhérent, ayants droit, suspension, réactivation | ● | | | « Adhérents » |
| Import des adhérents (fichier) | ● | | | Depuis « Adhérents » |
| Cartes de membre avec QR code, impression 10 par page A4 | ● | | | « Cartes de membre » |
| Souscriptions : saisie puis validation par une autre personne | ● | | | « Souscriptions » |
| Catalogue des formules, garanties, plafonds, carences, simulateur | ● | | | « Catalogue des formules », « Garanties », « Dérogations » |
| Changement de formule contrôlé | ● | | | « Changements de formule » |
| Adhésions en ligne (demandes venues du réseau social) | ● | | | « Adhésions en ligne » |
| Demandes des adhérents (coordonnées, ayants droit) | ● | | | « Demandes des adhérents » |
| Portail adhérent « Mon adhésion » : code d'activation | ● | | | Remis depuis la fiche adhérent ; l'adhérent utilise son compte du réseau social |
| Cotisations : échéanciers, encaissement au guichet, reçus, relevés | ● | | | « Cotisations » |
| Droit d'adhésion | ● | | | Bouton « Appeler le droit d'adhésion » |
| Annulation d'un encaissement, totale ou partielle (4 yeux) | ● | | | Sur le relevé de l'adhérent |
| Délai de grâce avant suspension des droits | ● | | | « Règle de suspension » |
| Renouvellements à venir et rappels | ● | | | Rappel envoyé par l'application aux adhérents qui ont un compte MX-CONNECT. **Pas de SMS.** |
| Contrats collectifs des entreprises et appels de cotisation groupés | ● | | | « Contrats collectifs » |
| Paiement en ligne des cotisations par l'adhérent | | | ● | Masqué : aucun agrégateur choisi. La plateforme ne détient jamais de fonds. |
| Relances par SMS | | | ● | Fournisseur non choisi ; export CSV et lien WhatsApp disponibles |
| Droits et éligibilité : vérification, motifs de refus | ● | | | Fait au portail prestataire et à la saisie des prestations |
| Recours et prestations : saisie, validation ou rejet motivé | ● | | | « Recours » |
| Remboursement à l'adhérent | ● | | | Demande puis paiement par le trésorier, dans le recours |
| Accords préalables, avis du médecin-conseil | ● | | | « Accords préalables » |
| Pharmacie : ordonnances, délivrances, liste des médicaments | ● | | | « Pharmacie », « Médicaments » |
| Hospitalisations et plafond par séjour | ● | | | « Hospitalisations » |
| Ruptures de stock déclarées par les pharmacies | ● | | | « Ruptures de stock » (lecture) |
| Signaux anti-fraude | ● | | | « Signaux anti-fraude » (version 2027.01.11) |
| Factures des prestataires : contrôle ligne par ligne, paiement avec référence | ● | | | « Factures des prestataires », « Messages des établissements » |
| Prestataires conventionnés, conventions, tarifs, réseau de soins par garantie | ● | | | « Prestataires conventionnés », « Actes » |
| Facturation, calcul de quote-part | ● | | | « Facturation », « Calcul de quote-part » |
| Trésorerie | ● | | | « Trésorerie » |
| Comptabilité SYSCOHADA : journal, opérations diverses, extournes, plan comptable | ● | | | « Journal », « Opérations diverses » |
| États comptables : balance, grand livre, compte de résultat, bilan simplifié | ● | | | « États comptables » |
| Clôture et réouverture d'exercice | ● | | | Dans « États comptables » |
| États SYSCOHADA normalisés avec annexes, lettrage, amortissements | | | ● | Non développés |
| Budget et exécution | ● | | | « Budget » |
| Solvabilité | ● | | | « Solvabilité » |
| Tableau de bord de pilotage, export Excel | ● | | | « Tableau de bord » |
| Renouvellement et fidélisation | ● | | | « Renouvellement et fidélisation » |
| Rapports d'activité | ● | | | « Rapports d'activité » |
| Rapport mensuel par e-mail | | ● | | Fonctionne si l'envoi d'e-mails est configuré sur la plateforme |
| Vie institutionnelle : organes, mandats, réunions, procès-verbaux | ● | | | « Organes et réunions » |
| Documents officiels versionnés | ● | | | « Documents officiels » |
| Missions de la fédération (côté mutuelle) | ● | | | « Missions de la fédération » |
| Affiliation à une fédération, partenariats d'entreprise | ● | | | « Tous les paramètres » → Affiliations |
| Journal d'audit, qualité des données, risques, incidents, réclamations | ● | | | Groupe « Conformité et qualité » |
| Présence sur le réseau social (page, publications, groupes, événements, questions fréquentes, planning, signalements) | ● | | | Groupe « Réseau social » |
| Notifications aux membres | | ● | | Application et e-mail ; lien WhatsApp et export CSV pour SMS. Aucun SMS envoyé par la plateforme. |
| Abonnement de la mutuelle à la plateforme, paiement de la facture par CamPay | | ● | | Le paiement CamPay demande les clés d'ARAILD ; jamais testé en réel |
| Identité, langue de la mutuelle, 7 langues de l'interface | ● | | | Traductions non relues par des locuteurs |
| Mutuelle test et réinitialisation des données d'essai | ● | | | Réservé à la mutuelle marquée « test » |
| Application installable de la mutuelle | ● | | | Page « Installer » |

### 2.2 MX-CONNECT PROVIDER

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires |
|---|:-:|:-:|:-:|---|
| Inscription de l'établissement | ● | | | `/espace-prestataire/inscription` ; statut « en attente » jusqu'à la 1re convention acceptée |
| Connexion, double authentification, mot de passe oublié | ● | | | |
| Profil de l'établissement (agrément, spécialités, horaires, GPS) | ● | | | « Profil de l'établissement » |
| Coordonnées bancaires (chiffrées) | ● | | | Droit « Modifier les coordonnées bancaires » |
| Agréments et documents | ● | | | « Agréments et documents » |
| Personnel et utilisateurs, 9 rôles, droits ajustables par personne | ● | | | « Personnel et utilisateurs » |
| Plusieurs établissements pour une même personne | ● | | | Sélecteur d'établissement |
| Demande d'affiliation à une mutuelle | ● | | | « Conventions et tarifs » |
| Recherche d'un bénéficiaire dans toutes ses mutuelles | ● | | | Par code ou QR, depuis le tableau de bord |
| Vérification des droits : carte, QR (caméra ou photo), recherche encadrée | ● | | | « Vérifier les droits » (portail de la mutuelle) |
| Situation de couverture : taux, plafonds restants, exclusions, réseau | ● | | | Après vérification |
| Estimation avant soins, sans enregistrement | ● | | | |
| Déclaration des soins (prise en charge) | ● | | | Seulement depuis une vérification positive de moins de 12 h |
| Accords préalables, urgence jamais bloquée | ● | | | « Accords préalables » |
| Pharmacie : ordonnance et délivrance | ● | | | Depuis une vérification |
| Hospitalisations : entrée, soins, sortie | ● | | | « Hospitalisations » |
| Ruptures de stock | ● | | | « Ruptures de stock » |
| Facturation : bordereaux, demande de paiement, pièce PDF, export CSV | ● | | | « Mes factures » |
| Suivi des paiements (validée ≠ payée) | ● | | | Avec la référence du paiement |
| Messages et réclamations sur une facture | ● | | | « Messages et réclamations » |
| Avis des mutuelles (validation, rejet, paiement…) | ● | | | « Avis des mutuelles » |
| Historique des prises en charge de l'établissement | ● | | | « Prises en charge » (jamais celles d'autres établissements) |
| Tableau de bord (montants par devise, alertes réelles) | ● | | | « Tableau de bord » |
| Annuaire public des établissements (choix de l'établissement) | ● | | | Case dans le profil |
| Application installable MX-CONNECT PRO | ● | | | `/espace-prestataire/installer` |
| Feuille de soins électronique, CIM-10, résultats d'examens | | | ● | Décision n° 5 en attente |
| Rendez-vous, travail hors connexion | | | ● | Non développés (aucun droit vérifié hors ligne, par principe) |
| Rapports filtrés de l'établissement | | ● | | Tableau de bord + exports CSV ; pas de rapport filtrable dédié |

### 2.3 MX-CONNECT FEDERATION

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires |
|---|:-:|:-:|:-:|---|
| Enregistrement de la fédération | | ● | | Fait par ARAILD seulement ; pas d'inscription libre |
| Connexion, double authentification, mot de passe oublié | ● | | | `/espace-organisation` |
| Équipe et accès : 3 rôles (administrateur, analyste, superviseur) | ● | | | « Équipe et accès » |
| Affiliation des mutuelles membres | | ● | | La demande est enregistrée par ARAILD et **acceptée par la mutuelle** ; la fédération ne l'initie pas elle-même |
| Liste des mutuelles affiliées | ● | | | « Mutuelles affiliées » |
| Informations institutionnelles détaillées des mutuelles | | | ● | La fédération voit le nom et l'état du lien, pas la fiche institutionnelle |
| Indicateurs consolidés (adhésions, cotisations, prestations) | ● | | | « Indicateurs du réseau » |
| Seuil de confidentialité (10 adhérents) | ● | | | En dessous : aucun chiffre, mutuelle exclue des totaux |
| Montants par devise, jamais additionnés entre devises | ● | | | |
| Export Excel / CSV | ● | | | |
| Missions de supervision, recommandations, messages, pièces PDF | ● | | | « Missions de supervision » |
| Suivi des recommandations par la mutuelle | ● | | | Réponse côté mutuelle |
| Rapport mensuel par e-mail | | ● | | Si l'envoi d'e-mails est configuré |
| Accès API (jetons) | ● | | | « API » |
| Données individuelles des adhérents ou de santé | | | ● | **Par conception** : jamais montrées à la fédération |

### 2.4 MX-CONNECT ENTREPRISE

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires |
|---|:-:|:-:|:-:|---|
| Enregistrement de l'entreprise | | ● | | Fait par ARAILD seulement |
| Profil de l'employeur | | ● | | « Paramètres » : informations limitées |
| Équipe et accès : 3 rôles (administrateur, gestionnaire RH, lecture seule) | ● | | | |
| Choix de la mutuelle partenaire | | ● | | Le partenariat est demandé par ARAILD et accepté par la mutuelle ; pas de catalogue de mutuelles dans l'espace |
| Mise en place du contrat collectif | | ● | | Le contrat est **créé par la mutuelle** (formule, part patronale en %) ; l'entreprise le consulte |
| Liste des salariés couverts et état de couverture | ● | | | « Contrats et salariés » : couvert / suspendu / non couvert, sans motif |
| Mouvements du personnel (entrées, sorties) | ● | | | Demandes envoyées à la mutuelle, qui les applique |
| Création d'un salarié par l'entreprise | | | ● | Un salarié doit déjà être adhérent de la mutuelle |
| Gestion des ayants droit des salariés | | | ● | Gérée par la mutuelle |
| Appels de cotisation groupés | ● | | | Émis par la mutuelle, consultés et exportés par l'entreprise |
| Paiement des appels | | ● | | Versement hors plateforme, enregistré par la mutuelle avec sa référence |
| Tableau de bord RH, export Excel | ● | | | « Tableau de bord RH » |
| Rapport mensuel par e-mail, accès API | ● | | | |
| Données de santé des salariés | | | ● | **Par conception** : jamais montrées |

### 2.5 MX-CONNECT COMMUNITY

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires |
|---|:-:|:-:|:-:|---|
| Compte membre (téléphone ou e-mail), documents légaux | ● | | | Les conditions d'utilisation sont des **modèles « À COMPLÉTER » non publiés** |
| Profil personnel, suivre un membre, photo de couverture | ● | | | |
| Profil d'organisation : page d'une mutuelle | ● | | | Gérée depuis le back-office de la mutuelle |
| Profil d'organisation : page d'ONG, d'association ou d'entreprise | | ● | | « Page créée par un membre » : 5 au plus par compte, gestionnaires administrateur ou éditeur, jamais de badge vérifié |
| Publications (texte, photos, vidéo, document PDF, sondage), réels | ● | | | |
| Réactions, commentaires, partages, mentions, hashtags | ● | | | |
| Groupes | | ● | | Créés et gérés **par les mutuelles seulement** ; les membres les rejoignent |
| Projets à résultats et opportunités (emplois, bénévolat) | ● | | | Mutuelles et pages de membres |
| « Je m'engage », « Soutenir ou devenir partenaire », candidatures | ● | | | |
| Événements avec inscription | | ● | | Créés **par les mutuelles seulement** ; inscription ouverte à tous les membres |
| Messagerie | | ● | | Entre un membre et une mutuelle seulement ; pas de messagerie entre organisations |
| Adhésion en ligne à une mutuelle | ● | | | Avec pièces justificatives privées |
| Programmation des publications, calendrier, assistants Claude / ChatGPT | ● | | | Mutuelles et pages de membres |
| Questions fréquentes des mutuelles, aide `/aide` | ● | | | |
| Annuaire des établissements de soins | ● | | | `/etablissements` |
| Publications sponsorisées | | ● | | Paiement hors plateforme avec référence, ou CamPay si ARAILD l'active |
| Modération : signalements, modération déléguée aux mutuelles, anti-spam | ● | | | |
| Notifications (application, e-mail, push sur le téléphone) | ● | | | Push : jamais testé sur un vrai téléphone |
| Invitation d'amis, « Mes espaces » | ● | | | |
| Application Android (bêta) et application installable | | ● | | Bêta ; distribution par le Play Store non faite |

### 2.6 MX-CONNECT PARTNERS

| Fonctionnalité | Disponible | Partiel | Absente | Commentaires |
|---|:-:|:-:|:-:|---|
| Page publique du programme et candidature | ● | | | `/partenaires` ; catégories : personne, entreprise, association ou ONG, autre |
| Validation des candidatures, statut actif ou en pause | ● | | | Super-admin ARAILD |
| Espace du partenaire : 2 rôles (responsable, agent commercial) | ● | | | Espace organisation |
| Ambassadeurs | | ● | | Pas de rôle distinct : un ambassadeur = partenaire « personne » ou agent commercial |
| Code, lien et QR de recommandation | ● | | | « Programme partenaire » |
| Suivi des visites et des demandes de démonstration apportées | ● | | | Sans identité des visiteurs |
| Prospects (coordonnées seulement avec consentement), étapes, motif de perte | ● | | | « Prospects » |
| Rattachement des mutuelles clientes | | ● | | Fait par ARAILD (un seul partenaire par mutuelle) |
| Contrat de partenariat versionné, acceptation en ligne | | ● | | **La version 1.0 est un modèle « À COMPLÉTER » non publié** : rien à accepter tant qu'ARAILD ne l'a pas rédigé et publié |
| Grille de commissions | | ● | | **Aucun taux défini** : tant qu'ARAILD n'a pas fixé de grille, aucune commission n'est calculée |
| Commissions sur factures payées, validation 4 yeux, paiement avec référence | ● | | | « Commissions » |
| Campagnes et bonus | ● | | | « Campagnes » |
| Relevé mensuel, export | ● | | | « Relevé mensuel » |
| Versement par Mobile Money (CamPay) | | ● | | Demande les clés CamPay d'ARAILD ; jamais testé en réel |
| Ressources commerciales (brochures, présentations, kits) | | | ● | Non développé |
| Historique des ventes détaillé | | ● | | Visible à travers les commissions, factures payées et clients rattachés |

### 2.7 Synthèse

| Produit | Disponibles | Partielles | Absentes | Préalable avant formation |
|---|:-:|:-:|:-:|---|
| MUTUELLE | 46 | 3 | 3 | Installer la version 2027.01.11 |
| PROVIDER | 25 | 1 | 2 | Idem |
| FEDERATION | 10 | 3 | 2 (dont 1 par conception) | Idem + organisations créées par ARAILD |
| ENTREPRISE | 6 | 5 | 3 (dont 1 par conception) | Idem |
| COMMUNITY | 14 | 6 | 0 | Publier les conditions d'utilisation (modèles à compléter) |
| PARTNERS | 9 | 6 | 1 | Publier le contrat et fixer une grille de commissions |

---

## 3. Constats transversaux pour la rédaction

### 3.1 Terminologie à respecter (libellés réels de l'application)

| Dans la demande | Dans l'application |
|---|---|
| Membres | **Adhérents** (back-office), **membres** (réseau social) |
| Bénéficiaires | **Ayants droit** (fiche adhérent), **bénéficiaires** (portail prestataire) |
| Dossier de soins, demande de prise en charge | **Recours** (mutuelle), **prise en charge** (établissement) |
| Prestataire de santé | **Prestataire conventionné** (mutuelle), **établissement** (espace prestataire) |
| Alertes de fraude | **Signaux anti-fraude** |
| Contrat collectif | **Contrat collectif** ; **appel de cotisation groupé** |
| Fédération, entreprise, partenaire | **Espace organisation** |

### 3.2 Principes à rappeler dans chaque guide (encadrés « Bon à savoir »)

1. La plateforme **ne détient jamais d'argent** : elle enregistre les sommes reçues par la mutuelle.
2. **Personne ne valide sa propre saisie** : contrôle « 4 yeux » partout où il y a de l'argent ou des soins.
3. Les **données de santé** ne sont visibles que par les rôles habilités. Chaque consultation est inscrite au journal d'audit.
4. **Aucun chiffre inventé** : un écran vide signifie qu'il n'y a pas encore de données.
5. **Devises jamais converties** : FCFA XAF et FCFA XOF restent séparés.

### 3.3 Rôles du personnel d'une mutuelle (base de la Partie 3 du guide MUTUELLE)

| Rôle (libellé réel) | Responsabilité (texte de l'application) |
|---|---|
| Administrateur | Pilote la mutuelle : tous les écrans, l'équipe et les rôles, les décisions finales |
| Agent d'adhésion | Saisit les adhésions et les souscriptions ; instruit les adhésions en ligne |
| Contrôleur-validateur | Valide ce que d'autres ont saisi (adhésions, prestations) : contrôle « 4 yeux » |
| Gestionnaire des prestations | Saisit les recours et les prestations (données de santé) ; prépare la facturation |
| Trésorier-comptable | Cotisations, paiements, trésorerie, comptabilité, budget ; voit les montants des recours, pas leur détail médical |
| Gestionnaire des cotisations | Encaisse au guichet, tient les échéanciers ; pas de trésorerie, de comptabilité ni de santé |
| Médecin-conseil | Examine les accords préalables soumis à avis médical et les dérogations |
| Chargé de communication | Page publique, publications, groupes, projets, messages du réseau social |
| Auditeur / contrôle interne | Lecture seule, sans donnée de santé ; ne se cumule avec aucun autre rôle |
| Prestataire de soins | Uniquement son portail |

Incompatibilités appliquées par l'application : contrôleur ≠ trésorier ; gestionnaire des prestations ≠ trésorier ; médecin-conseil ≠ trésorier ; gestionnaire des cotisations ≠ contrôleur.

### 3.4 Captures d'écran

- **Source** : la copie fidèle du site, avec des données **fictives** (Mutuelle Test, adhérent « MUT-LOCAL-001 »). Aucune donnée réelle n'apparaîtra.
- **Réglages** : interface en français, largeur 1366 px (ordinateur) et 360 px (téléphone) quand l'écran est surtout utilisé sur mobile (portail prestataire, réseau social).
- **Annotations** : pastilles numérotées ajoutées après la prise de vue, reprises dans la procédure.
- **Exemple réel** : voir la fiche-type au § 5.
- Si une capture ne peut pas être faite, l'emplacement portera la mention **[CAPTURE D'ÉCRAN À INSÉRER]**.

---

## 4. Plan détaillé du guide MX-CONNECT MUTUELLE

### 4.0 Présentation du document

- **Couverture** :
  - logo MX-CONNECT ;
  - « MX-CONNECT MUTUELLE », « Guide utilisateur officiel » ;
  - « Développé par ARAILD », « Avec l'appui technique de FENAMUSCAM » ;
  - version 1.0, date.
- **Pages de début** : historique des versions, comment utiliser ce guide (pictogrammes : Astuce, Attention, Bon à savoir, Données de santé), sommaire.
- **Mise en page** : en-tête (produit + chapitre), pied de page (version + numéro de page), A4, couleurs navy `#0B2559`, bleu `#0A5FB5`, vert `#2E9E4F`, blanc.
- **Volume estimé** : 220 à 280 pages A4, captures comprises. Rédaction en **4 lots**, chacun soumis à relecture.

### PARTIE 1 — Présentation de MX-CONNECT MUTUELLE

- 1.1 Ce que fait le produit (les 6 modules de référence : inscriptions, cotisation, prestation, trésorerie, comptabilité, utilitaires)
- 1.2 Objectifs et problèmes résolus (registres papier, erreurs de calcul, fraude, retards de paiement aux établissements, reporting à la tutelle)
- 1.3 À qui il s'adresse (dirigeants, personnel, contrôle interne)
- 1.4 Valeur ajoutée (contrôle « 4 yeux », droits vérifiés en temps réel, comptabilité SYSCOHADA intégrée, aucune détention de fonds)
- 1.5 Panorama des fonctionnalités (carte des menus)
- 1.6 Liens avec les autres produits (PROVIDER, FEDERATION, ENTREPRISE, COMMUNITY)
- 1.7 Conditions d'utilisation (abonnement, modules inclus, consultation seule si l'abonnement est suspendu, navigateurs, connexion internet)

### PARTIE 2 — Accès à la plateforme

- 2.1 L'adresse de votre mutuelle (`<nom>.m.araild.com`) et l'application installable
- 2.2 Premier accès : mot de passe provisoire, changement obligatoire
- 2.3 Activer la double authentification (application d'authentification sur le téléphone)
- 2.4 Se connecter au quotidien
- 2.5 Mot de passe ou téléphone perdu (procédure par l'administrateur)
- 2.6 Découvrir l'interface : barre latérale, recherche d'adhérent, devise, langue, compte
- 2.7 Changer la langue de l'interface
- 2.8 « Mon mot de passe » et « Mes espaces »
- 2.9 Se déconnecter, sessions sur un ordinateur partagé

### PARTIE 3 — Rôles et permissions

- 3.1 Les 10 rôles et leurs responsabilités (tableau du § 3.3)
- 3.2 Le contrôle « 4 yeux » : qui saisit, qui valide
- 3.3 Les rôles incompatibles
- 3.4 L'accès aux données de santé
- 3.5 **Tableau de correspondance rôles × fonctionnalités** (généré à partir de la matrice de l'application, pour être exact)
- 3.6 La page « Rôles et droits »
- 3.7 Bonnes pratiques : un compte par personne, désactivation au départ, revue trimestrielle

### PARTIE 4 — Guide pratique des fonctionnalités

Chaque fonctionnalité suit la **fiche en 11 points** : nom, objectif, profil autorisé, prérequis, chemin, procédure pas à pas, informations à renseigner, résultat attendu, contrôles, erreurs fréquentes (messages réels de l'application), solutions. Exemple complet au § 5.

**Chapitre A — Mise en service de la mutuelle** (administrateur)

- A1 Identité et langue de la mutuelle
- A2 Équipe et rôles : ajouter, modifier, désactiver, réinitialiser
- A3 Antennes
- A4 Actes et tarifs conventionnels (dont import de la liste de référence)
- A5 Médicaments et politique de pharmacie
- A6 Catalogue des formules : fiche, périodicité, garanties, plafonds, carences, simulateur
- A7 Garanties et versions (réseau de soins, plafonds, actes non couverts)
- A8 Règle de suspension (délai de grâce)
- A9 Prestataires conventionnés : conventions, demandes d'affiliation, accès du responsable
- A10 Abonnement de la mutuelle, modules, paiement de la facture
- A11 Affiliations (fédération, partenariats d'entreprise)
- A12 Application installable de la mutuelle
- A13 Mutuelle test : essais et réinitialisation

**Chapitre B — Adhérents et adhésions**

- B1 Enregistrer un adhérent
- B2 Ajouter, modifier, retirer un ayant droit
- B3 Importer des adhérents
- B4 Suspendre et réactiver un adhérent
- B5 Enregistrer une souscription
- B6 Valider une souscription
- B7 Instruire une adhésion en ligne
- B8 Traiter les demandes des adhérents
- B9 Activer le portail adhérent (code d'activation)
- B10 Cartes de membre : générer, imprimer, marquer imprimées
- B11 Notifications aux membres
- B12 Changement de formule contrôlé
- B13 Dérogations

**Chapitre C — Cotisations**

- C1 Comprendre l'échéancier (échéances, statuts, actualisation)
- C2 Encaisser une cotisation au guichet (**fiche-type, § 5**)
- C3 Appeler le droit d'adhésion
- C4 Reçus et relevés
- C5 Annuler un encaissement, en tout ou en partie
- C6 Suivre les retards, exporter pour relancer
- C7 Renouvellements à venir et rappels
- C8 Contrats collectifs : créer, rattacher les salariés, importer, traiter les demandes de l'entreprise
- C9 Appels de cotisation groupés : émettre, enregistrer le versement, annuler

**Chapitre D — Droits, prestations et prises en charge**

- D1 Comment l'application décide des droits (statuts, motifs de refus, délai de grâce)
- D2 Ouvrir un recours
- D3 Saisir une prestation (calcul de la part mutuelle, ticket modérateur, plafonds)
- D4 Valider ou rejeter une prestation (motif)
- D5 Remboursement à l'adhérent
- D6 Accords préalables et avis du médecin-conseil
- D7 Urgences et régularisation
- D8 Pharmacie : registre des délivrances
- D9 Hospitalisations
- D10 Ruptures de stock
- D11 Signaux anti-fraude : lire, traiter, exporter
- D12 Factures des prestataires : contrôle ligne par ligne, rejet, paiement avec référence
- D13 Messages et réclamations des établissements
- D14 Calcul de quote-part et bon imprimable

**Chapitre E — Finances et comptabilité**

- E1 Trésorerie : mouvements, soldes par mode, arrêté de caisse
- E2 Poster la trésorerie en comptabilité
- E3 Journal et plan comptable SYSCOHADA
- E4 Opérations diverses : saisie et validation
- E5 Extournes
- E6 États comptables : balance, grand livre, compte de résultat, bilan simplifié
- E7 Clôture et réouverture d'exercice
- E8 Budget : préparer, adopter, suivre l'exécution
- E9 Solvabilité

**Chapitre F — Pilotage et rapports**

- F1 Tableau de bord de pilotage et export Excel
- F2 Renouvellement et fidélisation
- F3 Rapports d'activité
- F4 Rapport mensuel par e-mail

**Chapitre G — Gouvernance et conformité**

- G1 Organes, mandats et réunions
- G2 Documents officiels
- G3 Missions de la fédération
- G4 Journal d'audit (dont les accès aux données de santé)
- G5 Qualité des données
- G6 Risques et incidents ; « Signaler un incident »
- G7 Réclamations des adhérents

**Chapitre H — Présence sur le réseau social** (résumé ; détail dans le guide COMMUNITY)

- H1 Page publique de la mutuelle
- H2 Publications, groupes, événements
- H3 Projets et opportunités
- H4 Questions fréquentes
- H5 Planning éditorial et assistants
- H6 Messagerie avec les membres
- H7 Signalements

### PARTIE 5 — Workflows opérationnels

Chaque workflow présente : déclencheur, acteur, étapes, validations, résultat, points de contrôle, avec un schéma simple.

1. Adhésion d'un nouveau membre : guichet ou en ligne → souscription → validation → droit d'adhésion → carte
2. Cycle d'une cotisation : échéance → encaissement → reçu → trésorerie → comptabilité
3. Correction d'un encaissement erroné (annulation 4 yeux)
4. Soins chez un établissement conventionné : vérification → déclaration → validation → facturation → contrôle → paiement
5. Accord préalable et urgence
6. Remboursement direct à un adhérent
7. Hospitalisation avec plafond par séjour
8. Traitement des signaux anti-fraude
9. Contrat collectif d'entreprise et appel groupé
10. Cycle mensuel : arrêtés de caisse, postage, rapports, revue des signaux
11. Cycle annuel : budget, clôture, assemblée générale, documents officiels
12. Arrivée et départ d'un membre du personnel

### PARTIE 6 — Tableaux de bord et rapports

- 6.1 Tableau de bord de pilotage : chaque indicateur, sa définition exacte, ses filtres
- 6.2 Renouvellement et fidélisation (comparaison « à date égale »)
- 6.3 Rapports d'activité et évolution mensuelle
- 6.4 États comptables
- 6.5 Facturation, solvabilité, budget
- 6.6 Signaux anti-fraude (part des prestations signalées)
- 6.7 Exports : Excel, CSV, impression ; ce que contient chaque export et qui peut le faire
- 6.8 Limites : données saisies seulement, aucune estimation inventée, séparation des devises

### PARTIE 7 — Sécurité et confidentialité

- 7.1 Comptes personnels, double authentification, mots de passe
- 7.2 Droits d'accès et revue périodique
- 7.3 Données personnelles des adhérents
- 7.4 Données de santé : qui voit quoi, traçabilité
- 7.5 Journal d'audit et preuves
- 7.6 Postes partagés, cybercafés, téléphones perdus
- 7.7 Incidents : que faire, qui prévenir
- 7.8 Repères pour le contexte camerounais (loi n° 2010/012 sur la cybersécurité et la cybercriminalité, loi n° 2024/017 sur la protection des données à caractère personnel) — **à faire valider par votre conseil juridique**

### PARTIE 8 — Cas pratiques (8 proposés, données fictives identifiées)

1. Ouverture d'une mutuelle communautaire : paramétrage d'une formule FAMILLE et de l'équipe
2. Inscription d'une famille de 5 personnes au guichet, carte et premier encaissement
3. Un adhérent paie 10 000 FCFA au lieu de 5 000 : annulation partielle
4. Consultation et échographie dans un CSI conventionné, jusqu'au paiement de la facture
5. Césarienne en urgence sans accord préalable : régularisation
6. Un établissement présente des montants au-dessus du tarif : traitement des signaux
7. Une entreprise de 40 salariés : contrat collectif et appel groupé trimestriel
8. Clôture de l'exercice et préparation de l'assemblée générale

### PARTIE 9 — Questions fréquentes (20 proposées)

1. Je n'arrive pas à me connecter après avoir changé de téléphone.
2. Pourquoi ne puis-je pas valider ma propre saisie ?
3. Un adhérent a payé mais apparaît toujours en retard.
4. Comment corriger un encaissement erroné ?
5. Pourquoi l'encaissement est-il refusé (« journée arrêtée », « exercice clôturé ») ?
6. Pourquoi les droits d'un adhérent sont-ils suspendus ?
7. Que signifie le délai de grâce ?
8. Pourquoi un établissement ne peut-il pas déclarer de soins ?
9. Que faire d'un signal anti-fraude ?
10. Une facture est « validée » mais pas « payée » : est-ce normal ?
11. Pourquoi le trésorier ne voit-il pas le détail médical ?
12. Comment ajouter un ayant droit ?
13. Comment imprimer les cartes de membre ?
14. Comment changer un adhérent de formule ?
15. L'application peut-elle envoyer des SMS ?
16. Les adhérents peuvent-ils payer en ligne ?
17. Pourquoi certains boutons sont-ils absents de mon écran ?
18. Que se passe-t-il si l'abonnement de la mutuelle est suspendu ?
19. Comment exporter les données pour la tutelle ?
20. Que voit la fédération de nos données ?

### PARTIE 10 — Check-lists

- 10.1 Première prise en main (administrateur)
- 10.2 Ouverture de la journée (guichet, prestations)
- 10.3 Fin de journée : arrêté de caisse, reçus
- 10.4 Contrôles mensuels : retards, signaux, factures, postage, rapports
- 10.5 Contrôles annuels : budget, clôture, revue des droits, documents officiels
- 10.6 Gestion des erreurs (qui corrige quoi)
- 10.7 Sécurité du compte
- 10.8 Départ d'un membre du personnel

### PARTIE 11 — Glossaire

Une soixantaine de termes :

- **mutualistes** : adhérent, ayant droit, souscription, formule, garantie, carence, ticket modérateur, plafond, tiers payant, accord préalable, dérogation, délai de grâce, droit d'adhésion ;
- **financiers** : échéance, encaissement, extourne, opération diverse, arrêté de caisse, balance, grand livre, report à nouveau, SYSCOHADA, sinistralité, taux de recouvrement ;
- **numériques** : double authentification, mot de passe provisoire, jeton, export CSV, application installable.

### Annexes

- A. Tableau complet rôles × écrans (extrait de l'application)
- B. Messages d'erreur et leur solution (relevés dans l'application)
- C. Contacts et assistance — **à fournir par ARAILD**
- D. Historique des versions de l'application couvertes

---

## 5. Fiche-type à valider : niveau de détail proposé

Ce modèle sera appliqué à chaque fonctionnalité de la Partie 4. **Merci de valider ce niveau de détail.**

> ### C2 — Encaisser une cotisation au guichet
>
> **1. Objectif**
> Enregistrer une somme remise par un adhérent (espèces, banque ou Mobile Money) et lui remettre un reçu.
>
> **2. Profils autorisés**
> Trésorier-comptable, Gestionnaire des cotisations.
>
> **3. Prérequis**
> - L'adhérent a une souscription **validée** (sinon il n'a pas d'échéancier).
> - La date choisie n'est pas dans un exercice clôturé ni dans une journée arrêtée.
> - Pour la banque ou le Mobile Money : vous avez la référence de l'opération.
>
> **4. Chemin**
> Menu **Cotisations** → rechercher l'adhérent → son **Relevé de cotisations**.
> Autre chemin : **Adhérents** → fiche de l'adhérent → lien **Cotisations : relevé et encaissement**.
>
> ![Relevé de cotisations, données fictives](captures/mutuelle-cotisations-releve.png)
> *Capture réelle, données fictives de la Mutuelle Test.*
>
> **5. Procédure**
> 1. Dans le cadre **Encaisser**, lisez le **reste à payer sur l'échéancier**.
> 2. Saisissez le **Montant** reçu.
> 3. Vérifiez la **Date** : celle du jour par défaut.
> 4. Choisissez le **Mode** : Espèces, Banque (virement, dépôt) ou Mobile Money.
> 5. Si le mode est Banque ou Mobile Money, saisissez la **Référence**.
> 6. Cliquez sur **Enregistrer l'encaissement**.
>
> ![Cadre Encaisser](captures/mutuelle-cotisations-encaisser.png)
>
> **6. Informations à renseigner**
>
> | Champ | Obligatoire | Règle |
> |---|---|---|
> | Montant | Oui | Supérieur à zéro et au plus égal au reste à payer |
> | Date | Oui | Pas dans le futur |
> | Mode | Oui | Espèces, Banque, Mobile Money |
> | Référence | Si banque ou Mobile Money | 60 caractères au plus |
>
> **7. Résultat attendu**
> - Message : « Encaissement ENC-… enregistré : … sur n échéance(s). Reçu disponible ; mouvement de trésorerie créé. »
> - La somme est répartie sur les échéances impayées, **la plus ancienne d'abord**. Un acompte est possible.
> - Un reçu numéroté est disponible dans la liste **Encaissements**.
> - Une entrée de trésorerie est créée.
>
> **8. Contrôles**
> - Le cadre « En retard » a diminué du montant encaissé.
> - Le reçu porte le bon adhérent, le bon montant et le bon mode ; sur le relevé, l'encaissement indique « encaissé par » suivi de votre nom.
> - En fin de journée, le total des reçus correspond à la caisse.
>
> **9. Erreurs fréquentes (messages exacts de l'application)**
>
> | Message | Cause |
> |---|---|
> | « Le montant dépasse le reste à payer (…). » | Montant trop élevé |
> | « La date d'encaissement ne peut pas être dans le futur. » | Date erronée |
> | « La journée du … est arrêtée (arrêté de caisse) : choisissez une autre date. » | Caisse déjà arrêtée |
> | « L'exercice … est clôturé : choisissez une date dans un exercice ouvert. » | Exercice clos |
> | « Aucune échéance à régler pour cet adhérent. Actualisez les échéanciers pour encaisser une période à venir. » | Tout est réglé |
> | « Indiquez la référence (n° de transaction ou de bordereau). » | Référence manquante |
>
> **10. Solutions et recommandations**
> - **Montant saisi en trop après enregistrement** : ne ressaisissez pas. Demandez une **annulation partielle** (fiche C5) ; une autre personne la valide.
> - **Paiement d'une période à venir** : faites actualiser les échéanciers (bouton réservé à l'administrateur, au trésorier et au gestionnaire des cotisations).
> - **Bon à savoir** : MX-CONNECT ne détient aucun fonds. Il enregistre l'argent reçu par la mutuelle.
>
> **11. Fiches liées**
> C4 Reçus et relevés · C5 Annuler un encaissement · E1 Trésorerie · E2 Poster la trésorerie.

---

## 6. Décisions à prendre avant la rédaction

1. **Format des livrables**. Je recommande :
   - un document Word (.docx) **modifiable**, avec sommaire automatique, en-têtes, pieds de page et pagination ;
   - le PDF A4 tiré de ce document ;
   - les deux produits automatiquement à partir d'un texte source unique conservé dans le dépôt, pour que chaque nouvelle version de l'application mette les guides à jour facilement.
2. **Version de référence**. Je recommande de documenter la version 2027.01.11 **et de l'installer en production avant les formations**. Pouvez-vous confirmer la version installée sur m.araild.com ?
3. **Contacts et assistance** : adresse e-mail, téléphone, WhatsApp, horaires du support. Rien ne sera inventé.
4. **FENAMUSCAM** : la mention « Avec l'appui technique de FENAMUSCAM » est-elle validée par FENAMUSCAM pour une diffusion publique ? Faut-il son logo ?
5. **Portail adhérent (« Mon adhésion »)** : je recommande une partie dédiée dans le guide MUTUELLE (ce que l'agent remet à l'adhérent) et un chapitre dans le guide COMMUNITY (ce que l'adhérent fait). D'accord ?
6. **Découpage du guide MUTUELLE** : un seul document de 220 à 280 pages, ou 4 livrets imprimables (A. Mise en service, B–C Adhérents et cotisations, D Prestations, E–H Finances, pilotage, gouvernance) ?
7. **Langue** : français seulement pour la version 1.0 (recommandé), traductions plus tard.
8. **Préalables PARTNERS et COMMUNITY** : le contrat de partenariat, la grille de commissions et les conditions d'utilisation sont encore des modèles « À COMPLÉTER ». Le guide les présentera comme tels, sauf si ARAILD les publie avant.

---

## 7. Suite proposée

| Étape | Contenu | Livrable |
|---|---|---|
| **Maintenant** | Validation de cet audit, du plan et de la fiche-type | Vos réponses au § 6 |
| Lot 1 | Guide MUTUELLE, Parties 1 à 3 + Chapitre A + gabarit de mise en page (couverture, styles) | DOCX + PDF à relire |
| Lot 2 | Chapitres B, C, D | DOCX + PDF |
| Lot 3 | Chapitres E à H + Parties 5 et 6 | DOCX + PDF |
| Lot 4 | Parties 7 à 11 + annexes + relecture de cohérence avec l'application | Guide MUTUELLE 1.0 |
| Ensuite | PROVIDER, FEDERATION, ENTREPRISE, COMMUNITY, PARTNERS, puis documents 7 à 11 | Un guide à la fois, chacun validé |

Aucune modification de l'application n'a été faite pour cet audit.
