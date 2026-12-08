# Guide : faire publier une mutuelle par Claude ou ChatGPT selon un planning

Version 2027.01.09 (lots N3 à N6). Pour l'administrateur ou le community manager d'une mutuelle, et — depuis le lot N4 — pour les gestionnaires d'une **page créée par un membre** (association, organisation…) : voir le § 7.

## Le principe en une phrase

L'assistant (Claude ou ChatGPT) **rédige et programme** des publications pour la page de la mutuelle. Par défaut, elles attendent dans **Réseau social → Planning éditorial**, où une personne de la mutuelle les relit, les corrige si besoin et les **valide**. MX-CONNECT les met ensuite en ligne **à l'heure prévue**.

L'assistant ne reçoit **jamais de mot de passe**. Il reçoit un **jeton** qui :
- ne sert qu'à la page de la mutuelle ;
- ne donne accès à aucune autre donnée (adhérents, cotisations, santé) ;
- peut être révoqué en un clic.

## 1. Créer le jeton (une fois)

1. Back-office de la mutuelle → **Réseau social** → **Planning éditorial**.
2. Cadre **Assistants autorisés (jetons)** :
   - donner un nom (ex. « Claude — communication ») ;
   - choisir une validité (30, 90 ou 365 jours) ;
   - laisser **Relecture obligatoire** cochée (recommandé) ;
   - cliquer sur **Créer le jeton**.
3. Copier tout de suite le jeton `mxp_…`, ainsi que les adresses affichées. **Il ne sera plus jamais affiché.** Si vous le perdez, révoquez-le et créez-en un autre.

## 2a. ChatGPT — GPT personnalisé

1. Ouvrir ChatGPT → **Explorer les GPT** → **Créer** → onglet **Configurer**.
2. Dans **Instructions**, coller par exemple :
   > Tu es le chargé de communication de la mutuelle. Tu prépares des publications courtes et chaleureuses en français pour sa page MX-CONNECT : prévention, rappels pratiques, vie de la mutuelle, événements. Jamais de donnée médicale ni de nom d'adhérent. Avant d'écrire, lis les informations de la page. Programme chaque publication avec l'action planifierPublication, à l'heure du Cameroun (+01:00).
3. **Actions** → **Créer une action** → **Importer depuis une URL** :
   `https://m.araild.com/api/page/v1/openapi.json`
4. **Authentification** → **Clé API** → type **Bearer** → coller le jeton `mxp_…`.
5. Enregistrer le GPT (visibilité « Moi uniquement » recommandée).
6. Essai : « Prépare 3 publications pour la semaine prochaine (lundi, mercredi, vendredi à 9 h) sur la prévention du paludisme. »

## 2b. Claude — connecteur MCP

Adresse du serveur : `https://m.araild.com/api/page/v1/mcp`

**Claude Desktop ou Claude Code**, avec un en-tête (méthode recommandée) :

```
claude mcp add --transport http mx-connect https://m.araild.com/api/page/v1/mcp --header "Authorization: Bearer mxp_VOTRE_JETON"
```

**claude.ai**, qui ne permet pas d'ajouter un en-tête :
- aller dans Paramètres → Connecteurs → **Ajouter un connecteur personnalisé** ;
- saisir l'adresse qui contient le jeton : `https://m.araild.com/api/page/v1/mcp/mxp_VOTRE_JETON` ;
- ⚠ cette adresse vaut un mot de passe : ne la partagez pas, et révoquez le jeton en cas de doute.

L'assistant dispose alors de 4 outils :
- `informations_page` ;
- `lister_planning` ;
- `planifier_publication` ;
- `annuler_publication`.

## 3. Publier « selon un planning » sans y penser

Pour ne pas avoir à le demander chaque semaine, utilisez la fonction de **tâches planifiées** de l'assistant, si votre abonnement la propose (tâches planifiées de Claude, ou tâches de ChatGPT). Exemple de demande :

> Chaque vendredi à 15 h, prépare les publications de la semaine suivante pour la page MX-CONNECT de la mutuelle : 3 publications (lundi, mercredi, vendredi à 9 h), en variant les thèmes (prévention, cotisations, vie de la mutuelle). Programme-les avec l'outil planifier_publication.

Le lundi matin, il suffit d'ouvrir **Planning éditorial** et de valider (ou corriger) les propositions de la semaine.

## 4. Valider, corriger, refuser

Ouvrez **Planning éditorial**, cadre **À valider** :
- **Valider** : cochez « Je confirme : aucune donnée médicale ni nom d'adhérent », puis validez. La publication sera mise en ligne à l'heure prévue.
- **Corriger** : modifiez le texte ou l'heure, puis validez.
- **Refuser** : indiquez un motif. L'assistant peut le relire avec `lister_planning` et proposer mieux.

Les publications rédigées par un assistant portent la mention discrète **« Rédigé avec l'aide de l'IA »**.

Vous pouvez aussi **programmer vous-même** une publication texte, dans le cadre « Programmer une publication ».

## 4 bis. Calendrier éditorial (lot N6)

En haut du planning, un calendrier montre le mois entier.

- **Chaque jour** porte des pastilles de couleur avec un nombre :
  - orange : à valider ;
  - bleu : programmée ;
  - vert : publiée ;
  - rouge : en échec ;
  - gris : publiée directement, hors planning.
