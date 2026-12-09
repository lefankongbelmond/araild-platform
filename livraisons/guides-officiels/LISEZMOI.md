# Bibliothèque officielle des guides MX-CONNECT

## Décisions du fondateur (08/12/2026)

| N° | Décision |
|---|---|
| 1 | Format : Word modifiable + PDF A4, fabriqués à partir d'un texte source unique (Markdown) conservé ici |
| 2 | Version décrite : 2027.01.11 |
| 3 | Assistance : mxconnect@araild.com · WhatsApp +237 650 708 330 (horaires non communiqués : non indiqués) |
| 4 | Mention « Avec l'appui technique de FENAMUSCAM » validée ; logo FENAMUSCAM souhaité (fichier à fournir : `production/brand/fenamuscam-logo.png`, il remplacera automatiquement l'encadré texte de la couverture) |
| 5 | Portail adhérent : partie dans MUTUELLE (remise du code) + chapitre dans COMMUNITY (usage par l'adhérent) |
| 6 | Guide MUTUELLE en 4 livrets imprimables |
| 7 | Langues : français puis anglais (anglais fait après validation du français, pour ne pas traduire deux fois) |
| 8 | Ni le texte du contrat de partenariat ni la grille de commissions ne sont publiés dans les guides |

## Organisation

```
guides-officiels/
  00-AUDIT-FONCTIONNEL-ET-PLAN-GUIDE-MUTUELLE.{md,pdf}   audit et plan (validés)
  commun/fr/        parties communes : à propos, glossaire, contacts
  mutuelle/
    captures/       captures RÉELLES (copie locale, données fictives, secrets masqués)
    fr/livret-1.md  source du livret 1 ; matrice-roles.md tirée de TenantAccess
    fr/MX-CONNECT-MUTUELLE-Livret-1-FR.{docx,pdf}
    fr/livret-2.md … livret-4.md + matrice-livret2.md … matrice-livret4.md (extraits du tableau des droits)
    fr/MX-CONNECT-MUTUELLE-Livret-{2,3,4}-FR.{docx,pdf}
```

## Fabriquer un livret

```
python3 devtools/guides/construire-guide.py livraisons/guides-officiels/mutuelle/fr/livret-1.md \
  --sortie livraisons/guides-officiels/mutuelle/fr/MX-CONNECT-MUTUELLE-Livret-1-FR \
  --produit "MX-CONNECT MUTUELLE" --livret "Livret 1" --titre "Prise en main et mise en service" \
  --version 1.0 --date "08/12/2026"
```

Outils : pandoc, LibreOffice (soffice + module Python uno), Node + Playwright. Marqueurs du texte source : `<!-- COUVERTURE -->`, `<!-- SOMMAIRE -->`, `<!-- SAUT -->`, `<!-- INCLURE chemin -->` ; encadrés `::: {custom-style="Astuce|Attention|BonASavoir|Sante|Capture"}`.

## Avancement

| Document | État |
|---|---|
| MUTUELLE — Livret 1 (FR) Prise en main et mise en service | 1.0, à relire (64 p.) |
| MUTUELLE — Livret 2 (FR) Adhérents et cotisations | 1.0, à relire (46 p.) |
| MUTUELLE — Livret 3 (FR) Prestations et prises en charge | 1.0, à relire (48 p.) |
| MUTUELLE — Livret 4 (FR) Finances, pilotage et gouvernance | 1.0, à relire (47 p.) — guide MUTUELLE (FR) complet |
| MUTUELLE — 4 livrets (EN) | après validation du français |
| PROVIDER (FR) — guide de l'établissement de soins | 1.0, à relire (49 p.) : `provider/fr/` |
| FEDERATION (FR) — guide de la fédération | 1.0, à relire (41 p.) : `federation/fr/` |
| ENTREPRISE (FR) — guide de l'entreprise | 1.0, à relire (38 p.) : `entreprise/fr/` |
| PARTNERS (FR) — guide du partenaire | 1.0, à relire (34 p.) — sans texte de contrat, taux ni bonus (masqués sur les captures) : `partners/fr/` |
| COMMUNITY (FR) — Livret 1 « Membres et adhérents » | 1.0, à relire (63 p.) : `community/fr/` |
| COMMUNITY (FR) — Livret 2 « Pages et animation » | 1.0, à relire (47 p.) : `community/fr/` |
| Guide général de l'écosystème (présentation + comparatif + orientation) | 1.0, à relire (23 p.) : `general/fr/` |
| Glossaire général (7 produits, références numérotées) — aussi repris à la fin de chaque guide (`commun/fr/glossaire.md`) | 1.0, à relire (11 p.) : `general/fr/MX-CONNECT-Glossaire-general-FR` |
| Guide de formation des administrateurs (10 modules sur 5 jours en groupes de trois, modules complémentaires établissement/organisation/communication, questionnaire et grille) | 1.0, à relire (38 p.) : `formation/fr/MX-CONNECT-Formation-administrateurs-FR` |
| Versions anglaises | après validation des versions françaises |

## Constats relevés pendant la rédaction — corrigés dans l'application (VERSION 2027.01.14)

Tous les constats ci-dessous sont corrigés dans la VERSION 2027.01.14 (voir `livraisons/LISEZMOI-20270114.md`), sauf le format du champ date, qui suit la langue du navigateur et non l'application.

**Passages des guides à mettre à jour** à la prochaine édition (textes et, quand l'écran a changé, captures), avec la version de couverture :
- Livret 1, § 3.5 (« Bon à savoir » sur les colonnes manquantes de Rôles et droits) et guide de formation (même remarque) : à retirer ; capture de Rôles et droits à refaire.
- Livret 2, FAQ 17 (« monthly ») : à retirer.
- Livret 3, fiche D2 (« Attention » sur le calcul de quote-part et les formules du catalogue) : le calcul applique désormais le moteur (code adhérent exigé pour une formule du catalogue) ; capture de la quote-part à refaire.
- Livret 3, fiche D3 étape 3 (choix « Remboursement » ou « Tiers payant ») : le champ est retiré du formulaire.
- Livret 3, fiche D6 (« Attention » : Payer ne demande ni mode ni référence) : le paiement demande désormais le mode, la référence et la date, avec les mêmes contrôles que les factures ; capture à refaire.
- Livret 4, journal d'audit (« Bon à savoir » sur les noms techniques) et journal comptable (libellés « Encaissement · Cotisation », « Décaissement · Remboursement ») : à mettre à jour ; captures à refaire.
- Guide PROVIDER : capture « Convention et tarifs » à refaire (elle montre encore « 0 % », la date décalée et la phrase « phase 4 », corrigés).
- Guide ENTREPRISE, fiche d'un contrat : « Salariés couverts » compte désormais les seuls salariés couverts, « sur N rattachés ».

### Liste d'origine

- La page **Équipe et rôles → Rôles et droits** n'affiche pas les colonnes « Médecin-conseil » et « Gestionnaire des cotisations » (les droits sont pourtant appliqués). Le guide donne le tableau complet (section 3.5).
- Le libellé de la matrice des droits dit encore « Alertes anti-fraude » alors que le menu s'appelle « Signaux anti-fraude ».
- La périodicité des souscriptions s'affiche en anglais (« monthly ») dans Souscriptions et sur la fiche d'une souscription.
- Le champ date des formulaires suit la langue du navigateur (mm/dd/yyyy sur un navigateur anglais).
- **Calcul de quote-part** (Facturation) : il n'applique que le taux unique d'une garantie du mode simple ; pour une formule du **Catalogue des formules** (garanties par catégorie de soins), il affiche « 0 % pris en charge ». La saisie réelle des prestations, elle, applique bien le moteur de prise en charge. Le livret 3 (fiche D2) oriente vers le simulateur de la formule.
- Le champ « Remboursement / Tiers payant » du formulaire **Ajouter une prestation** est obligatoire mais n'est pas enregistré (le règlement se décide ensuite dans le cadre Règlement ou par la facture).
- Les messages de confirmation « Accepter les … lignes en attente ? » et « Enregistrer le paiement de … ? » (factures des prestataires) ne sont pas traduits.
- Le paiement d'un **remboursement** à l'adhérent (bouton Payer) n'enregistre ni mode ni référence de paiement, contrairement aux factures.
- **Journal comptable** : les libellés automatiques des écritures de trésorerie restent techniques (« Encaissement contribution », « Décaissement reimbursement », « Décaissement other »).
- **Journal d'audit** : la partie haute affiche les noms bruts (« updated », « User #1 »), la pagination est en anglais (« Showing 1 to 40 of 88 results ») et un accès à un séjour s'affiche « hospital_stay #2 ».
- **Solvabilité** : le ratio S/P s'affiche avec un point (« 15.7% ») au lieu du format français.
- **Bilan** : la note de bas de page dit « aucune écriture de clôture n'est passée par MX-CONNECT », ce qui n'est plus exact depuis la clôture d'exercice (Lot 12).
- **Espace prestataire → Mutuelles → Convention et tarifs** : une formule du Catalogue des formules s'affiche « Taux de couverture : 0 % » (même cause que le calcul de quote-part) ; la date de début de convention s'affiche un jour plus tôt (« 31/12/2025 » pour une convention du 01/01/2026 : décalage de fuseau horaire probable) ; la page annonce « Les tarifs propres à votre établissement (avec historique) arrivent avec la phase 4 », phrase à retirer (fonction non prévue dans une version datée).
- **Espace organisation → Connexion** : la présentation annonce « puis les tableaux de bord et le suivi des contrats collectifs au fil des prochaines versions », alors que ces écrans sont disponibles (indicateurs du réseau, contrats collectifs, tableau RH) : phrase à mettre à jour.
- **Espace organisation → Contrats et salariés → fiche d'un contrat** : le chiffre libellé « Salariés couverts » compte tous les salariés rattachés (9), y compris ceux en « Couverture suspendue », alors que le Tableau de bord RH affiche « 6 Salariés couverts sur 9 rattachés » : libellé à corriger (« Salariés rattachés ») ou calcul à aligner.
