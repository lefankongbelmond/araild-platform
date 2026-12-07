<?php

namespace App\Http\Controllers\Social;

use App\Models\Social\Comment;
use App\Models\Social\Post;
use App\Models\Social\Report;
use App\Models\Social\SavedPost;
use App\Services\Social\FeedService;
use App\Services\Social\PostService;
use Illuminate\Http\Request;

/**
 * Publications des comptes grand public et interactions. Chaque action vérifie
 * côté serveur que la publication est visible pour ce compte et qu'il en a le droit.
 */
class PostController extends SocialController
{
    public function __construct(FeedService $feed, protected PostService $posts)
    {
        parent::__construct($feed);
    }

    public function show(int $post)
    {
        $post = $this->visiblePost($post);
        $repostOf = null;
        // Partage sans commentaire : la page montre la publication d'origine (et ses commentaires).
        if ($post->shared_post_id && blank($post->body) && $post->media->isEmpty()) {
            $original = Post::query()->visibleTo($this->viewer())->with(FeedService::WITH)->find($post->shared_post_id);
            if ($original && $original->visibility === 'public') {
                [$repostOf, $post] = [$post, $original];
            }
        }
        $state = $this->feed->viewerState($this->viewer(), [$post]);

        return view('social.post', ['post' => $post, 'repostOf' => $repostOf, 'state' => $state, 'followMap' => $state['follows']]);
    }

    public function store(Request $request)
    {
        $maxKb = (int) config('mxconnect.social.max_upload_kb', 6144);
        $viewer = $this->viewer();
        $data = $request->validate([
            'body'       => ['nullable', 'string', 'max:5000'],
            'visibility' => ['nullable', 'in:public'],
            'type'       => ['nullable', 'in:' . implode(',', array_keys(Post::MEMBER_TYPES))],
            'images'     => ['nullable', 'array', 'max:' . config('mxconnect.social.max_images', 6)],
            'images.*'   => ['file', 'mimes:jpeg,jpg,png,webp,gif', 'max:' . $maxKb],
            'as'         => ['nullable', 'string', 'max:80'],
            'mentions'   => ['nullable', 'array', 'max:' . \App\Services\Social\MentionService::MAX],
            'mentions.*' => ['string', 'max:80'],
            'video_upload' => ['nullable', 'uuid'],
            'reel'       => ['nullable', 'boolean'],
            'poster'     => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'video_duration' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'video_width'    => ['nullable', 'integer', 'min:1', 'max:8000'],
            'video_height'   => ['nullable', 'integer', 'min:1', 'max:8000'],
        ] + \App\Services\Social\DocumentService::rules(\App\Services\Social\DocumentService::MAX_PER_POST) + \App\Services\Social\PollService::rules(), \App\Services\Social\DocumentService::messages() + [
            'body.max'        => __('Le texte ne doit pas dépasser 5 000 caractères.'),
            'type.in'         => __('Type de publication non disponible.'),
            'images.max'      => __('Maximum :max images par publication.'),
            'images.*.mimes'  => __('Seules les images JPEG, PNG, WebP ou GIF sont acceptées.'),
            'images.*.max'    => __('Chaque image doit faire moins de :size Mo.', ['size' => round($maxKb / 1024)]),
        ]);

        // Anti-spam (lot C3b) : quota sur 24 h ; lien d'un compte récent = publication retenue.
        \App\Services\Social\SpamGuard::assertCanPost($viewer);
        $held = \App\Services\Social\SpamGuard::shouldHold($viewer, $data['body'] ?? null);

        // « Publier en tant que » : soi-même ou l'une de SES pages (vérifié côté serveur).
        $page = null;
        if (! empty($data['as']) && $data['as'] !== 'me') {
            $page = \App\Services\Social\PageService::managedBy($viewer)->where('slug', $data['as'])->with('profile')->first();
            abort_unless($page, 403, __('Vous ne gérez pas cette page.'));
        }

        // Documents PDF publics : réservés aux publications signées par une page (jamais sur un profil personnel).
        $documents = $request->file('documents', []);
        if ($documents && ! $page) {
            throw \Illuminate\Validation\ValidationException::withMessages(['documents' => __('Les documents PDF se publient au nom d’une page (choisissez « Publier en tant que »).')]);
        }
        \App\Services\Social\DocumentService::requireConsent($request);
        if (count(\App\Services\Social\PollService::options($data)) === 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['poll_options' => __('Un sondage demande au moins deux choix différents.')]);
        }

