<?php

namespace App\Services\Social;

use App\Models\Central\Mutual;
use App\Models\Social\PageApiToken;
use App\Models\Social\Post;
use App\Models\Social\ScheduledPost;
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

    public function __construct(private PostService $posts) {}

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= Schema::connection('central')->hasTable('scheduled_posts');
    }

    // --- Jetons ---------------------------------------------------------------------------------------

    /** @return array{0: PageApiToken, 1: string} le jeton en clair n'est rendu qu'ici, une seule fois */
    public function issueToken(Mutual $page, string $name, int $days, bool $requiresReview, string $byName, ?int $byUserId = null): array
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
        ]);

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
        $page = Mutual::find($token->mutual_id);
        if (! $page || $page->status === 'suspended') {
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
    public function schedule(Mutual $page, array $in, string $source, ?PageApiToken $token, string $byName): ScheduledPost
    {
        $body = \App\Support\SocialText::normalize(trim((string) ($in['body'] ?? '')));
        if ($body === '') {
            throw new EditorialRefusal(__('Le texte de la publication est vide.'));
        }
        if (mb_strlen($body) > self::MAX_BODY) {
            throw new EditorialRefusal(__('Le texte dépasse :max caractères.', ['max' => self::MAX_BODY]));
        }
        $at = $this->parseDate($in['publish_at'] ?? null);
        $visibility = in_array($in['visibility'] ?? 'public', ['public', 'followers'], true) ? ($in['visibility'] ?? 'public') : 'public';

        return DB::connection('central')->transaction(function () use ($page, $body, $at, $visibility, $source, $token, $byName, $in) {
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
            $status = $source === 'api' && (! $token || $token->requires_review) ? 'proposed' : 'approved';

            return ScheduledPost::create([
                'mutual_id' => $page->id, 'source' => $source, 'page_api_token_id' => $token?->id, 'body' => $body,
                'visibility' => $visibility, 'ai_assisted' => $source === 'api' ? (bool) ($in['ai_assisted'] ?? true) : (bool) ($in['ai_assisted'] ?? false),
                'publish_at' => $at, 'status' => $status, 'created_by_name' => Str::limit($byName, 160, ''),
            ]);
        });
    }

    /** Correction du texte ou de l'heure avant publication. */
    public function update(ScheduledPost $sp, array $in): void
    {
        if (! $sp->isOpen()) {
            throw new EditorialRefusal(__('Cette publication ne peut plus être modifiée.'));
        }
        $body = \App\Support\SocialText::normalize(trim((string) ($in['body'] ?? '')));
        if ($body === '' || mb_strlen($body) > self::MAX_BODY) {
            throw new EditorialRefusal(__('Le texte doit compter de 1 à :max caractères.', ['max' => self::MAX_BODY]));
        }
        $sp->forceFill(['body' => $body, 'publish_at' => $this->parseDate($in['publish_at'] ?? null)])->save();
    }

    public function approve(ScheduledPost $sp, string $byName): void
    {
        $n = ScheduledPost::whereKey($sp->id)->where('status', 'proposed')
            ->update(['status' => 'approved', 'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now()]);
        if (! $n) {
            throw new EditorialRefusal(__('Cette proposition a déjà été traitée.'));
        }
    }

    public function reject(ScheduledPost $sp, string $byName, string $note): void
    {
        if (mb_strlen(trim($note)) < 5) {
            throw new EditorialRefusal(__('Indiquez le motif du refus (5 caractères au moins).'));
        }
        $n = ScheduledPost::whereKey($sp->id)->where('status', 'proposed')->update(['status' => 'rejected',
            'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now(), 'decision_note' => Str::limit(trim($note), 500, '')]);
        if (! $n) {
            throw new EditorialRefusal(__('Cette proposition a déjà été traitée.'));
        }
    }

    public function cancel(ScheduledPost $sp, string $byName): void
    {
        $n = ScheduledPost::whereKey($sp->id)->whereIn('status', ['proposed', 'approved'])
            ->update(['status' => 'cancelled', 'decided_by_name' => Str::limit($byName, 160, ''), 'decided_at' => now()]);
        if (! $n) {
            throw new EditorialRefusal(__('Cette publication ne peut plus être annulée.'));
        }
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
                $post = $this->posts->create(['type' => 'texte', 'body' => $sp->body, 'visibility' => $sp->visibility, 'status' => 'published'],
                    [], null, $page, null, $label);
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
            }
        }

        return $done;
    }

    /** Résumé d'une publication programmée pour l'API (jamais d'information sur les personnes). */
    public static function present(ScheduledPost $sp): array
    {
        return [
            'id' => $sp->id, 'status' => $sp->status, 'status_label' => __(ScheduledPost::STATUSES[$sp->status] ?? $sp->status),
            'publish_at' => $sp->publish_at->toIso8601String(), 'body' => $sp->body, 'visibility' => $sp->visibility,
            'ai_assisted' => $sp->ai_assisted, 'source' => $sp->source, 'decision_note' => $sp->decision_note,
            'post_url' => $sp->post_id ? rtrim((string) config('app.url'), '/') . '/publications/' . $sp->post_id : null,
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
