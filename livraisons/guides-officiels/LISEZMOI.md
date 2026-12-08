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
| MUTUELLE — Livret 1 (FR) Prise en main et mise en service | 1.0, à relire |
| MUTUELLE — Livret 2 (FR) Adhérents et cotisations | 1.0, à relire (43 p.) |
| MUTUELLE — Livrets 3, 4 (FR) | à rédiger |
| MUTUELLE — 4 livrets (EN) | après validation du français |
| PROVIDER, FEDERATION, ENTREPRISE, COMMUNITY, PARTNERS | à rédiger, un par un |
| Guide général, comparatif, orientation, glossaire général, formation des administrateurs | à la fin |

## Constat à corriger dans l'application (relevé pendant la rédaction, non modifié)

- La page **Équipe et rôles → Rôles et droits** n'affiche pas les colonnes « Médecin-conseil » et « Gestionnaire des cotisations » (les droits sont pourtant appliqués). Le guide donne le tableau complet (section 3.5).
- Le libellé de la matrice des droits dit encore « Alertes anti-fraude » alors que le menu s'appelle « Signaux anti-fraude ».
- La périodicité des souscriptions s'affiche en anglais (« monthly ») dans Souscriptions et sur la fiche d'une souscription.
- Le champ date des formulaires suit la langue du navigateur (mm/dd/yyyy sur un navigateur anglais).