        $images = $request->file('images', []);
        $video = null;
        if (! empty($data['video_upload'])) {
            if ($images) {
                throw \Illuminate\Validation\ValidationException::withMessages(['video' => __('Publiez soit des photos, soit une vidéo.')]);
            }
            $video = app(\App\Services\Social\VideoService::class)->finalize($data['video_upload'], $viewer, $request->file('poster'), [
                'duration' => $data['video_duration'] ?? null, 'width' => $data['video_width'] ?? null, 'height' => $data['video_height'] ?? null,
            ], (bool) ($data['reel'] ?? false));
        }
        $type = $video && ! empty($data['reel']) ? 'reel' : ($data['type'] ?? 'texte');
        if ($documents && $type === 'texte') {
            $type = 'document';
        }

        try {
            $post = $this->posts->create(
                ['body' => $data['body'] ?? null, 'type' => $type, 'visibility' => 'public', 'video' => $video, 'mentions' => $data['mentions'] ?? [],
                 'status' => $held ? 'held' : 'published'],
                $images, $viewer, $page,
            );
        } catch (\Throwable $e) {
            if ($video) {
                app(\App\Services\Social\MediaService::class)->delete($video['path'], $video['thumb_path']);
            }
            throw $e;
        }
        try {
            if ($documents) {
                app(\App\Services\Social\DocumentService::class)->store($page, $documents, $data['document_titles'] ?? [], ['post_id' => $post->id], $viewer);
            }
            app(\App\Services\Social\PollService::class)->attach($post, $data);
        } catch (\Throwable $e) {
            $this->posts->delete($post->fresh(['media', 'documents']));   // rien de publié à moitié
            throw $e;
        }
        $url = $type === 'reel' ? route('social.reels', ['r' => $post->id])
            : ($page ? route('social.mutual', $page->slug) : route('social.home')) . '#post-' . $post->id;
        $msg = $type === 'reel' ? __('Votre réel est en ligne.') : __('Votre publication est en ligne.');
        if ($held) {
            \App\Services\Social\ModerationService::log(['kind' => 'system'], 'held', 'post', $post->id);
            $url = route('social.home');
            $msg = self::heldMessage();
        }

        // Envoi avec barre de progression (JavaScript) : réponse JSON, message affiché après rechargement.
        if ($request->expectsJson()) {
            session()->flash('ok', $msg);

            return response()->json(['ok' => true, 'url' => $url]);
        }

