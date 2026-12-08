# MX-CONNECT — Audit technique et plan d'évolution vers l'écosystème des sept produits

*Rapport de diagnostic (phase 1 du prompt directeur). 6 décembre 2026. Code audité : `production/mxconnect`, commit `ddc18c2` (VERSION 2026.12.03). Aucune ligne de code n'a été modifiée pour cet audit.*

---

## 0. Conclusions en une page

1. **MX-CONNECT n'est pas à reconstruire.** Quatre des sept produits existent déjà en grande partie, sous d'autres noms :

   | Produit cible | Ce qui existe déjà | Niveau |
   |---|---|---|
   | MUTUELLE | Le back-office de chaque mutuelle | Très avancé |
   | PROVIDER | L'espace prestataire central et le portail dans chaque mutuelle | Avancé |
   | COMMUNITY | Le réseau social | Avancé |
   | ANALYTICS | Pilotage, rapports, états comptables, solvabilité, consolidation du réseau | Partiel |

2. **Deux produits n'existent qu'à l'état d'amorce :**
   - **FEDERATION** : il n'existe qu'un tableau de consolidation, réservé au super-admin ;
   - **ENTREPRISE** : une simple table « groupes d'adhérents » (entreprise, association, coopérative) rattache des adhérents à un employeur, sans espace dédié.
3. **Un produit est entièrement nouveau : PARTNERS.** Il n'existe ni code partenaire, ni prospect, ni commission.
4. **Le socle commun est solide sur l'isolement des données. Il a trois faiblesses à corriger avant les nouveaux produits :**
   - **identités séparées par espace** : il n'y a pas d'organisation « fédération » ou « entreprise », et pas de compte unique ;
   - **abonnements SaaS sans contrôle d'accès** : les modules et le plafond d'adhérents sont enregistrés mais jamais appliqués ;
   - **un seul niveau de super-admin** : on ne distingue pas ARAILD, un modérateur ou un administrateur commercial.
5. **Contraintes d'hébergement à respecter.** L'hébergement mutualisé LWS n'offre ni SSH, ni file d'attente permanente, ni génération de PDF côté serveur. Analytics, Federation et Partners doivent rester légers, avec des calculs en cache et des PDF imprimés par le navigateur, tant que la plateforme n'est pas migrée sur un VPS.
6. **Plan proposé :** sept phases, dans l'ordre du prompt. Le socle d'abord, sans refonte. Chaque phase est livrée comme les lots précédents : ZIP cumulatif, LISEZMOI, tests Pest et passage navigateur.

**Six décisions sont à prendre par vous avant de développer (§ 8).**

---

## 1. Méthode

- **Code lu dans `production/mxconnect`**, la seule base de référence ; le dossier `mx-connect/` n'est pas utilisé. Éléments relus :
  - les routes (`routes/web.php`, `routes/tenant.php`) ;
  - les 59 migrations ;
  - les modèles, contrôleurs et services ;
  - les middlewares ;
  - les sources uniques des droits (`TenantAccess`, `ProviderAccess`).
- **Statuts attribués** :
  - **EXISTING** : la fonctionnalité écrit et lit réellement en base, et un test automatisé ou un passage navigateur documenté (LISEZMOI) le vérifie ;
  - **NEEDS_IMPROVEMENT** : elle fonctionne, mais une amélioration est justifiée ;
  - **PARTIAL** : une partie seulement est en place (écran sans action, table sans écran, règle non appliquée) ;
  - **MISSING** : rien n'existe.
- **Tests de référence** : 196 tests Pest au vert (34 fichiers). Une partie s'exécute dans une vraie base de mutuelle, ou dans des tables préfixées.
- **Non vérifié** : le site en production (`m.araild.com`), qui n'est pas joignable depuis l'environnement de travail. Il reste aussi à confirmer quelles livraisons y sont réellement installées.

---

## 2. Architecture existante

### 2.1 Pile technique
| Couche | Choix en place |
|---|---|
| Serveur | Laravel 13.25, PHP 8.4, Apache |
| Base de données | MariaDB 11.8, ORM Eloquent, migrations centrales (32) + migrations par mutuelle (28) |
| Multi-organisation | stancl/tenancy 3.10 : **une base ou un jeu de tables préfixées par mutuelle**, sous-domaine `<slug>.m.araild.com` |
| Interface | Vues Blade rendues côté serveur ; CSS compilés (`mx-tenant.css`, `mx-social.css`, `mx-network.css`, `mx-app.css`, `mx-rtl.css`) ; JavaScript léger sans framework |
| Sécurité | Double authentification TOTP (Google2FA), spatie/permission dans chaque mutuelle, matrice des droits par route, journal d'audit |
| Mobile | Application Android TWA (bêta) ; applications web installables par mutuelle (PWA) ; API membre Sanctum (`/api/member`) |
| Langues | 7 langues (fr, en, pt, es, ar, sw, ha) ; étapes M1 à M4 livrées, M5 (super-admin) et M6 (documents) restantes |
| Hébergement | Mutualisé LWS : cache et sessions en fichiers, file d'attente en base, tâches planifiées appelées par URL, médias convertis en WebP |

### 2.2 Volume du code
- 116 contrôleurs, 120 modèles, 62 services, 295 vues.
- 601 routes : 287 sur le domaine central, 314 dans les mutuelles.
- 83 tables centrales et 67 tables par mutuelle.