- **Les flèches** passent au mois précédent ou suivant ; « Aujourd'hui » revient au mois en cours.
- **Cliquer sur un jour** affiche ses publications, avec leur heure et les liens « Corriger », « Modifier » ou « Voir la publication ».
- **« + Programmer ce jour »**, pour un jour qui n'est pas passé, ouvre le formulaire avec la date pré-remplie à 9 h.
- Les publications refusées ou annulées n'apparaissent pas dans le calendrier : elles restent dans l'historique.

## 5. Règles et limites

- **Texte** : 5 000 caractères au plus.
- **Photos** (depuis le lot N5) : 4 au plus par publication.
  - Une personne les ajoute dans le formulaire du planning, et peut en retirer en corrigeant.
  - Un assistant donne des **adresses https publiques** d'images (JPEG, PNG, WebP ou GIF, 5 Mo au plus) : MX-CONNECT les télécharge, avec une protection qui refuse toute adresse interne.
  - Les photos sont réduites et leurs métadonnées (dont la position GPS) retirées.
  - Elles sont **supprimées** si la publication est refusée, annulée ou en échec.
  - Jamais de patient, de soin, d'ordonnance ni de visage sans accord : c'est à vérifier avant de valider.
- **Vidéos et documents** : passez par « Nouvelle publication ».
- **Date** : au moins 5 minutes dans le futur, au plus 180 jours.
- **Volume** :
  - 10 propositions d'assistant par jour et par page ;
  - 100 publications en attente au plus ;
  - 5 jetons actifs au plus.
- **Heure de mise en ligne** : à quelques minutes près, au rythme du cron par URL (5 à 15 minutes).
- **Mutuelle suspendue** : rien n'est publié.
- **Jeton « Publication directe » (sans relecture)** : possible seulement en cochant l'engagement de responsabilité. Déconseillé.
- **Jamais de donnée médicale ni de nom d'adhérent** : c'est rappelé à l'assistant à chaque connexion, et à la personne qui valide.

### Photos proposées par l'assistant

- **ChatGPT** : champ `image_urls` (liste d'adresses https) de l'action « planifierPublication ».
- **Claude** : paramètre `images` (liste d'adresses https) de l'outil `planifier_publication`.
- **Où trouver l'adresse** : celle d'une image déjà en ligne (site de la mutuelle, banque d'images libre de droits…). Une image générée par ChatGPT n'a pas toujours une adresse publique durable : dans ce cas, ajoutez la photo vous-même en corrigeant la proposition.

## 7. Pages créées par les membres (associations, organisations…) — lot N4

Le fonctionnement est le même. Seuls l'endroit et quelques règles changent.

- **Où** : réseau social → **Mes pages** → bouton **Planning** de la page (ou onglet **Planning** dans « Gérer la page »).
- **Qui fait quoi** :
  - programmer, corriger, valider ou refuser une proposition, annuler : tout gestionnaire de la page (créateur, administrateur, éditeur) ;
  - créer ou révoquer un jeton : le créateur et les administrateurs de la page seulement.
- **Gestionnaires prévenus** : quand un assistant propose une publication, les gestionnaires reçoivent une notification (au plus une par heure et par page).
- **Responsable** : chaque publication est rattachée à la personne qui l'a programmée ou validée. Elle part à l'heure prévue **seulement si cette personne gère toujours la page**. Sinon, elle passe en « Échec », avec le motif.
- **Jeton lié à son créateur** : il cesse de fonctionner dès que cette personne n'administre plus la page.
- **Anti-spam**, avec les mêmes réglages que le reste du réseau (Super-admin → Réseau social → Réglages) :
  - au plus N publications programmées par page et par jour de publication (20 par défaut) ;
  - pas de lien dans les publications tant que le compte responsable est récent (3 jours par défaut).
- **Pages des mutuelles** : leur planning reste dans le back-office (§ 1). Le planning des membres ne s'ouvre pas pour elles.

## 6. Pour l'équipe technique

- **API REST** (jeton Bearer `mxp_…`, 30 requêtes par minute) :
  - `GET /api/page/v1/page` ;
  - `GET /api/page/v1/scheduled-posts` ;
  - `POST /api/page/v1/scheduled-posts` ;
  - `DELETE /api/page/v1/scheduled-posts/{id}` ;
  - description : `/api/page/v1/openapi.json` (OpenAPI 3.1).
- **Serveur MCP** (`/api/page/v1/mcp`) :
  - transport « Streamable HTTP » sans état, réponses JSON ;
  - méthodes `initialize`, `ping`, `tools/list`, `tools/call` ;
  - versions de protocole acceptées : 2025-11-25, 2025-06-18, 2025-03-26, 2024-11-05.
- **Publication** : tâche planifiée `social:scheduled-posts`, chaque minute. Chaque publication est réservée une seule fois.
- **Code** :
  - `App\Services\Social\EditorialService` ;
  - `App\Support\PageApi` ;
  - `Api\PageApiController` ;
  - `Tenant\EditorialController`.
- **Base de données** :
  - tables centrales `page_api_tokens` et `scheduled_posts` ;
  - colonne `social_posts.ai_assisted`.