        return redirect()->to($url)->with('ok', $msg);
    }

    /** Message affiché quand une publication est retenue par l'anti-spam (lot C3b). */
    public static function heldMessage(): string
    {
        return __('Votre publication contient un lien : elle sera visible après vérification par l’équipe de modération (comptes créés depuis moins de :n jours). Vous serez prévenu.',
            ['n' => \App\Services\Social\SpamGuard::setting('spam_link_hold_days')]);
    }

    /** Début d'un envoi de vidéo par morceaux. */
    public function videoStart(Request $request, \App\Services\Social\VideoService $videos)
    {
        $data = $request->validate([
            'size' => ['required', 'integer', 'min:1'],
            'mime' => ['required', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);
        $upload = $videos->start($this->viewer(), (int) $data['size'], $data['mime'], $data['name'] ?? null);

        return response()->json(['id' => $upload->id, 'chunk' => \App\Services\Social\VideoService::chunkBytes()]);
    }

    /** Morceau suivant d'une vidéo. Renvoie le nombre d'octets reçus (reprise possible). */
    public function videoChunk(Request $request, string $upload, \App\Services\Social\VideoService $videos)
    {
        $data = $request->validate(['offset' => ['required', 'integer', 'min:0'], 'chunk' => ['required', 'file']]);
        $u = \App\Models\Social\Upload::where('id', $upload)->where('public_account_id', $this->viewer()->id)->firstOrFail();
        $received = $videos->append($u, (int) $data['offset'], $request->file('chunk'));

        return response()->json(['received' => $received, 'complete' => $received >= $u->size]);
    }

    /** Suggestions de mentions (@) : membres au profil public et pages. */
    public function mentionSearch(Request $request, \App\Services\Social\MentionService $mentions)
    {
        $q = $request->string('q')->trim()->limit(60, '')->toString();

        return response()->json(['results' => $mentions->search($q, $this->viewer())]);
    }

    public function destroy(int $post)
    {
        $post = Post::with('mutual.profile')->findOrFail($post);
        $viewer = $this->viewer();
        abort_unless($post->canManage($viewer), 403);
        $group = $post->group;
        $page = $post->mutual;
        $this->posts->delete($post);

        return match (true) {
            (bool) $group => redirect()->route('social.group', $group)->with('ok', __('Publication supprimée.')),
            (bool) $page  => redirect()->route('social.mutual', $page->slug)->with('ok', __('Publication supprimée.')),
            default       => redirect()->route('social.user', $viewer)->with('ok', __('Publication supprimée.')),
        };
    }

    public function react(Request $request, int $post)
    {
        $post = $this->visiblePost($post);
        $type = $request->string('type')->toString();
        [$mine, $total] = $this->posts->react($post, $this->viewer(), $type);

        return response()->json([
            'reaction' => $mine,
            'label'    => $mine ? Post::REACTIONS[$mine] : 'J’aime',
            'count'    => $total,
        ]);
    }

    public function save(int $post)
    {
        $post = $this->visiblePost($post);
        $viewer = $this->viewer();
        $existing = SavedPost::where('public_account_id', $viewer->id)->where('post_id', $post->id)->first();
        $existing ? $existing->delete() : SavedPost::create(['public_account_id' => $viewer->id, 'post_id' => $post->id]);

        return response()->json(['saved' => ! $existing]);
    }

    public function share(Request $request, int $post)
    {
        $post = $this->visiblePost($post);
        abort_unless($post->visibility === 'public' && (! $post->group_id || ! $post->group?->isPrivate()), 403,
            __('Seules les publications publiques peuvent être partagées.'));
        $data = $request->validate(['body' => ['nullable', 'string', 'max:1000']]);
        \App\Services\Social\SpamGuard::assertCanPost($this->viewer());
        $held = \App\Services\Social\SpamGuard::shouldHold($this->viewer(), $data['body'] ?? null);
        $shared = $this->posts->share($post, $this->viewer(), $data['body'] ?? null, $held);
        if ($held) {
            \App\Services\Social\ModerationService::log(['kind' => 'system'], 'held', 'post', $shared->id);
            if ($request->expectsJson()) {
                session()->flash('ok', self::heldMessage());

                return response()->json(['ok' => true, 'url' => route('social.home')]);
            }

            return redirect()->route('social.home')->with('ok', self::heldMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'url' => route('social.post', $shared)]);
        }

        return redirect()->route('social.post', $shared)->with('ok', __('Publication partagée.'));
    }

    public function report(Request $request, int $post)
    {
        $post = $this->visiblePost($post);
        abort_if($post->public_account_id === $this->viewer()->id && ! $post->mutual_id, 422, __('Vous ne pouvez pas signaler votre propre publication.'));

        return $this->storeReport($request, $post->id, null);
    }

    // --- Commentaires ---

    public function comment(Request $request, int $post)
    {
        $post = $this->visiblePost($post);
        $data = $request->validate([
            'body'       => ['required', 'string', 'max:2000'],
            'parent_id'  => ['nullable', 'integer'],
            'mentions'   => ['nullable', 'array', 'max:' . \App\Services\Social\MentionService::MAX],
            'mentions.*' => ['string', 'max:80'],
        ], ['body.required' => __('Le commentaire est vide.')]);
        \App\Services\Social\SpamGuard::assertCanComment($this->viewer(), $data['body']);   // anti-spam (lot C3b)

        $comment = $this->posts->comment($post, $data['body'], $this->viewer(), null, $data['parent_id'] ?? null, null, $data['mentions'] ?? []);
        $comment->load(['account', 'mutual.profile', 'replies', 'mentions.mutual']);

        if ($request->expectsJson()) {
            return response()->json([
                'html'  => view('social.partials.comment', ['c' => $comment, 'post' => $post])->render(),
                'count' => $post->fresh()->comments_count,
            ]);
        }

        return redirect()->to(route('social.post', $post) . '#comment-' . $comment->id);
    }

    public function destroyComment(int $comment)
    {
        $comment = Comment::findOrFail($comment);
        abort_unless($comment->public_account_id === $this->viewer()->id, 403);
        $postId = $comment->post_id;
        $this->posts->deleteComment($comment);

        return redirect()->to(route('social.post', $postId) . '#commentaires')->with('ok', __('Commentaire supprimé.'));
    }

    public function reportComment(Request $request, int $comment)
    {
        $comment = Comment::where('status', 'visible')->findOrFail($comment);
        $this->visiblePost($comment->post_id);
        abort_if($comment->public_account_id === $this->viewer()->id, 422, __('Vous ne pouvez pas signaler votre propre commentaire.'));

        return $this->storeReport($request, null, $comment->id);
    }

    protected function storeReport(Request $request, ?int $postId, ?int $commentId)
    {
        $data = $request->validate([
            'reason'  => ['required', 'in:' . implode(',', array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        Report::firstOrCreate(
            ['public_account_id' => $this->viewer()->id, 'post_id' => $postId, 'comment_id' => $commentId],
            ['reason' => $data['reason'], 'details' => $data['details'] ?? null],
        );

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('ok', __('Merci, votre signalement a été transmis.'));
    }

    /** Publication visible pour le visiteur, sinon 404 (ne révèle pas son existence). */
    protected function visiblePost(int $id): Post
    {
        return Post::query()->visibleTo($this->viewer())->with(FeedService::WITH)
            ->where(fn ($w) => $w->whereNull('mutual_id')->orWhereHas('mutual', fn ($m) => $m->where('status', '!=', 'suspended')))
            ->findOrFail($id);
    }
}
