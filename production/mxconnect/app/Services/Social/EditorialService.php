<?php

namespace App\Services\Social;

use App\Models\Central\Mutual;
use App\Models\Central\PublicAccount;
use App\Models\Social\PageApiToken;
use App\Models\Social\Post;
use App\Models\Social\ScheduledPost;
use App\Models\Social\ScheduledPostMedia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Lot N3 : planning éditorial d'une page (mutuelle) et publication par un assistant (Claude, ChatGPT…).
 *
 * - Un assistant ne reçoit JAMAIS de mot de passe : la page crée un jeton « Publication » limité à elle seule,
 *   révocable, dont seule l'empreinte est gardée.
 * - Par défaut, ce que propose l'assistant reste « À valider » : une personne de la mutuelle relit, corrige si
 *   besoin et valide (en confirmant l'absence de donnée médicale). Un jeton peut être réglé « publication
 *   directe » par l'administrateur, en connaissance de cause.
 * - La tâche planifiée social:scheduled-posts publie à l'heure prévue (au rythme du cron par URL).
 * - Les publications d'un assistant portent la mention « Rédigé avec l'aide de l'IA ».
 *
 * Lot N4 (2027-01-07) : aussi pour les PAGES CRÉÉES PAR LES MEMBRES (associations…). Pour elles, la personne
 * responsable est un compte du réseau (gestionnaire de la page) et l'anti-spam s'applique :
 *  - au plus « spam_posts_per_day » publications programmées par page et par jour de publication ;
 *  - pas de lien tant que le compte responsable est récent (même règle que les publications des membres) ;
 *  - un jeton cesse de fonctionner si la personne qui l'a créé n'administre plus la page ;
 *  - à l'heure prévue, la publication part seulement si le responsable gère toujours la page.
 */
class EditorialService
{
    public const PREFIX = 'mxp_';
    public const MAX_TOKENS = 5;
    public const DURATIONS = [30, 90, 365];
    public const MAX_BODY = 5000;
    public const MAX_AHEAD_DAYS = 180;
    public const MIN_LEAD_MINUTES = 5;
    public const API_PER_DAY = 10;          // propositions d'un assistant par page et par jour
    public const MAX_OPEN = 100;            // publications en attente (à valider + programmées) par page
    public const MAX_IMAGES = 4;            // lot N5 : photos par publication programmée
    /** Lot N6 : statuts affichés dans le calendrier éditorial (libellés traduits à l'affichage). */
    public const CALENDAR_STATUSES = ['proposed' => 'À valider', 'approved' => 'Programmée', 'published' => 'Publiée',
        'failed' => 'Échec', 'outside' => 'Publiée hors planning'];

    public function __construct(private PostService $posts, private MediaService $media) {}

    /** Lot N5 : table des photos présente. */
    public static function mediaReady(): bool
    {
        static $ok = null;

        return $ok ??= self::ready() && Schema::connection('central')->hasTable('scheduled_post_media');
    }

    /**
     * Lot N5 : ré-encode et range les photos (WebP, sans métadonnées). $files = photos envoyées par une personne,
     * $urls = adresses https proposées par un assistant (téléchargées avec la protection anti-SSRF).
     * Tout ou rien : à la moindre photo refusée, rien n'est gardé.
     *
     * @return array<int, array{path:string,thumb_path:string,mime:string,width:int,height:int,size:int,source:string}>
     */
    public function storeImages(array $files, array $urls, int $already = 0): array
    {
        $files = array_values(array_filter($files));
        $urls = array_values(array_filter(array_map(fn ($u) => is_string($u) ? trim($u) : '', $urls), 'strlen'));
        if (! $files && ! $urls) {
            return [];
        }
        if (! self::mediaReady()) {
            throw new EditorialRefusal(__('Les photos ne sont pas encore disponibles : mise à jour en cours.'));
        }
        if ($already + count($files) + count($urls) > self::MAX_IMAGES) {
            throw new EditorialRefusal(__('Au plus :n photos par publication programmée.', ['n' => self::MAX_IMAGES]));
        }
        $stored = [];
        try {
            foreach ($files as $f) {
                $stored[] = $this->media->storeImage($f, 'social/posts') + ['source' => 'upload'];
            }
            foreach ($urls as $u) {
                $data = app(RemoteImage::class)->fetch($u);
                $info = $data ? @getimagesizefromstring($data) : false;
                $img = $info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) ? @imagecreatefromstring($data) : false;
                if (! $img) {
                    throw new EditorialRefusal(__('Photo introuvable ou non valable (adresse https publique d’une image JPEG, PNG, WebP ou GIF de 5 Mo au plus) : :url',
                        ['url' => Str::limit($u, 120)]));
                }
                $stored[] = $this->media->storeGd($img, 'social/posts/' . now()->format('Y/m') . '/' . Str::uuid(),
                    (int) config('mxconnect.social.image_max_side', 1600)) + ['source' => 'url'];
            }
        } catch (\Throwable $e) {
            foreach ($stored as $m) {
                $this->media->delete($m['path'], $m['thumb_path']);
            }
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw new EditorialRefusal((string) collect($e->errors())->flatten()->first());
            }
            throw $e;
        }

        return $stored;
    }

    /** Supprime les photos (fichiers + lignes) d'une publication qui ne sera pas publiée. */
    public function purgeMedia(ScheduledPost|int $sp): void
    {
        if (! self::mediaReady()) {
            return;
        }
        $id = $sp instanceof ScheduledPost ? $sp->id : $sp;
        foreach (ScheduledPostMedia::where('scheduled_post_id', $id)->get() as $m) {
            $this->media->delete($m->path, $m->thumb_path);
            $m->delete();
        }
    }

    private function attachMedia(int $spId, array $stored, int $from = 0): void
    {
        foreach (array_values($stored) as $i => $m) {
            ScheduledPostMedia::create(['scheduled_post_id' => $spId, 'position' => $from + $i] + $m);
        }
    }

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= Schema::connection('central')->hasTable('scheduled_posts');
    }

    /** Colonnes du lot N4 présentes (comptes responsables). */
    public static function accountsReady(): bool
    {
        static $ok = null;

        return $ok ??= self::ready() && Schema::connection('central')->hasColumn('scheduled_posts', 'account_id')
            && Schema::connection('central')->hasColumn('page_api_tokens', 'created_by_account_id');
    }

    /** Page créée par un membre (et non page d'une mutuelle gérée sur MX-CONNECT). */
    public static function isMemberPage(Mutual $page): bool
    {
        $page->loadMissing('profile');

        return (bool) $page->profile?->owner_account_id;
    }

    /** Un compte peut-il encore agir pour la page (gestionnaire, compte non suspendu) ? */
    public static function canAct(?PublicAccount $a, Mutual $page, bool $admin = false): bool
    {
        if (! $a || $a->isSuspended()) {
            return false;
        }

        return $admin ? PageService::canAdminister($a, $page) : PageService::canPublish($a, $page);
    }

    // --- Jetons ---------------------------------------------------------------------------------------

    /** @return array{0: PageApiToken, 1: string} le jeton en clair n'est rendu qu'ici, une seule fois */
    public function issueToken(Mutual $page, string $name, int $days, bool $requiresReview, string $byName, ?int $byUserId = null, ?int $byAccountId = null): array
    {
        if (! in_array($days, self::DURATIONS, true)) {
            throw new EditorialRefusal(__('Durée de validité non valable.'));
        }
        if (PageApiToken::where('mutual_id', $page->id)->whereNull('revoked_at')->where('expires_at', '>', now())->count() >= self::MAX_TOKENS) {
            throw new EditorialRefusal(__('Cinq jetons actifs au plus : révoquez-en un d’abord.'));
        }
        $plain = self::PREFIX . Str::random(40);
        $token = PageApiToken::create([
            'mutual_id' => $page->id, 'name' => Str::limit(trim($name), 120, ''), 'token_hash' => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 10), 'requires_review' => $requiresReview, 'created_by_name' => Str::limit($byName, 160, ''),
            'created_by_user_id' => $byUserId, 'expires_at' => now()->addDays($days),
        ] + (self::accountsReady() && $byAccountId ? ['created_by_account_id' => $byAccountId] : []));

        return [$token, $plain];
    }

    public function revoke(PageApiToken $token, string $byName): void
    {
        if (! $token->revoked_at) {
            $token->forceFill(['revoked_at' => now(), 'revoked_by_name' => Str::limit($byName, 160, '')])->save();
        }
    }

    /** Jeton valable d'une page active ; null sinon (la raison n'est pas donnée à l'appelant). */
    public function authenticate(?string $plain): ?PageApiToken
    {
        if (! $plain || ! str_starts_with($plain, self::PREFIX) || strlen($plain) > 80 || ! self::ready()) {
            return null;
        }
        $token = PageApiToken::where('token_hash', hash('sha256', $plain))->first();
        if (! $token || ! $token->isActive()) {
            return null;
        }
        $page = Mutual::with('profile')->find($token->mutual_id);
        if (! $page || $page->status === 'suspended') {
            return null;
        }
        // Page d'un membre : le jeton suit les droits de la personne qui l'a créé.
        if (self::isMemberPage($page) && self::accountsReady()
            && ! self::canAct(PublicAccount::find($token->created_by_account_id), $page, true)) {
            return null;
        }
        $token->increment('use_count', 1, ['last_used_at' => now()]);

        return $token;
    }

    // --- Planning --------------------------------------------------------------------------------------

    /**
     * Programme une publication. $in = ['body', 'publish_at', 'ai_assisted'?, 'visibility'?].
     * Personne (manual) → « Programmée ». Assistant (api) → « À valider », sauf jeton à publication directe.
     */
    public function schedule(Mutual $page, array $in, string $source, ?PageApiToken $token, string $byName, ?PublicAccount $actor = null, array $files = []): ScheduledPost
    {
        $body = \App\Support\SocialText::normalize(trim((string) ($in['body'] ?? '')));
        if ($body === '') {
            throw new EditorialRefusal(__('Le texte de la publication est vide.'));
        }
        if (mb_strlen($body) > self::MAX_BODY) {
            throw new EditorialRefusal(__('Le texte dépasse :max caractères.', ['max' => self::MAX_BODY]));
        }
        $at = $this->parseDate($in['publish_at'] ?? null);
        $member = self::isMemberPage($page);
        $responsible = $actor ?? ($token && self::accountsReady() ? PublicAccount::find($token->created_by_account_id) : null);
        if ($member) {
            $this->assertMemberRules($responsible, $body);
        }
        $visibility = in_array($in['visibility'] ?? 'public', ['public', 'followers'], true) ? ($in['visibility'] ?? 'public') : 'public';
        $stored = $this->storeImages($files, (array) ($in['image_urls'] ?? []));

        try {
        $sp = DB::connection('central')->transaction(function () use ($page, $body, $at, $visibility, $source, $token, $byName, $in, $member, $responsible, $stored) {
            Mutual::whereKey($page->id)->lockForUpdate()->first();   // compteurs relus sous verrou
            $open = ScheduledPost::where('mutual_id', $page->id)->whereIn('status', ['proposed', 'approved'])->count();
            if ($open >= self::MAX_OPEN) {
                throw new EditorialRefusal(__('Le planning compte déjà :n publications en attente.', ['n' => self::MAX_OPEN]));
            }
            if ($source === 'api') {
                $today = ScheduledPost::where('mutual_id', $page->id)->where('source', 'api')->where('created_at', '>=', now()->subDay())->count();
                if ($today >= self::API_PER_DAY) {
                    throw new EditorialRefusal(__('Limite atteinte : :n propositions par jour et par page.', ['n' => self::API_PER_DAY]));
                }
            }
            if ($member && ($limit = SpamGuard::setting('spam_posts_per_day')) > 0) {
                $sameDay = ScheduledPost::where('mutual_id', $page->id)->whereIn('status', ['proposed', 'approved', 'publishing', 'published'])
                    ->whereBetween('publish_at', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])->count();
                if ($sameDay >= $limit) {
                    throw new EditorialRefusal(__('Au plus :n publications programmées par jour pour une page.', ['n' => $limit]));
                }
            }
            $status = $source === 'api' && (! $token || $token->requires_review) ? 'proposed' : 'approved';

            $sp = ScheduledPost::create([
                'mutual_id' => $page->id, 'source' => $source, 'page_api_token_id' => $token?->id, 'body' => $body,
                'visibility' => $visibility, 'ai_assisted' => $source === 'api' ? (bool) ($in['ai_assisted'] ?? true) : (bool) ($in['ai_assisted'] ?? false),
                'publish_at' => $at, 'status' => $status, 'created_by_name' => Str::limit($byName, 160, ''),
            ] + (self::accountsReady() && $responsible ? ['account_id' => $responsible->id] : []));
            $this->attachMedia($sp->id, $stored);

            return $sp;
        });
        } catch (\Throwable $e) {
            foreach ($stored as $m) {
                $this->media->delete($m['path'], $m['thumb_path']);
            }
            throw $e;
        }
        if ($member && $sp->status === 'proposed') {
            $this->notifyManagers($page);
        }

        return $sp;
    }

    /** Page d'un membre : prévenir ses gestionnaires qu'une proposition attend (au plus une fois par heure). */
    private function notifyManagers(Mutual $page): void
    {
        try {
            if (! cache()->add('editorial.notify.' . $page->id, 1, 3600)) {
                return;
            }
            $n = app(NotificationService::class);
            foreach (PageService::managerIds($page->id) as $id) {
                $n->notify($id, 'page', \App\Support\Msg::of('Une publication attend votre validation pour :name', ['name' => $page->name]),
                    \App\Support\Msg::of('Un assistant a proposé une publication. Relisez-la avant sa mise en ligne.'),
                    route('social.manage.planning', $page->slug));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Règles anti-spam d'une page de membre : un responsable qui gère la page, pas de lien d'un compte récent. */
    private function assertMemberRules(?PublicAccount $responsible, string $body): void
    {
        if (! $responsible) {
            throw new EditorialRefusal(__('Aucun gestionnaire responsable pour cette page.'));
        }
        if (SpamGuard::isRecent($responsible) && \App\Support\SocialText::firstUrl($body)) {
            throw new EditorialRefusal(__('Les liens dans les publications d’une page sont possibles :n jours après la création du compte.', ['n' => SpamGuard::setting('spam_link_hold_days')]));
        }
    }

    /** Correction du texte ou de l'heure avant publication. */
    public function update(ScheduledPost $sp, array $in, ?PublicAccount $actor = null, array $files = [], array $removeIds = []): void
    {
        if (! $sp->isOpen()) {
            throw new EditorialRefusal(__('Cette publication ne peut plus être modifiée.'));
        }
        $body = \App\Support\SocialText::normalize(trim((string) ($in['body'] ?? '')));
        if ($body === '' || mb_strlen($body) > self::MAX_BODY) {
            throw new EditorialRefusal(__('Le texte doit compter de 1 à :max caractères.', ['max' => self::MAX_BODY]));
        }
        $page = Mutual::with('profile')->find($sp->mutual_id);
        if ($page && self::isMemberPage($page)) {
            $this->assertMemberRules($actor, $body);
        }
        $at = $this->parseDate($in['publish_at'] ?? null);
        $keep = self::mediaReady() ? ScheduledPostMedia::where('scheduled_post_id', $sp->id)->whereNotIn('id', array_map('intval', $removeIds))->count() : 0;
        $stored = $this->storeImages($files, [], $keep);
        $sp->forceFill(['body' => $body, 'publish_at' => $at])->save();
        if (self::mediaReady()) {
            foreach (ScheduledPostMedia::where('scheduled_post_id', $sp->id)->whereIn('id', array_map('intval', $removeIds))->get() as $m) {
                $this->media->delete($m->path, $m->thumb_path);
                $m->delete();
            }
            $this->attachMedia($sp->id, $stored, (int) ScheduledPostMedia::where('scheduled_post_id', $sp->id)->max('position') + 1);
        }
    }

    public function approve(ScheduledPost $sp, string $byName, ?PublicAccount $actor = null): void
    {
        $page = Mutual::with('profile')->find($sp->mutual_id);
        if ($page && self::isMemberPage($page)) {
            $this->assertMemberRules($actor, (string) $sp->body);
        }
        $n = ScheduledPost::whereKey($sp->id)->where('status', 'proposed')
            ->update(['status' => 'approved', 'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now()] + $this->decider($actor));
        if (! $n) {
            throw new EditorialRefusal(__('Cette proposition a déjà été traitée.'));
        }
    }

    public function reject(ScheduledPost $sp, string $byName, string $note, ?PublicAccount $actor = null): void
    {
        if (mb_strlen(trim($note)) < 5) {
            throw new EditorialRefusal(__('Indiquez le motif du refus (5 caractères au moins).'));
        }
        $n = ScheduledPost::whereKey($sp->id)->where('status', 'proposed')->update(['status' => 'rejected',
            'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now(), 'decision_note' => Str::limit(trim($note), 500, '')] + $this->decider($actor));
        if (! $n) {
            throw new EditorialRefusal(__('Cette proposition a déjà été traitée.'));
        }
        $this->purgeMedia($sp);
    }

    public function cancel(ScheduledPost $sp, string $byName, ?PublicAccount $actor = null): void
    {
        $n = ScheduledPost::whereKey($sp->id)->whereIn('status', ['proposed', 'approved'])
            ->update(['status' => 'cancelled', 'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now()] + $this->decider($actor));
        if (! $n) {
            throw new EditorialRefusal(__('Cette publication ne peut plus être annulée.'));
        }
        $this->purgeMedia($sp);
    }

    private function decider(?PublicAccount $actor): array
    {
        return $actor && self::accountsReady() ? ['decided_by_account_id' => $actor->id] : [];
    }

    /** Publie ce qui est programmé et arrivé à l'heure. Chaque ligne est réservée une seule fois. */
    public function publishDue(int $limit = 20, ?Carbon $now = null): int
    {
        if (! self::ready()) {
            return 0;
        }
        $now ??= now();
        $done = 0;
        foreach (ScheduledPost::where('status', 'approved')->where('publish_at', '<=', $now)->orderBy('publish_at')->limit($limit)->get() as $sp) {
            if (! ScheduledPost::whereKey($sp->id)->where('status', 'approved')->update(['status' => 'publishing'])) {
                continue;
            }
            try {
                $page = Mutual::with('profile')->find($sp->mutual_id);
                if (! $page || $page->status === 'suspended') {
                    throw new EditorialRefusal(__('Page suspendue ou supprimée : publication annulée.'));
                }
                $label = $sp->source === 'api' ? ($sp->decided_by_name ?: $sp->created_by_name) : $sp->created_by_name;
                $account = null;
                if (self::isMemberPage($page)) {
                    // Page d'un membre : publiée au nom de la page, sous la responsabilité d'un gestionnaire toujours en place.
                    $account = self::accountsReady() ? PublicAccount::find($sp->decided_by_account_id ?: $sp->account_id) : null;
                    if (! self::canAct($account, $page)) {
                        throw new EditorialRefusal(__('La personne responsable ne gère plus la page : publication annulée.'));
                    }
                    $label = null;
                }
                $images = self::mediaReady() ? ScheduledPostMedia::where('scheduled_post_id', $sp->id)->orderBy('position')->get()
                    ->map(fn ($m) => $m->only(['path', 'thumb_path', 'mime', 'width', 'height', 'size']))->all() : [];
                $post = $this->posts->create(['type' => 'texte', 'body' => $sp->body, 'visibility' => $sp->visibility,
                    'status' => 'published', 'stored_images' => $images], [], $account, $page, null, $label);
                if ($images) {
                    ScheduledPostMedia::where('scheduled_post_id', $sp->id)->delete();   // les fichiers appartiennent désormais à la publication
                }
                if ($sp->ai_assisted && Schema::connection('central')->hasColumn('social_posts', 'ai_assisted')) {
                    Post::whereKey($post->id)->update(['ai_assisted' => true]);
                }
                ScheduledPost::whereKey($sp->id)->update(['status' => 'published', 'post_id' => $post->id, 'error' => null]);
                $done++;
            } catch (\Throwable $e) {
                if (! $e instanceof EditorialRefusal) {
                    report($e);
                }
                ScheduledPost::whereKey($sp->id)->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 300, '')]);
                $this->purgeMedia($sp->id);
            }
        }

        return $done;
    }

    /**
     * Lot N6 (2027-01-09) : calendrier éditorial d'un mois pour une page.
     * Publications programmées (à valider, programmées, publiées, en échec) ET publications parues hors planning,
     * rangées par jour (fuseau de l'application). Les refusées et annulées n'y figurent pas.
     *
     * @return array{month: Carbon, days: array<string, array<int, array{time:string,status:string,body:string,photos:int,id:?int,post_id:?int}>>, counts: array<string,int>}
     */
    public function calendar(Mutual $page, Carbon $month): array
    {
        $from = $month->copy()->startOfMonth()->startOfDay();
        $to = $month->copy()->endOfMonth()->endOfDay();
        $days = [];
        $counts = ['proposed' => 0, 'approved' => 0, 'published' => 0, 'failed' => 0, 'outside' => 0];
        $planned = ScheduledPost::where('mutual_id', $page->id)->whereIn('status', ['proposed', 'approved', 'publishing', 'published', 'failed'])
            ->whereBetween('publish_at', [$from, $to])->orderBy('publish_at')
            ->when(self::mediaReady(), fn ($q) => $q->withCount('media'))->get();
        foreach ($planned as $sp) {
            $status = $sp->status === 'publishing' ? 'approved' : $sp->status;
            $counts[$status]++;
            $days[$sp->publish_at->toDateString()][] = ['time' => $sp->publish_at->format('H:i'), 'status' => $status,
                'body' => Str::limit((string) $sp->body, 140), 'photos' => (int) ($sp->media_count ?? 0), 'id' => $sp->id, 'post_id' => $sp->post_id];
        }
        $fromPlan = $planned->pluck('post_id')->filter()->all();
        $outside = Post::where('mutual_id', $page->id)->where('status', 'published')->whereNull('group_id')
            ->whereBetween('published_at', [$from, $to])->whereNotIn('id', $fromPlan ?: [0])
            ->orderBy('published_at')->limit(300)->get(['id', 'body', 'published_at']);
        foreach ($outside as $p) {
            $counts['outside']++;
            $days[$p->published_at->toDateString()][] = ['time' => $p->published_at->format('H:i'), 'status' => 'outside',
                'body' => Str::limit((string) $p->body, 140), 'photos' => 0, 'id' => null, 'post_id' => $p->id];
        }
        foreach ($days as &$list) {
            usort($list, fn ($a, $b) => strcmp($a['time'], $b['time']));
        }
        unset($list);
        ksort($days);

        return ['month' => $from, 'days' => $days, 'counts' => $counts];
    }

    /** Date proposée dans le formulaire quand on choisit un jour du calendrier (9 h, ou dans l'heure si 9 h est passée). */
    public static function prefillFor(?string $day): ?string
    {
        if (! $day || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
            return null;
        }
        try {
            $at = Carbon::createFromFormat('Y-m-d H:i', $day . ' 09:00', config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
        if ($at->copy()->endOfDay()->isPast() || $at->gt(now()->addDays(self::MAX_AHEAD_DAYS))) {
            return null;
        }

        return ($at->isPast() ? now()->addHour()->startOfHour() : $at)->format('Y-m-d\TH:i');
    }

    /** Mois demandé (« AAAA-MM »), borné à ± 24 mois autour d'aujourd'hui ; sinon le mois en cours. */
    public static function monthFrom(?string $value): Carbon
    {
        $now = now()->startOfMonth();
        if ($value && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            $m = Carbon::createFromFormat('Y-m-d', $value . '-01', config('app.timezone'))->startOfMonth();
            if ($m->between($now->copy()->subMonths(24), $now->copy()->addMonths(24))) {
                return $m;
            }
        }

        return $now;
    }

    /** Résumé d'une publication programmée pour l'API (jamais d'information sur les personnes). */
    public static function present(ScheduledPost $sp): array
    {
        return [
            'id' => $sp->id, 'status' => $sp->status, 'status_label' => __(ScheduledPost::STATUSES[$sp->status] ?? $sp->status),
            'publish_at' => $sp->publish_at->toIso8601String(), 'body' => $sp->body, 'visibility' => $sp->visibility,
            'ai_assisted' => $sp->ai_assisted, 'source' => $sp->source, 'decision_note' => $sp->decision_note,
            'post_url' => $sp->post_id ? rtrim((string) config('app.url'), '/') . '/publications/' . $sp->post_id : null,
            'images' => self::mediaReady() ? ScheduledPostMedia::where('scheduled_post_id', $sp->id)->orderBy('position')->get()->map(fn ($m) => $m->url())->all() : [],
            'created_at' => $sp->created_at?->toIso8601String(),
        ];
    }

    private function parseDate(mixed $value): Carbon
    {
        try {
            $at = $value instanceof Carbon ? $value : Carbon::parse((string) $value, config('app.timezone'));
        } catch (\Throwable) {
            throw new EditorialRefusal(__('Date et heure de publication non valables (format attendu : 2027-01-10T09:00:00+01:00).'));
        }
        $at = $at->copy()->setTimezone(config('app.timezone'))->startOfMinute();
        if ($at->lt(now()->addMinutes(self::MIN_LEAD_MINUTES - 1))) {
            throw new EditorialRefusal(__('La date de publication doit être au moins :n minutes dans le futur.', ['n' => self::MIN_LEAD_MINUTES]));
        }
        if ($at->gt(now()->addDays(self::MAX_AHEAD_DAYS))) {
            throw new EditorialRefusal(__('La date de publication ne peut pas dépasser :n jours.', ['n' => self::MAX_AHEAD_DAYS]));
        }

        return $at;
    }
}
