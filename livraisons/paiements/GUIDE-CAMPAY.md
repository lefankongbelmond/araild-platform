# CamPay sur MX-CONNECT : guide de mise en service (VERSION 2026.12.31)

CamPay est le service de paiement Mobile Money (MTN Mobile Money, Orange Money) utilisé par MX-CONNECT au Cameroun.

## Ce qui passe par CamPay

L'argent arrive sur le **compte CamPay d'ARAILD**. Les ventes concernées sont :
- les **factures d'abonnement** des mutuelles ;
- les **boosters** du réseau social (publications sponsorisées).

Les **versements aux partenaires** partent du même compte CamPay.

Les **cotisations des adhérents ne passent jamais par CamPay ni par la plateforme**. Elles restent encaissées par chaque mutuelle.

CamPay ne traite que le **franc CFA CEMAC (XAF)**. Une facture ou un booster dans une autre devise se règle comme avant, hors de la plateforme.

## 1. Préparer le compte CamPay

1. Ouvrir un compte sur https://www.campay.net, puis enregistrer une **application**.
2. Dans l'application, relever deux identifiants : l'**App username** et l'**App password**.
   - Ne pas utiliser le « jeton permanent ».
   - Ces identifiants ne doivent jamais être envoyés par e-mail ni par WhatsApp.
3. Dans l'application CamPay, déclarer l'adresse de notification (« Webhook ») indiquée sur la page **Paiements CamPay** de MX-CONNECT :
   `https://m.araild.com/paiements/campay/notification`

## 2. Régler MX-CONNECT

Aller dans **Administration du réseau → Commercial → Paiements CamPay**. Seul le super-administrateur peut modifier ces réglages.

1. Choisir le **mode** :
   - **Démo** : environnement de test CamPay ;
   - **Production** : argent réel.
2. Saisir l'App username et l'App password, puis cliquer sur **Enregistrer**.
   - Ils sont enregistrés **chiffrés** avec la clé du site (APP_KEY).
   - Ils ne sont jamais réaffichés.
   - Si la clé du site change, il faut les saisir à nouveau.
3. Cliquer sur **Tester la connexion**. Le solde du compte CamPay s'affiche (MTN, Orange). Aucun argent ne bouge.
4. Cocher les **usages** à ouvrir :
   - factures d'abonnement ;
   - boosters ;
   - versements aux partenaires.

   Rien n'apparaît pour les utilisateurs tant qu'un usage n'est pas coché.

## 3. Comment un paiement est confirmé

1. Le payeur saisit son numéro.
2. CamPay envoie une demande de confirmation sur son téléphone, et le payeur saisit son code secret Mobile Money.
3. La page attend la confirmation, puis se met à jour toute seule.

MX-CONNECT ne croit **jamais** le navigateur ni la notification à eux seuls. L'état est toujours **relu auprès de CamPay**. Le paiement n'est accepté que si :
- le montant est identique ;
- la devise est XAF ;
- la référence est la bonne.

L'effet du paiement (facture payée, booster payé, versement effectué) n'est appliqué **qu'une seule fois**.

Une tâche planifiée relit les paiements en attente **toutes les 5 minutes**, via le cron par URL. Cela couvre le cas où la notification de CamPay se perdrait.

Un paiement resté sans réponse plus de 2 heures est marqué « Expiré ». S'il est confirmé plus tard, il est quand même appliqué. Le bouton **Relire** permet de forcer une vérification.

## 4. Les trois usages

### Facture d'abonnement
- **Où** : dans la mutuelle, **Paramètres → Abonnement MX-CONNECT**.
- **Qui** : l'administrateur ou le trésorier.
- Le bouton **Payer par Mobile Money** apparaît pour chaque facture à régler en XAF.
- Une fois payée, la facture passe « Payée » et l'abonnement « En retard » est rétabli.
- Le paiement reste possible même si l'abonnement est suspendu (consultation seule).

### Booster (publication sponsorisée)
- **Où** : dans le compte annonceur `/annonceur`, bouton **Payer avec CamPay**.
- Une fois payé, le booster porte la référence `CamPay CP-…`.
- Il **reste à valider** par l'administration du réseau, qui vérifie la publication puis active la campagne.
- Une campagne payée puis refusée porte la mention « remboursement à organiser ». Ce remboursement se fait hors plateforme : il n'existe pas d'API de remboursement.

### Versement à un partenaire
1. Le **responsable du partenariat** indique son numéro de versement dans son espace (**Programme partenaire**). L'équipe MX-CONNECT ne peut pas saisir ce numéro elle-même : c'est une protection contre le détournement.
2. Dans **Commercial → Partenaires**, une personne demande le versement en indiquant le montant (en XAF, d'après le contrat) et son objet.
3. Une **autre** personne (super-administrateur ou administrateur ARAILD) clique sur **Valider et envoyer**. L'argent part du compte CamPay d'ARAILD.
4. Le versement passe « Versé » dès que CamPay confirme. Le partenaire le voit dans son espace.

## 5. Suivi

La page **Paiements CamPay** liste toutes les transactions (encaissements et versements). Pour chacune, on y voit :
- son état ;
- la référence CamPay ;
- l'opérateur ;
- l'auteur ;
- la date d'application.

Les numéros de téléphone y sont masqués.

## 6. Avant de passer en production

1. Faire en mode **Démo** un essai complet de chaque usage, avec de petits montants.
2. Passer en mode **Production** et saisir les identifiants de l'application de production, s'ils sont différents.
3. Faire un premier paiement réel d'un petit montant, puis vérifier qu'il apparaît « Réussi » et que la facture est « Payée ».
