# Statistiques du réseau — guide (super-admin)

Menu **Mutuelles → Statistiques du réseau** (`/reseau/statistiques`). Accès : super-administrateur, administrateur ARAILD, administrateur sécurité, analyste. Le modérateur et l'administrateur commercial n'y ont pas accès.

## Ce que montre la page
- **Mutuelles comparées** : agréées, hors démonstrations et pages de membres. La mutuelle de test est exclue, sauf si vous cochez « Inclure la mutuelle de test ».
- **Seuil de 10 adhérents couverts** : une mutuelle plus petite est comptée mais pas comparée, car ses taux varient trop. Une mutuelle illisible (base indisponible) est signalée.
- **Quatre taux comparables entre mutuelles**, quelle que soit leur devise :
  - renouvellement ;
  - recouvrement ;
  - évolution des cotisants à date égale ;
  - sinistralité.
- Ces taux reprennent **les définitions du pilotage de chaque mutuelle**, y compris celles de sa page « Renouvellement et fidélisation ».
- **Repères du réseau** : médiane et quartiles de chaque taux. Les quartiles apparaissent à partir de 4 mutuelles comparées.
- **Position de chaque mutuelle** : parmi les meilleures, au-dessus ou en dessous de la médiane, ou **point d'attention** (le quart le moins favorable du réseau). Un point d'attention est une question à poser à la mutuelle, pas un jugement.
- **Cotisations encaissées par devise** (jamais additionnées entre devises) : encaissé à date et l'an dernier à la même date.

## Estimations (année en cours seulement)
Chaque estimation porte la mention « Estimation » : ce n'est jamais un chiffre réel.

**Encaissements de l'année**
- Calcul : encaissé à date × (encaissé de l'an dernier ÷ encaissé de l'an dernier à la même date).
- Cela suppose que la fin de l'année suit le même rythme que l'an dernier.
- Pas d'estimation sans encaissement l'an dernier à la même date.
- Au niveau d'une devise, l'estimation n'est donnée que si **toutes** les mutuelles de cette devise ont un historique suffisant.

**Renouvellement au 31/12**
- Calcul : taux à date + progression constatée l'an dernier entre la même date et le 31/12.
- Le résultat est borné entre 0 et 100 %.

## Utilisation
- **Année** : l'année en cours ou l'une des deux précédentes. Une année terminée est calculée au 31/12 et n'a pas d'estimation.
- **Recalculer** : les chiffres sont gardés 5 minutes ; ce bouton refait le calcul tout de suite.
- **Exporter (Excel)** : deux feuilles, « Mutuelles » (taux, positions, montants, estimations) et « Réseau » (minimum, quartiles, médiane, maximum).