### 2.3 Les cinq espaces actuels et leurs identités
| Espace | Adresse | Table des comptes | Garde | Rôles |
|---|---|---|---|---|
| Super-admin réseau | `/reseau` | `network_users` | `network` | 3 rôles spatie (super_admin, security_admin, moderator), règles dispersées (politiques, « gates », constantes, menu) ; **depuis le lot S1 : 6 rôles, matrice unique `NetworkAccess`** |
| Back-office d'une mutuelle | `<slug>.m.araild.com` | `users` **de la mutuelle** | `web` (tenant) | 10 rôles (`TenantAccess`), contrôle 4 yeux, double authentification obligatoire |
| Espace prestataire central | `/espace-prestataire` | `provider_accounts` + `provider_memberships` | `provider` | 9 rôles × 12 droits par établissement (`ProviderAccess`) |
| Réseau social et espace adhérent | `/fil`, `/compte/…` | `public_accounts` (+ `member_links` vers l'adhérent) | `member` | membre ; gestionnaires de pages (admin/éditeur) |
| Accueil public, App Center | `/`, `/applications` | — | — | — |

**Constat.** Une même personne peut avoir jusqu'à 4 comptes distincts : membre du réseau, personnel d'une mutuelle, prestataire, super-admin. La page `/se-connecter` oriente vers le bon espace, mais il n'existe ni compte unique ni authentification unique (SSO). L'espace prestataire, en revanche, gère déjà une personne qui travaille dans plusieurs établissements.

### 2.4 Isolement des données (point fort)
- Chaque mutuelle a ses propres tables : adhérents, cotisations, prestations, comptabilité, journal d'audit. Aucune requête d'une mutuelle ne lit les tables d'une autre (règle tenue depuis le Lot 9 et vérifiée par les tests).
- L'espace prestataire n'entre dans une mutuelle que par un jeton d'entrée à usage unique (60 s), et seulement avec une convention en place.
- Les données de santé sont réservées à la capacité `capacite.donnees-sante`, et leurs consultations sont tracées (`HealthAccessLog`).

---

## 3. Synthèse par produit

| Produit | État actuel | Fonctionnalités disponibles (vérifiées) | Éléments manquants | Actions recommandées |
|---|---|---|---|---|
| **MUTUELLE** | EXISTING, très avancé | Adhérents, ayants droit, souscriptions, catalogue de formules (garanties, plafonds, carences), cotisations (guichet, reçus, annulation 4 yeux, délai de grâce), prestations (moteur de prise en charge, accords préalables, médecin-conseil, pharmacie, dérogations), trésorerie, comptabilité SYSCOHADA complète, budget, cartes QR, portail adhérent, réclamations, antennes, équipe et rôles, paramètres en cartes | Vie institutionnelle (organes, AG, CA), gestion documentaire, rappels de cotisation par SMS, cotisations collectives, rapprochement des paiements en ligne, renouvellement guidé | **Optimisation** (phase 3) |
| **PROVIDER** | EXISTING, avancé | Compte multi-établissements et multi-mutuelles, 9 rôles, vérification des droits (QR, code, nom + date de naissance, téléphone + année), situation de couverture et estimation, déclaration de soins, accords préalables et urgences, pharmacie, bordereaux et factures, suivi des paiements, avis des mutuelles, documents d'agrément, tableau de bord | Diagnostic CIM-10, hospitalisation (entrée, sortie, séjour), résultats d'examens, ruptures de stock, réclamation sur une facture, messagerie par dossier, PWA dédiée | **Optimisation** (phase 3) |
| **FEDERATION** | PARTIAL, amorce | Consolidation super-admin (`/reseau/consolidation` : adhérents, souscriptions, cotisations, sinistralité, réserves par mutuelle et par devise) ; région et ville sur chaque mutuelle | Entité « fédération », rattachement et validation des affiliations, comptes de fédération, périmètre d'accès, missions de supervision, formations, recommandations, comparaisons, exports | **Développement** (phase 4) |
| **ENTREPRISE** | PARTIAL, amorce | Table `member_groups` (entreprise, association, coopérative) liée aux adhérents, choisie à l'inscription ; import d'adhérents par fichier | Compte entreprise, responsables RH, matricules, contrat collectif, part patronale et part salariale, paiement groupé, tableau de bord RH, renouvellements | **Développement** (phase 4) |
| **COMMUNITY** | EXISTING, avancé | Profils (membre, mutuelle, organisation), publications (texte, 6 photos, vidéos, réels, PDF, sondages, annonces, campagnes, activités, témoignages), réactions, commentaires, partages, mentions, abonnements, groupes, messagerie, notifications in-app et e-mail, projets à résultats, opportunités, engagement, signalements et suspensions, sponsorisation, 7 langues, application Android | Événements et webinaires structurés (date, inscription), questions-réponses, anti-spam explicite (limites de publication), profil de prestataire, modération déléguée (rôle modérateur), annonces officielles réservées | **Amélioration** (phase 5) |
| **ANALYTICS** | PARTIAL | Pilotage par mutuelle (adhésions, recouvrement, sinistralité, évolution mensuelle, export Excel), rapports d'activité, états comptables, solvabilité et indicateurs actuariels, registre des risques, qualité des données, signaux anti-fraude, consolidation du réseau | Espace dédié multi-niveaux (mutuelle → fédération → plateforme), comparaisons entre mutuelles, prévisions, cartes géographiques, rapports programmés, tableaux croisés, gestion des accès par périmètre | **Développement** (phase 5), en réutilisant les services existants |
| **PARTNERS** | MISSING | — (la base existe : abonnements SaaS et factures `billing_invoices` avec date de paiement) | Tout : partenaires, contrats, codes et liens de parrainage, prospects, attribution, commissions, portefeuille, paiements, campagnes | **Développement** (phase 6) |

---

## 4. Inventaire détaillé

### 4.1 MX-CONNECT MUTUELLE
| Domaine | Fonctionnalité | Statut | Commentaire |
|---|---|---|---|
| Administration | Création de la mutuelle (tables créées automatiquement), suspension motivée, réactivation, fiche réseau | EXISTING | Lot 9 |
| | Profil institutionnel, langue, coordonnées (« Identité et langue ») | EXISTING | M3a |
| | Organes dirigeants, AG, conseil d'administration, mandats | MISSING | À créer : tables propres à chaque mutuelle, sans toucher à l'existant |
| | Gestion documentaire (statuts, PV, agrément) | MISSING | Le dispositif de PDF contrôlé (Lot 5) est réutilisable |
| | Antennes et sections | EXISTING | `AntennaController` ; la région n'est pas stockée par adhérent |
| Adhérents | Enregistrement, numéro automatique, import, ayants droit | EXISTING | |
| | Carte numérique à QR signé, impression 10 par A4 | EXISTING | |
| | Suspension (délai de grâce), radiation (`revoked`), sortie (`left`) | EXISTING | |
| | Renouvellement guidé (fin de période, relance) | PARTIAL | Les échéanciers sont glissants ; il manque un écran « renouvellements à venir » |
| | Historique des adhésions | EXISTING | Historique des souscriptions et des changements de formule |
| Cotisations | Individuelles et familiales (base × bénéficiaires) | EXISTING | |
| | Collectives (payées par un employeur) | MISSING | Prévu avec ENTREPRISE |
| | Échéances, retards, encaissement, reçus, annulation 4 yeux | EXISTING | Lots 13 et 14 |
| | Rappels | PARTIAL | Rappel par e-mail (`ContributionReminder`) et export CSV pour SMS ; aucun envoi SMS réel (pas de fournisseur) |
| | Paiement en ligne et rapprochement | PARTIAL | Ledger central, webhooks et pilote **de démonstration seulement** ; aucun agrégateur réel ; masqué à l'écran |
| Prestations | Déclaration, accord préalable, validation et rejet motivés, part mutuelle, ticket modérateur, remboursements | EXISTING | Moteur de prise en charge (L1–L3) |
| Finances | Trésorerie, arrêté de caisse, budget, comptabilité SYSCOHADA, états, clôture d'exercice | EXISTING | Lots 11–12 |
| Conventions | Prestataires conventionnés, convention, tarifs, réseau par garantie, plafonds, exclusions, taux | EXISTING | |

### 4.2 MX-CONNECT PROVIDER
| Domaine | Fonctionnalité | Statut | Commentaire |
|---|---|---|---|
| Profil | Établissement, agrément, spécialités, GPS, horaires, coordonnées bancaires chiffrées, personnel et droits, documents | EXISTING | Phase 2 du portail V2 |
| Droits | QR, code, nom + date de naissance, téléphone + année, statut, cotisations, plafonds, taux, ayants droit | EXISTING | Phase 3 |
| Prise en charge | Déclaration des soins, actes, prescriptions (pharmacie), urgences, accords préalables | EXISTING | |
| | Diagnostic CIM-10 | MISSING | Donnée de santé sensible : décision n° 5 (§ 8) |
| | Hospitalisation (dates d'entrée et de sortie, séjour) | PARTIAL | Il existe une catégorie de soins, mais pas de suivi de séjour |
| | Références et contre-références, suivi des soins | MISSING | |
| Facturation | Bordereaux, tiers payant, validation et rejet ligne par ligne, paiement, historique, export | EXISTING | Phase 5 |
| | Réclamation du prestataire sur un rejet | MISSING | Aujourd'hui, la seule voie est de corriger et renvoyer |
| Contrôle | Doublons, dépassement de tarif, plafonds, signaux anti-fraude, journal d'audit | EXISTING | |
| Pharmacie et labo | Médicaments couverts, ordonnances, délivrances, double facturation | EXISTING | L3 |
| | Examens de laboratoire et résultats téléversés | MISSING | Donnée de santé : accès restreint obligatoire |
| | Ruptures de stock | MISSING | |
| Mobile | Interface utilisable sur téléphone ; application installable par mutuelle | PARTIAL | Il n'existe pas encore d'application « PROVIDER » installable pour l'espace central |
| Communication | Avis des mutuelles ; messagerie par dossier | PARTIAL | Avis livrés (phase 6, partie 1) ; messagerie à faire |

### 4.3 MX-CONNECT FEDERATION
| Fonctionnalité | Statut | Commentaire |
|---|---|---|
| Tableau consolidé (adhérents, cotisations, sinistralité, réserves, par devise) | PARTIAL | Existe pour le super-admin seulement (`ConsolidationService`, cache) |
| Entité fédération, mutuelles affiliées, validation | MISSING | |
| Comptes et rôles de fédération, périmètre d'accès | MISSING | La fédération ne doit voir que ses mutuelles et, par défaut, des **agrégats** (décision n° 1) |
| Filtres région, département, commune, période, indicateur | PARTIAL | La région et la ville existent sur `mutuals` ; département et commune n'existent pas |
| Missions de supervision, recommandations, formations, évaluation | MISSING | |
| Exports PDF et Excel | PARTIAL | Excel sans bibliothèque (`SimpleXlsx`) et impression navigateur réutilisables |

### 4.4 MX-CONNECT ENTREPRISE
| Fonctionnalité | Statut | Commentaire |
|---|---|---|
| Rattacher un adhérent à une entreprise, association ou coopérative | PARTIAL | `member_groups`, sans écran de gestion |
| Compte entreprise, responsables RH, utilisateurs | MISSING | |
| Travailleurs : import Excel, matricule, affectation, ayants droit | PARTIAL | L'import d'adhérents existe dans la mutuelle ; il n'y a ni matricule ni espace employeur |
| Contrat collectif, part patronale et part salariale | MISSING | Prévu dans le modèle de souscription existant (décision n° 2) |
| Paiement groupé, échéanciers, factures, reçus | MISSING | L'encaissement multi-échéances existe déjà, à étendre à un payeur collectif |
| Tableau de bord RH | MISSING | Aucune donnée médicale ne doit y figurer : statut de couverture et cotisations seulement |

### 4.5 MX-CONNECT COMMUNITY
| Fonctionnalité | Statut | Commentaire |
|---|---|---|
| Profils membre, mutuelle, organisation | EXISTING | |
| Profil de prestataire | MISSING | L'établissement existe dans l'espace prestataire ; il n'a pas encore de page publique |
| Publications : texte, photos, vidéos, documents, annonces, campagnes, témoignages, sondages | EXISTING | |
| Commentaires, réactions, partages, abonnements, groupes | EXISTING | |
| Messagerie, notifications, invitations | EXISTING | |
| Événements, webinaires, formations | PARTIAL | Il existe un type de publication « activité », mais ni date, ni lieu, ni inscription |
| Questions-réponses, information sur les droits | PARTIAL | Le portail adhérent couvre les droits individuels ; il n'y a pas de FAQ communautaire |
| Modération, signalement, suspension | EXISTING | Réalisée par le super-admin ; aucun rôle de modérateur distinct |
| Anti-spam | NEEDS_IMPROVEMENT | Il y a des limiteurs de requêtes, mais pas de quotas de publication ni de filtre de liens |
| Confidentialité, aucune donnée médicale | EXISTING | Règle tenue et testée |

### 4.6 MX-CONNECT ANALYTICS
| Fonctionnalité | Statut | Commentaire |
|---|---|---|
| Indicateurs mutualistes : adhérents, bénéficiaires, recouvrement, cotisations attendues et encaissées | EXISTING | Pilotage (L5), par mutuelle |
| Taux de renouvellement et de fidélisation | MISSING | Calculable à partir des souscriptions existantes |
| Recettes, dépenses, trésorerie, ratio prestations/cotisations, coût moyen | EXISTING | Pilotage, états, solvabilité |
| Prévisions financières | PARTIAL | `ActuarialService` produit des indicateurs, mais aucune projection |
| Indicateurs sanitaires : prises en charge, catégories, prestataires, taux de rejet, délais | EXISTING | Pilotage, rapports, tableau de bord prestataire |
| Comparaison entre mutuelles, classements | PARTIAL | Consolidation du super-admin, sans comparaison guidée |
| Alertes, anomalies | EXISTING | Signaux anti-fraude, alertes, qualité des données, registre des risques |
| Cartes géographiques | MISSING | Il faut des données géographiques (régions, départements) ; décision n° 6 |
| Rapports mensuels et annuels, personnalisés | PARTIAL | Rapports par période ; pas d'envoi programmé |
| Accès par rôle et par périmètre | PARTIAL | Par rôle dans la mutuelle oui ; par périmètre fédération ou plateforme non |

### 4.7 MX-CONNECT PARTNERS
Tout est **MISSING**. Deux appuis existants :
- `billing_subscriptions` et `billing_invoices`, avec statut `paid` et `paid_on`, qui donnent la base « montant réellement encaissé » ;
- `demo_requests`, la demande de démonstration depuis l'accueil, qui pourra porter un code partenaire.

---

## 5. Socle transversal

| Sujet | Statut | Constat | Recommandation |
|---|---|---|---|
| Comptes et identité | NEEDS_IMPROVEMENT | 4 tables de comptes ; pas de compte unique | **Ne pas fusionner les tables** (risque élevé, données en production). Ajouter un lien de comptes et un **sélecteur « Mes espaces »**. L'authentification unique (SSO) entre sous-domaines viendra plus tard (étudiée à l'App Center, non mise en place). |
| Organisations | PARTIAL | Seules les mutuelles et les établissements de soins sont des organisations | Ajouter des **organisations centrales typées** : fédération, entreprise, partenaire. Elles sont distinctes des mutuelles (tenants) et ne contiennent jamais de données d'adhérents. |
| Rôles du super-admin | ~~NEEDS_IMPROVEMENT~~ **EXISTING (lot S1, 2026-12-06)** | *Correction après relecture du code : 3 rôles existaient, mais leurs règles étaient dispersées dans six mécanismes et aucun écran ne gérait l'équipe ; un modérateur arrivait sur une page refusée après sa connexion.* | Ajouter des rôles réseau : super-admin, administrateur ARAILD, modérateur communautaire, administrateur commercial (PARTNERS), lecteur des statistiques. Même logique que `TenantAccess` (une règle par route, test de couverture). |
| Rôles demandés | PARTIAL | Existent : admin et agents de mutuelle, comptable (trésorier-comptable), prestataires (médecin, infirmier, caissier…), médecin-conseil, adhérent | À créer : administrateur de fédération, responsable d'entreprise, responsable RH, partenaire commercial, agent commercial, modérateur |
| Abonnements SaaS | PARTIAL | Plans, souscriptions et factures existent. **La liste `features` et `max_members` sont enregistrés mais jamais appliqués.** Une seule souscription par mutuelle. | Catalogue des **produits et modules**, droits d'accès contrôlés par l'abonnement actif, offres Starter, Professional, Business, Enterprise. **En cas de suspension : lecture seule et export garantis**, comme demandé. |
| Sécurité | EXISTING | Double authentification pour tout le personnel ; droits par route ; contrôle 4 yeux ; CSRF ; limiteurs nommés ; CSP ; téléchargements de PDF en bac à sable ; données bancaires chiffrées ; sauvegardes par mutuelle | Étendre la même rigueur aux nouveaux espaces ; tests de cloisonnement entre organisations |
| API | PARTIAL | API adhérent (Sanctum) seulement ; pas de documentation publique | API documentée (OpenAPI), par jetons et par organisation, en phase 7 |
| Paiements en ligne | PARTIAL | Abstraction `PaymentDriver` + ledger + webhooks ; **pilote de démonstration seulement**, lié en dur ; route protégée par une configuration active absente en production | Garder masqué. Brancher un agrégateur réel seulement avec un contrat (MTN, Orange ou agrégateur agréé). |
| SMS, WhatsApp | MISSING | Export CSV seulement | Abstraction d'envoi prête ; fournisseur à choisir (contrat) |
| Interopérabilité santé et CSU | MISSING | Statut CSU distinct prévu dans les documents, non codé | Seulement sous convention (MINSANTE) ; ne rien simuler |

---

## 6. Risques techniques

| # | Risque | Gravité | Parade |
|---|---|---|---|
| 1 | **Régression sur un existant très riche** (601 routes, 196 tests) | Élevée | Développement additif seulement ; nouvelles tables plutôt que modification ; tests de non-régression à chaque livraison ; ZIP cumulatif avec possibilité de revenir au ZIP précédent |
| 2 | **Confusion des identités** si l'on fusionne les comptes | Élevée | Pas de fusion ; liens explicites entre comptes, confirmés par la personne |
| 3 | **Fuite entre organisations** : une fédération ou une entreprise lisant des données nominatives ou médicales | Élevée | Agrégats par défaut ; lecture dans chaque mutuelle par `$mutual->run()` avec filtre strict ; tests de cloisonnement ; aucune donnée médicale hors des rôles habilités |
| 4 | **Performance sur l'hébergement mutualisé** : consolidation qui parcourt toutes les mutuelles | Moyenne | Résumés mensuels mis en cache (tâche planifiée par URL), calcul incrémental ; migration VPS recommandée au-delà d'environ 30 mutuelles actives (à mesurer) |
| 5 | **Commissions incorrectes** (doubles attributions, remboursements) | Moyenne | Commission calculée seulement sur une facture `paid` ; contre-passation en cas de remboursement ; attribution unique (premier code valide, verrouillée) ; validation administrative |
| 6 | **Exigences légales** : données de santé (CIM-10, résultats d'examens), loi n° 2024/017, contrats de partenariat, fiscalité des commissions | Moyenne | Décisions n° 3 et 5 ; mentions et consentements ; avis juridique avant activation |
| 7 | **Dérive de périmètre** : sept produits en parallèle | Moyenne | Phases séquentielles et validation entre chaque phase |
| 8 | **Production non confirmée** : écart possible entre le dépôt et le site | Moyenne | Vérifier `VERSION` sur le site avant la phase 2 |
| 9 | **Traduction** : les nouveaux écrans doivent naître multilingues | Faible | Règles M1–M4 (catalogue, test de couverture) appliquées dès la création |

---

## 7. Plan d'intervention

Le plan suit l'ordre du prompt directeur. Chaque lot se livre comme d'habitude : ZIP cumulatif, LISEZMOI, tests Pest, passage navigateur à 320, 768 et 1366 px, en français, en anglais et en arabe.

| Phase | Contenu | Lots indicatifs | Livrables clés |
|---|---|---|---|
| **1. Audit et sécurisation** | Le présent rapport ; contrôle de la version en production ; sauvegarde ; suite de non-régression | 0 (fait) | Ce document, la cartographie, la liste des décisions |
| **2. Socle** | (a) Rôles du super-admin et matrice `NetworkAccess` ; (b) organisations centrales typées (fédération, entreprise, partenaire) et appartenances ; (c) **catalogue des produits et modules**, abonnements multi-produits, contrôle d'accès, lecture seule en cas de suspension ; (d) sélecteur « Mes espaces » et page d'accueil par produit, au design actuel ; (e) fin du multilingue M5 (super-admin) | 3 à 4 | Schéma des rôles et permissions, plan de migration (100 % additif), tests de cloisonnement |
| **3. MUTUELLE et PROVIDER** | Vie institutionnelle et documents ; renouvellements à venir ; réclamation sur facture ; messagerie par dossier ; hospitalisation et séjour ; examens de laboratoire (si la décision n° 5 l'autorise) ; ruptures de stock ; application installable PROVIDER | 3 à 4 | Écrans, tests et guides mis à jour |
| **4. FEDERATION et ENTREPRISE** | Fédération : affiliations, tableau consolidé agrégé, comparaisons, missions et recommandations, exports. Entreprise : compte, RH, matricules, contrat collectif dans la mutuelle choisie, parts patronale et salariale, paiement groupé hors plateforme, tableau RH | 4 à 5 | Deux nouveaux espaces, documentation utilisateur |
| **5. COMMUNITY et ANALYTICS** | Événements et webinaires avec inscription ; FAQ ; profil prestataire ; rôle de modérateur ; anti-spam. Espace Analytics multi-niveaux réutilisant `PilotageService`, `ConsolidationService` et `ActuarialService` : renouvellement, fidélisation, comparaisons, prévisions simples et expliquées, rapports programmés, cartes (si la décision n° 6 l'autorise) | 3 à 4 | |
| **6. PARTNERS** | Inscription et validation, contrats, codes, liens et QR, suivi des visites et des démonstrations, prospects (CRM simple), attribution, grille de commissions configurable (calcul sur encaissé hors taxes, 12 mois de récurrence, annulation en cas de remboursement), portefeuille, paiements **enregistrés** (référence MTN, Orange ou virement), campagnes **sur les ventes seulement** | 3 | Module, contrat type à faire valider juridiquement |
| **7. Intégration et tests globaux** | Interconnexions, API documentée (OpenAPI), tests de sécurité, de cloisonnement, de performance (jeu de données volumineux), de facturation et de permissions ; guide de déploiement ; rapport final | 2 | Rapport final de validation |

**Critère de passage d'une phase à l'autre** : les 10 règles du § 21 du prompt directeur, et aucune anomalie critique sur l'existant.

---

## 8. Décisions à prendre avant de développer

1. **Périmètre d'une fédération.** Recommandation : une fédération (par exemple FENAMUSCAM) voit les **agrégats** de ses mutuelles affiliées (effectifs, cotisations, ratios), **jamais les données nominatives ni médicales**, sauf accord écrit d'une mutuelle et pour un usage précis (mission de supervision).
2. **Modèle ENTREPRISE.** Recommandation :
   - l'entreprise a un **compte central** ;
   - son contrat collectif et ses travailleurs sont enregistrés **dans la mutuelle choisie**, en prolongeant `member_groups` et les souscriptions : aucun adhérent n'est dupliqué ;
   - l'espace RH lit seulement le statut de couverture et les cotisations ;
   - les paiements restent hors plateforme.
3. **Rémunération des partenaires.** Recommandation :
   - commissions calculées sur les **abonnements MX-CONNECT payés à ARAILD** (factures `paid`, hors taxes, moins les remboursements) ;
   - versements effectués par ARAILD hors plateforme, puis enregistrés avec leur référence ;
   - pas de bonus de recrutement : bonus de campagne seulement sur les ventes ;
   - à confirmer : la grille du prompt, la durée de 12 mois et le traitement fiscal.
4. **Comptes.** Recommandation : garder les comptes séparés par espace, avec un **sélecteur « Mes espaces »** et des liens de comptes confirmés ; pas de fusion ; authentification unique (SSO) étudiée en phase 7.
5. **Données médicales du portail prestataire** (diagnostic CIM-10, résultats d'examens). Recommandation : seulement si la mutuelle l'active, accès réservé au médecin-conseil et au soignant auteur, consultations tracées ; avis juridique préalable (loi n° 2024/017).
6. **Géographie et offres.** Il faut fournir :
   - la liste officielle des régions, départements et communes (pour les filtres et les cartes) ;
   - la composition et les prix des offres Starter, Professional, Business et Enterprise, ou la règle « sur devis ».

**Autres points à préciser** : le rôle exact de FENAMUSCAM (appui technique, premier client fédération, relecteur ?) ; l'ordre entre la fin du multilingue (M5 super-admin, M6 documents) et le socle (recommandé : M5 dans la phase 2, M6 avant la phase 6) ; l'éventuelle migration vers un VPS.

---

## 8 bis. Suivi des lots

| Lot | Contenu | État |
|---|---|---|
| Phase 1 | Audit et plan (ce document) | Fait (06/12/2026) |
| Phase 2 · S1 | Rôles et droits du super-admin : matrice `NetworkAccess`, 6 rôles, « Équipe du réseau », mot de passe provisoire, page d'arrivée par rôle, double authentification pour tous | Fait (VERSION 2026.12.06, `LISEZMOI-20261206.md`) |
| Phase 2 · S2 | Organisations centrales typées (fédération, entreprise, partenaire), fiche et historique ; affiliation d'une mutuelle à une fédération, effective seulement avec l'accord de la mutuelle (Paramètres → Affiliations) | Fait (VERSION 2026.12.07, `LISEZMOI-20261207.md`). Reste pour plus tard : comptes de personnes rattachés à une organisation (avec S4), ce que la fédération consulte (phase 4) |
| Phase 2 · S3 | Catalogue des 7 produits et des 7 modules de MUTUELLE (`ProductCatalog`), modules et gamme par plan, contrôle d'accès dans la mutuelle (module non inclus = consultation seule), abonnement suspendu ou résilié = consultation seule avec exports garantis, plafond d'adhérents appliqué, page « Abonnement » de la mutuelle | Fait (VERSION 2026.12.08, `LISEZMOI-20261208.md`). Reste : offres des autres produits (phases 4 à 6), contenu des gammes à fixer par le fondateur |
| Phase 2 · S4 | Sélecteur « Mes espaces » (`/mes-espaces`, liens confirmés entre le compte personnel et les espaces réseau, prestataire et personnel de mutuelle ; aucun accès partagé), espaces présentés par produit ; multilingue M5 (super-admin, accueil, App Center, « Mes espaces ») | Fait (VERSION 2026.12.09, `LISEZMOI-20261209.md`). **Phase 2 (socle) terminée.** Reste : authentification unique (phase 7), guides d'installation du script App Center à traduire |
| Phase 3 · P1 | Messagerie par dossier et réclamation sur facture entre l'établissement et la mutuelle (fils par facture, décision motivée de la mutuelle, avis sans contenu) | Fait (VERSION 2026.12.10, `LISEZMOI-20261210.md`) |
| Phase 3 · P2 | Vie institutionnelle (organes, mandats et échéances, réunions avec quorum et procès-verbal PDF) et documents officiels versionnés (statuts, règlement intérieur, agrément, rapports) dans le back-office de la mutuelle | Fait (VERSION 2026.12.11, `LISEZMOI-20261211.md`) |
| Phase 3 · P3 | Renouvellements à venir : échéances de la période par adhérent avec date de suspension (délai de grâce), souscriptions qui se terminent, changements de catégorie d'âge, formules en fin de commercialisation ; rappels dans l'application tracés (une fois par échéance) et export CSV pour les relances | Fait (VERSION 2026.12.12, `LISEZMOI-20261212.md`). Reste : taux de renouvellement et de fidélisation (phase 5, ANALYTICS), relances SMS (fournisseur à choisir) |
| Phase 3 · P4 | Hospitalisation et séjour : séjours ouverts par l'établissement (entrée, sortie, hospitalisation complète ou de jour, urgence), soins rattachés, plafond « par séjour » réellement appliqué (ancien calcul) et nouvelle portée « par séjour » du moteur, fiche mutuelle avec signal de chevauchement, sans aucun diagnostic | Fait (VERSION 2026.12.13, `LISEZMOI-20261213.md`). Reste : nombre de journées prises en charge par séjour, lien avec l'accord préalable, CIM-10 (décision n° 5) |
| Phase 3 · P5 | Ruptures de stock déclarées par les établissements (début, retour prévu, fin), vue de la mutuelle par médicament avec la part des pharmacies conventionnées touchées, signal « délivré pendant une rupture déclarée » | Fait (VERSION 2026.12.14, `LISEZMOI-20261214.md`). Reste : déclaration unique pour toutes les mutuelles depuis l'espace central, ruptures visibles dans le portail adhérent |
| Phase 3 · P6 | Application installable PROVIDER : MX-CONNECT PRO (espace prestataire central, portée `/espace-prestataire`, à côté de MX-CONNECT SOCIAL), page d'installation, carte et statistiques dans l'App Center, page hors ligne sans aucune donnée | Fait (VERSION 2026.12.15, `LISEZMOI-20261215.md`). **Phase 3 terminée**, sauf les examens de laboratoire (décision n° 5 en attente) |
| Phase 4 · F1 | Espace organisation (fédérations et entreprises) : comptes, double authentification, rôles, équipe, premier accès par le super-admin, mutuelles affiliées | Fait (VERSION 2026.12.16, `LISEZMOI-20261216.md`) |
| Phase 4 · F2 | Indicateurs du réseau de la fédération : chiffres agrégés calculés dans chaque mutuelle (mêmes définitions que son pilotage), seuil de confidentialité de 10 adhérents, montants par devise, évolution mensuelle, export Excel/CSV | Fait (VERSION 2026.12.17, `LISEZMOI-20261217.md`) ; recommandations du § 8 ter appliquées par défaut |
| Phase 4 · F3 | Missions de supervision : ouverture auprès d'une mutuelle affiliée, échanges et PDF, recommandations suivies (en cours, réalisée, levée, rouverte, retirée), clôture avec conclusions ; la mutuelle répond depuis son back-office | Fait (VERSION 2026.12.18, `LISEZMOI-20261218.md`) |
| Phase 4 · E1 | Contrat collectif dans la mutuelle : partenariat entreprise ↔ mutuelle (accord de la mutuelle), formule, part patronale en %, salariés = adhérents existants avec matricule (un par un ou import CSV), répartition et export | Fait (VERSION 2026.12.19, `LISEZMOI-20261219.md`) ; part patronale en % appliquée par défaut |
| Phase 4 · E2a | Espace RH de l'entreprise : contrats et salariés lus dans chaque mutuelle partenaire, statut de couverture sans motif, répartition des cotisations, demandes d'ajout/retrait appliquées ou refusées par la mutuelle | Fait (VERSION 2026.12.20, `LISEZMOI-20261220.md`) ; E2b (appel groupé, paiements enregistrés par la mutuelle) à suivre |
| Phase 4 · E2b | Appel de cotisation groupé à l'employeur (cotisation entière ou part patronale, période ≤ 12 mois, échéances jamais appelées deux fois) ; versements de l'employeur enregistrés par la mutuelle et répartis en encaissements ordinaires (reçus, trésorerie, annulation « 4 yeux ») ; lecture et export par l'entreprise | Fait (VERSION 2026.12.21, `LISEZMOI-20261221.md`) |
| Phase 4 · E3 | Tableau de bord RH de l'entreprise : salariés couverts / suspendus / non couverts, entrées et sorties, demandes, parts de cotisation, appels de l'année (appelé, réglé, reste, retard) par devise et par mois, par mutuelle ; export Excel/CSV ; aucune donnée de santé — **phase 4 terminée** | Fait (VERSION 2026.12.22, `LISEZMOI-20261222.md`) |
| Phase 5 · C1 | Inscription aux événements des mutuelles : format, places, clôture, lien réservé aux inscrits, confirmation et rappel la veille (application + e-mail si accepté), agenda .ics, « Mes inscriptions », liste des inscrits et export pour la mutuelle | Fait (VERSION 2026.12.23, `LISEZMOI-20261223.md`) ; découpage de la phase 5 au § 8 quater |
| Phase 5 · C2 | Questions fréquentes publiques des mutuelles : rédaction au back-office (thèmes, ordre, publication, confirmation « sans donnée personnelle ni médicale »), onglet sur la page de la mutuelle, recherche dans le centre d'aide | Fait (VERSION 2026.12.24, `LISEZMOI-20261224.md`) |
| Phase 5 · C3a | Annuaire public des établissements de soins (`/etablissements`) : publication au choix de l'établissement (actif et reconnu), recherche sans accent, fiche publique, mutuelles conventionnées (convention en place, mutuelle non suspendue), cadre sur la page de la mutuelle ; rien de bancaire, de personnel ni de patient | Fait (VERSION 2026.12.25, `LISEZMOI-20261225.md`) ; C3b (modération déléguée, anti-spam) à suivre |
| Phase 5 · C3b | Journal de modération (toute décision : qui, quoi, motif), modération déléguée aux mutuelles (signalements de leurs publications, groupes et commentaires : masquer seulement, sans le nom de la personne qui signale), anti-spam réglable (publications / 24 h, commentaires / heure, liens des comptes récents retenus puis publiés ou refusés avec motif) | Fait (VERSION 2026.12.26, `LISEZMOI-20261226.md`) ; C3 terminé. Suite : A1 |
| Phase 5 · A1 | Renouvellement et fidélisation dans le pilotage de la mutuelle (`/pilotage/fidelisation`) : fondé sur les paiements datés (hors annulés et droit d'adhésion), comparaison à date égale avec l'année précédente, mois par mois, fidélité, par formule, liste des non-renouvelés, définitions à l'écran, Excel | Fait (VERSION 2026.12.27, `LISEZMOI-20261227.md`). Suite : A2 |
| Phase 5 · A2 | Statistiques du réseau (`/reseau/statistiques`, rôles S/A/SEC/AN) : 4 taux comparables (renouvellement, recouvrement, évolution des cotisants, sinistralité) calculés dans chaque mutuelle avec ses définitions, seuil 10 adhérents couverts, médiane/quartiles (≥ 4 mutuelles), positions et points d'attention, encaissements par devise, estimations expliquées (année en cours), Excel | Fait (VERSION 2026.12.28, `LISEZMOI-20261228.md`). Suite : A3 |
| Phase 5 · A3 | Rapports mensuels par e-mail : abonnement personnel (pilotage de la mutuelle, indicateurs de fédération, tableau RH d'entreprise), totaux seulement, envoi idempotent par la tâche planifiée seulement si l'e-mail est configuré, droits revérifiés, essai réel | Fait (VERSION 2026.12.29, `LISEZMOI-20261229.md`). **Phase 5 terminée** (sauf cartes, décision n° 6). Suite : phase 6 (PARTNERS) |
| Phase 6 · PA1 | Programme partenaire : page publique et candidature, acceptation par l'équipe MX-CONNECT (organisation partenaire + premier accès + code), refus motivé, espace partenaire (code, lien, QR, visites, demandes de démo attribuées sans identité), attribution visible côté super-admin | Fait (VERSION 2026.12.30, `LISEZMOI-20261230.md`). Suite : PA2 (contrat et prospects) |
| Paiements · CamPay | Mobile Money (MTN, Orange) par CamPay pour les ventes d'ARAILD : factures d'abonnement des mutuelles, boosters du réseau social, versements aux partenaires (4 yeux, numéro fixé par le partenaire) ; état toujours relu auprès de CamPay, effet appliqué une seule fois ; XAF seulement ; cotisations des adhérents jamais concernées | Fait sur demande du fondateur (VERSION 2026.12.31, `LISEZMOI-20261231.md`, `livraisons/paiements/GUIDE-CAMPAY.md`). Non testé contre le vrai CamPay (à faire en mode Démo) |
| Phase 6 · PA2 | Contrat de partenariat versionné (modèle à valider juridiquement, publication refusée tant qu'il reste « À COMPLÉTER »), acceptation par le responsable ; prospects (coordonnées seulement avec consentement) ; rattachement exclusif et daté d'une mutuelle cliente | Fait (VERSION 2027.01.01, `LISEZMOI-20270101.md`) |
| Phase 6 · PA3 | Grille de commissions (aucun taux par défaut), commission par facture d'abonnement payée, facture annulée répercutée, validation puis paiement enregistré par deux personnes différentes, portefeuille par devise, preuve possible par un versement CamPay | Fait (VERSION 2027.01.01) |
| Phase 6 · PA4 | Campagnes à bonus sur les ventes payées (jamais sur le recrutement), clôture après la fin ; relevé mensuel du partenaire (écran, Excel, CSV) | Fait (VERSION 2027.01.01). **Phase 6 terminée.** Suite : phase 7 (intégration) |
| Phase 7 · I1 | API des organisations par jetons (lecture seule, portées par type, révocables), description OpenAPI 3.1, page développeurs | Fait (VERSION 2027.01.02, `LISEZMOI-20270102.md`). Suite : I2 (tests globaux et rapport final) |
| Phase 7 · I2 | Tests d'ensemble (compilation de toutes les vues, routes, tâches planifiées, icônes des menus), cloisonnement des 4 espaces et des API, revue de sécurité (en-têtes, CSRF, limiteur de connexion PAR espace — défaut corrigé), balayage navigateur de tous les espaces (184 pages), mesure de charge 10 000 adhérents, guide de déploiement, rapport final | Fait (VERSION 2027.01.06, `LISEZMOI-20270106.md`, `RAPPORT-FINAL-ECOSYSTEME.md`, `GUIDE-DEPLOIEMENT.md`). **Écosystème des 7 produits terminé** (restent les décisions n° 5 et n° 6) |

Décisions appliquées par défaut au lancement de la phase 2 (« continuer » du 06/12/2026) : les recommandations du § 8. Elles restent modifiables tant que les lots concernés ne sont pas livrés.

---

## 8 ter. Phase 4 (FÉDÉRATION et ENTREPRISE) : diagnostic et découpage (15/12/2026)

**Point de départ.** Ce qui existe déjà, issu de la phase 2 :

- les organisations typées (fédération, entreprise, partenaire), créées par le super-admin ;
- l'affiliation d'une mutuelle à une fédération, effective seulement avec l'accord de la mutuelle ;
- la consolidation du super-admin (`ConsolidationService`, par devise) ;
- le rattachement d'un adhérent à un groupe (`member_groups`) ;
- l'import d'adhérents et l'encaissement multi-échéances au guichet.

**Ce qui manque à tout :** les fédérations et les entreprises n'ont **aucun compte** ni aucun espace. C'est le premier lot.

**Décisions appliquées par défaut** (recommandations du § 8, validées par « continuer ») :

- n° 1 : la fédération ne voit que des **agrégats**, jamais de donnée nominative ni médicale ;
- n° 2 : le contrat collectif et les travailleurs sont enregistrés **dans la mutuelle choisie**, sans dupliquer les adhérents ;
- n° 4 : comptes séparés par espace, reliés par « Mes espaces », sans SSO.

**Découpage proposé**

| Lot | Contenu | Données visibles |
|---|---|---|
| **F1** | **Espace organisation** `/espace-organisation`, commun aux fédérations et aux entreprises : comptes propres (garde `org`), double authentification obligatoire, mot de passe provisoire, rôles par type d'organisation, équipe gérée par l'administrateur de l'organisation, premier accès créé par le super-admin, lien « Mes espaces ». Fédération : liste de ses mutuelles affiliées | Nom et état des affiliations seulement |
| **F2** | **Tableau de bord de la fédération** : agrégats par mutuelle affiliée active et totaux par devise (adhérents, souscriptions, cotisations encaissées, prestations prises en charge, sinistralité), filtres région, ville et année, comparaisons, export Excel ; **seuil de confidentialité** (aucun chiffre pour une mutuelle de moins de 10 adhérents) | Agrégats, jamais nominatif ni médical |
| **F3** | **Missions de supervision et recommandations** : la fédération ouvre une mission auprès d'une mutuelle affiliée ; échanges et pièces ; recommandations suivies jusqu'à la clôture ; la mutuelle répond depuis son back-office | Ce que la mutuelle choisit de transmettre |
| **E1** | **Contrat collectif dans la mutuelle** : un employeur (organisation centrale) est relié à une mutuelle qui l'accepte ; contrat collectif (formule, part patronale en %, échéancier) ; matricule et rattachement des travailleurs (adhérents existants ou importés) | Dans la mutuelle seulement |
| **E2** | **Espace RH** : liste des travailleurs couverts et statut de couverture (ouvert ou suspendu, sans motif médical), demandes d'ajout et de retrait appliquées par la mutuelle, appel de cotisation groupé ; paiement **enregistré par la mutuelle** (hors plateforme) | Statut de couverture et cotisations |
| **E3** | **Tableau de bord RH** et exports : effectifs couverts, cotisations appelées, payées et dues, échéances | Agrégats de l'entreprise |

**À confirmer par le fondateur** (sans bloquer F1) :

1. Le **rôle exact de FENAMUSCAM** : premier client fédération, relecteur, ou appui technique seulement.
2. Pour F2 : la fédération voit-elle **les chiffres de chaque mutuelle** (recommandé, puisque la mutuelle a accepté l'affiliation), ou **seulement les totaux** ? Et le seuil de 10 adhérents convient-il ?
3. Pour E1 : la **part patronale** se règle-t-elle en pourcentage de la cotisation (recommandé), ou en montant fixe par travailleur ?

## 8 quater. Phase 5 (COMMUNITY et ANALYTICS) : diagnostic et découpage (23/12/2026)

**Point de départ (relu dans le code).**

- COMMUNITY : le réseau social est complet (publications, réactions, commentaires, groupes, messagerie, signalements, sponsorisation, 7 langues). Les mutuelles publient déjà des **événements** (type « evenement », date et lieu) visibles sur `/evenements`, mais **sans inscription**. Le centre d'aide `/aide` est une FAQ fixe de la plateforme. Le rôle `moderator` existe dans le super-admin (lot S1). Les limiteurs existent (10 publications et 30 commentaires par minute) ; pas de quota journalier ni de règle sur les liens des comptes récents. L'établissement de soins n'a pas de page publique.
- ANALYTICS : `PilotageService` (par mutuelle), `ConsolidationService` et `ActuarialService` (super-admin), indicateurs de la fédération (F2) et tableau RH (E3). Manquent : taux de renouvellement et de fidélisation, comparaison guidée entre mutuelles, projections simples, rapports envoyés automatiquement. Les cartes restent bloquées par la décision n° 6 (aucune donnée géographique fiable au-delà de la région et de la ville).

**Découpage proposé**

| Lot | Contenu | Garde-fous |
|---|---|---|
| **C1** | **Inscription aux événements** : la mutuelle ouvre les inscriptions (format sur place / en ligne / mixte, places, clôture, fin) ; le membre s'inscrit ou se désinscrit, reçoit une confirmation et un rappel la veille, ajoute l'événement à son agenda (.ics) ; lien de connexion réservé aux inscrits ; « Mes inscriptions » ; liste des inscrits pour la mutuelle | Nom des inscrits seulement ; aucun paiement ; aucune donnée médicale |
| **C2** | **Questions fréquentes des mutuelles** : FAQ publique par page de mutuelle (droits, cotisations, démarches), gérée au back-office ; recherche dans le centre d'aide | Réponses générales, jamais individuelles ni médicales |
| **C3** | **Page publique des établissements de soins** (identité, horaires, mutuelles conventionnées) ; **modération déléguée** (file des signalements pour le rôle modérateur) ; **anti-spam** (quota journalier, liens retenus pour les comptes récents) | Rien de médical ; décisions de modération tracées |
| **A1** | **Renouvellement et fidélisation** dans le pilotage de la mutuelle, comparaison avec l'année précédente | Définitions écrites à l'écran |
| **A2** | **Analytics du réseau** (super-admin, rôle analyste) : comparaison guidée entre mutuelles (seuil de 10 adhérents), tendances et projection simple expliquée | Projection présentée comme une estimation, jamais comme un chiffre réel |
| **A3** | **Rapports programmés** : envoi mensuel par e-mail du pilotage (mutuelle) et des indicateurs (fédération, entreprise) | Seulement si l'e-mail est configuré ; aucun envoi simulé |

## 8 quinquies. Phase 6 (PARTNERS) : diagnostic et découpage (30/12/2026)

**Point de départ (relu dans le code).**

- Une organisation de type « partenaire » peut déjà être créée par le super-admin (lot S2), mais elle n'a **aucun espace** : l'espace organisation n'accepte que les fédérations et les entreprises, et le super-admin ne peut pas y donner d'accès.
- La base de la rémunération existe : abonnements des mutuelles et factures `billing_invoices`. Une facture est `paid` avec `paid_on`, ou `void`. Elle n'a **pas de part de taxe distincte** et il n'existe **pas de remboursement** : une facture payée puis annulée (`void`) tiendra lieu de remboursement.
- La demande de démonstration de l'accueil (`demo_requests`) a déjà un consentement et un piège à robots ; elle ne porte aucune origine.
- Le rôle réseau « administrateur commercial » existe (lot S1). Aucune grille, aucun taux et aucun contrat de partenariat n'est enregistré : **aucun taux ne sera inventé**.

**Découpage proposé.** La décision n° 3 n'a pas de réponse : sa recommandation s'applique (commissions sur les abonnements payés à ARAILD, versements hors plateforme enregistrés avec leur référence, bonus de campagne sur les ventes seulement).

| Lot | Contenu | Garde-fous |
|---|---|---|
| **PA1** | **Programme partenaire** : page publique et candidature, validation par le super-admin (création de l'organisation partenaire et de son premier accès), espace partenaire (rôles responsable et agent commercial), code de parrainage, lien et QR, visites et demandes de démonstration rattachées au code | Pas d'inscription automatique ; aucune promesse de rémunération avant contrat ; visites comptées sans adresse IP ; le partenaire ne voit ni le nom ni les coordonnées des demandeurs |
| **PA2** | **Contrat et prospects** : contrat type versionné (modèle « à faire valider juridiquement »), acceptation par le partenaire ; prospects (CRM simple, étapes) ; rattachement d'une mutuelle cliente à un partenaire par le super-admin, exclusif et daté | Le prospect accepte d'être suivi par le partenaire, sinon son identité reste masquée ; un seul partenaire par mutuelle |
| **PA3** | **Commissions** : grille configurable par le super-admin (taux par offre, durée de récurrence, 12 mois par défaut) ; calcul sur les factures payées des mutuelles rattachées ; annulation si la facture est annulée ; validation « 4 yeux » ; portefeuille par devise ; paiements **enregistrés** (MTN, Orange, virement + référence) | Aucun taux par défaut : sans grille, pas de commission ; la plateforme ne verse rien ; montants par devise |
| **PA4** | **Campagnes et rapports** : bonus de campagne sur les ventes, période et objectif ; relevé mensuel du partenaire (écran, Excel) | Bonus sur les ventes payées seulement, jamais sur le recrutement de partenaires |

## 8 sexies. Phase 7 (intégration et tests globaux) : diagnostic et découpage (02/01/2027)

**Point de départ.**
- Les six phases précédentes sont livrées.
- Une seule API existe : l'API adhérent (Sanctum, sous-domaine de la mutuelle), sans documentation publique.
- Les fédérations, entreprises et partenaires n'ont aucun accès programmable.
- Les tests de couverture des droits existent par espace (mutuelle, réseau, prestataire, organisation). Il manque une campagne d'ensemble : cloisonnement entre espaces, sécurité (en-têtes, exceptions CSRF, limiteurs), performance sur un gros jeu de données, facturation, et le rapport final.

| Lot | Contenu | Garde-fous |
|---|---|---|
| **I1** | **API des organisations** : jetons par organisation (fédération, entreprise, partenaire) créés par l'administrateur de l'espace, affichés une fois, stockés en empreinte, portées par type, 30/90/365 jours, révocables (organisation et équipe MX-CONNECT) ; lecture seule ; description **OpenAPI 3.1** ; page publique `/developpeurs/api` | Mêmes services et mêmes règles que les espaces ; jamais de donnée nominative d'adhérent ni de santé ; 60 requêtes par minute et par jeton ; domaine principal seulement |
| **I2** | **Tests globaux et rapport final** : matrice de cloisonnement entre espaces et entre organisations, revue de sécurité outillée, test de charge sur un jeu de données volumineux (mutuelle à tables préfixées), facturation de bout en bout, guide de déploiement consolidé, **rapport final de validation** | Aucune donnée volumineuse laissée en base ; mesures réelles, sans extrapolation présentée comme mesure |

## 9. Ce qui ne sera pas fait sans conditions préalables

- **Mobile Money, SMS, WhatsApp** : pas d'intégration sans contrat ni clés. L'abstraction est prête et rien ne sera simulé.
- **Échanges avec les systèmes publics (CSU, système d'information sanitaire)** : seulement sous convention ; l'adhésion à la mutuelle et l'enrôlement à la CSU restent deux statuts distincts.
- **Données fictives** : aucune en production ; les données de démonstration restent marquées « Exemple » ou « Démo ».
- **Refonte graphique** : aucune. Les nouveaux écrans reprennent les composants existants (barres latérales, cartes, tableaux, en-têtes, couleurs, icônes).
