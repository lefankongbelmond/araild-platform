<?php

namespace App\Services\Social;

use App\Models\Central\Mutual;
use App\Models\Social\Comment;
use App\Models\Social\ModerationLog;
use App\Models\Social\Post;
use App\Models\Social\Report;
use App\Support\Msg;
use Illuminate\Support\Facades\DB;

/**
 * Décisions de modération du réseau social (écosystème, phase 5, lot C3b — 2026-12-26).
 *
 * Toute décision est inscrite au journal (social_moderation_logs) : qui (équipe MX-CONNECT, mutuelle
 * ou mesure automatique), quoi, sur quel élément, pour quel signalement, avec quel motif.
 *
 * Modération déléguée : une mutuelle traite les signalements visant SES publications, celles
 * publiées dans SES groupes et les commentaires publiés sous celles-ci. Elle peut masquer le contenu ; elle ne peut ni classer un
 * signalement sans suite, ni suspendre un compte, ni voir qui a signalé. Ce qu'elle ne masque pas
 * reste dans la file de l'équipe MX-CONNECT.
 *
 * Acteur = ['kind' => network|mutual|system, 'id' => …, 'name' => …, 'mutual_id' => …].
 */
class ModerationService
{
    public function __construct(private FeedService $feed, private NotificationService $notifications) {}

    public static function log(array $actor, string $action, string $type, string|int $id, ?int $reportId = null, ?string $note = null): void
    {
        if (! SpamGuard::ready()) {
            return;
        }
        ModerationLog::create([
            'actor_kind' => $actor['kind'], 'actor_id' => isset($actor['id']) ? (string) $actor['id'] : null,
            'actor_name' => isset($actor['name']) ? mb_substr((string) $actor['name'], 0, 160) : null,
            'mutual_id' => $actor['mutual_id'] ?? null, 'action' => $action, 'target_type' => $type,
            'target_id' => (string) $id, 'report_id' => $reportId, 'note' => $note ? trim($note) : null, 'created_at' => now(),
        ]);
    }

    public static function networkActor($user): array
    {
        return ['kind' => 'network', 'id' => $user?->id, 'name' => $user?->name];
    }

    public static function mutualActor(Mutual $m, $user): array
    {
        return ['kind' => 'mutual', 'id' => $user?->id, 'name' => trim(($user?->name ?? '') . ' · ' . $m->name, ' ·'), 'mutual_id' => $m->id];
    }

    /** Masque un commentaire et clôt ses signalements ouverts. */
    public function hideComment(Comment $c, array $actor, ?int $reportId = null, ?string $note = null): void
    {
        DB::connection('central')->transaction(function () use ($c, $actor, $reportId, $note) {
            $c->update(['status' => 'hidden']);
            $c->post?->forceFill(['comments_count' => Comment::where('post_id', $c->post_id)->where('status', 'visible')->count()])->save();
            $this->close(Report::where('comment_id', $c->id), 'resolved', $actor);
            self::log($actor, 'hide', 'comment', $c->id, $reportId, $note);
        });
    }

    /** Masque une publication et clôt ses signalements ouverts (pas ceux de ses commentaires). */
    public function hidePost(Post $p, array $actor, ?int $reportId = null, ?string $note = null): void
    {
        DB::connection('central')->transaction(function () use ($p, $actor, $reportId, $note) {
            $p->update(['status' => 'hidden']);
            $this->close(Report::where('post_id', $p->id)->whereNull('comment_id'), 'resolved', $actor);
            self::log($actor, 'hide', 'post', $p->id, $reportId, $note);
        });
        if ($p->mutual_id) {
            $this->feed->refreshMutualCounters($p->mutual_id);
        }
    }

    public function close($query, string $status, array $actor): void
    {
        $query->where('status', 'open')->update(['status' => $status,
            'handled_by' => $actor['kind'] === 'network' ? $actor['id'] : null, 'handled_at' => now()]);
    }

    // --- Publications retenues (anti-spam) ---

    public function held()
    {
        return Post::where('status', 'held')->with(['account', 'mutual', 'group'])->withCount('media')->oldest();
    }

    public function approveHeld(Post $p, array $actor): void
    {
        abort_unless($p->status === 'held', 422);
        $p->update(['status' => 'published', 'published_at' => now()]);
        if ($p->mutual_id && ! $p->group_id) {
            $this->feed->refreshMutualCounters($p->mutual_id);
        }
        $p->group?->refreshCounters();
        self::log($actor, 'approve_held', 'post', $p->id);
        $this->notifyAuthor($p, Msg::of('Votre publication a été vérifiée et mise en ligne'), null, '/publications/' . $p->id);
    }

    public function rejectHeld(Post $p, array $actor, string $note): void
    {
        abort_unless($p->status === 'held', 422);
        $p->update(['status' => 'hidden']);
        self::log($actor, 'reject_held', 'post', $p->id, null, $note);
        $this->notifyAuthor($p, Msg::of('Votre publication n’a pas été mise en ligne'), Msg::of('Motif : :note', ['note' => $note]));
    }

    private function notifyAuthor(Post $p, $title, $body = null, ?string $url = null): void
    {
        $to = $p->public_account_id ?: $p->posted_by_account_id;
        if ($to) {
            $this->notifications->notify($to, 'moderation', $title, $body, $url);
        }
    }

    // --- Modération déléguée aux mutuelles ---

    /** Publications du périmètre d'une mutuelle : les siennes et celles publiées dans ses groupes. */
    public static function mutualPosts(string $mutualId)
    {
        return Post::withTrashed()->where(fn ($q) => $q->where('mutual_id', $mutualId)
            ->orWhereIn('group_id', \App\Models\Social\Group::where('mutual_id', $mutualId)->select('id')));
    }

    /** Signalements visant ces publications ou les commentaires publiés sous celles-ci. */
    public function reportsForMutual(string $mutualId, string $status = 'open')
    {
        return Report::where('status', $status)
            ->where(fn ($q) => $q->whereIn('post_id', self::mutualPosts($mutualId)->select('id'))
                ->orWhereIn('comment_id', Comment::withTrashed()->whereIn('post_id', self::mutualPosts($mutualId)->select('id'))->select('id')))
            ->with(['post.mutual', 'post.account', 'post.group', 'comment.post', 'comment.account', 'comment.mutual'])->latest();
    }

    /** La mutuelle masque l'élément d'un signalement de son périmètre (sinon 404). */
    public function hideForMutual(Report $r, Mutual $m, $user, ?string $note): void
    {
        abort_unless($r->status === 'open', 422, __('Ce signalement a déjà été traité.'));
        $actor = self::mutualActor($m, $user);
        $inScope = fn (int $postId) => self::mutualPosts($m->id)->whereKey($postId)->exists();
        if ($r->comment_id) {
            $c = Comment::findOrFail($r->comment_id);
            abort_unless($inScope($c->post_id), 404);
            $this->hideComment($c, $actor, $r->id, $note);
        } elseif ($r->post_id) {
            $p = Post::findOrFail($r->post_id);
            abort_unless($inScope($p->id), 404);
            $this->hidePost($p, $actor, $r->id, $note);
        } else {
            abort(404);
        }
    }
}
