<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\Mutual;
use App\Models\Social\Comment;
use App\Models\Social\ContactRequest;
use App\Models\Social\MutualProfile;
use App\Models\Social\Post;
use App\Models\Social\PostMedia;
use App\Services\Social\FeedService;
use App\Services\Social\MediaService;
use App\Services\Social\PostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Back-office de la mutuelle : sa page publique sur le réseau social, ses
 * publications et les messages reçus. Réservé aux rôles mutual_admin et
 * community_manager (vérifié côté serveur à chaque action). La mutuelle ne
 * peut agir QUE sur ses propres contenus (mutual_id = mutuelle courante).
 */
class SocialPresenceController extends Controller
{
    public const ROLES = ['mutual_admin', 'community_manager'];
    /** Types proposés aux mutuelles (« document » : publication avec PDF publics joints). */
    public const POST_TYPES = ['annonce', 'campagne', 'activite', 'evenement', 'offre', 'document', 'texte', 'lien'];

    public function __construct(private PostService $posts, private MediaService $media, private FeedService $feed) {}

    public function index(Request $request)
    {
        $mutual = $this->authorizeMutual($request);
        $status = in_array($request->get('statut'), ['published', 'draft', 'archived', 'hidden'], true) ? $request->get('statut') : null;

        $posts = Post::where('mutual_id', $mutual->id)->with('media')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw('published_at is null desc')->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $since = now()->subDays(30);
        $base = Post::where('mutual_id', $mutual->id)->where('status', 'published');
        $stats = [
            'followers'   => \App\Models\Social\Follow::where('mutual_id', $mutual->id)->count(),
            'published'   => (clone $base)->count(),
            'reactions'   => (int) (clone $base)->sum('reactions_count'),
            'comments'    => (int) (clone $base)->sum('comments_count'),
            'shares'      => (int) (clone $base)->sum('shares_count'),
            'posts_30d'   => (clone $base)->where('published_at', '>=', $since)->count(),
            'new_contact' => ContactRequest::where('mutual_id', $mutual->id)->where('status', 'new')->count(),
        ];

        return view('tenant.social.index', [
            'mutual' => $mutual, 'profile' => $mutual->profile, 'posts' => $posts, 'stats' => $stats,
            'openReports' => app(\App\Services\Social\ModerationService::class)->reportsForMutual($mutual->id)->count(),   // lot C3b
            'status' => $status, 'publicUrl' => $this->publicUrl('/mutuelles/' . $mutual->slug),
        ]);
    }

    // --- Page publique ---

    public function editProfile(Request $request)
    {
        $mutual = $this->authorizeMutual($request);

        return view('tenant.social.profile', [
            'managers' => \App\Models\Social\PageAdmin::where('mutual_id', $mutual->id)->with('account')->orderBy('created_at')->get(),
            'mutual' => $mutual,
            'profile' => $mutual->profile ?? new MutualProfile(['category' => 'mutuelle']),
            'central' => $this->publicUrl(''),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $mutual = $this->authorizeMutual($request);
        $maxKb = (int) config('mxconnect.social.max_upload_kb', 6144);
        $data = $request->validate([
            'category'      => ['required', Rule::in(array_keys(MutualProfile::CATEGORIES))],
            'tagline'       => ['nullable', 'string', 'max:180'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'mission'       => ['nullable', 'string', 'max:2000'],
            'coverage_zone' => ['nullable', 'string', 'max:255'],
            'services'      => ['nullable', 'string', 'max:1000'],
            'phone'         => ['nullable', 'string', 'max:40'],
            'email'         => ['nullable', 'email:rfc', 'max:180'],
            'alert_email'   => ['nullable', 'email:rfc', 'max:180'],
            'website'       => ['nullable', 'url:https,http', 'max:255'],
            'address'       => ['nullable', 'string', 'max:255'],
            'logo'          => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,gif', 'max:' . $maxKb],
            'cover'         => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,gif', 'max:' . $maxKb],
            'remove_logo'   => ['nullable', 'boolean'],
            'remove_cover'  => ['nullable', 'boolean'],
            'domains'       => ['nullable', 'array'],
            'domains.*'     => [Rule::in(array_keys(\App\Support\SocialDomains::ALL))],
        ]);

        $profile = MutualProfile::firstOrNew(['mutual_id' => $mutual->id]);
        $old = ['logo_path' => $profile->logo_path, 'cover_path' => $profile->cover_path];
        $profile->fill(collect($data)->except(['logo', 'cover', 'remove_logo', 'remove_cover', 'services', 'domains'])->all());
        $profile->domains = \App\Support\SocialDomains::clean($data['domains'] ?? []) ?: null;
        $profile->services = collect(preg_split('/[,;\n]+/', (string) ($data['services'] ?? '')))
            ->map(fn ($s) => trim($s))->filter()->unique()->take(20)->values()->all();

        foreach (['logo' => 512, 'cover' => 1600] as $field => $side) {
            $col = "{$field}_path";
            if ($request->hasFile($field)) {
                $img = $this->media->storeImage($request->file($field), "social/mutuals/{$mutual->id}", $side);
                $this->media->delete($img['thumb_path']);
                $profile->{$col} = $img['path'];
            } elseif ($request->boolean("remove_{$field}")) {
                $profile->{$col} = null;
            }
        }
        $profile->save();
        foreach ($old as $col => $path) {
            if ($path && $path !== $profile->{$col}) {
                $this->media->delete($path);
            }
        }
        cache()->forget('social:places');

        return redirect()->route('social-presence.index')->with('success', __('Page publique mise à jour.'));
    }

    /** Comptes du réseau social autorisés à publier au nom de la mutuelle depuis le réseau. */
    public function addManager(Request $request)
    {
        $mutual = $this->authorizeMutual($request);
        $data = $request->validate(['manager' => ['required', 'string', 'max:180'], 'role' => ['required', Rule::in(array_keys(\App\Models\Social\PageAdmin::ROLES))]],
            ['manager.required' => __('Indiquez le téléphone ou l’e-mail du compte MX-CONNECT.')]);
        $admin = \App\Services\Social\PageService::addManager($mutual, $data['manager'], $data['role']);

        return redirect()->route('social-presence.profile')->with('success', __(':name peut publier au nom de la mutuelle sur le réseau social.', ['name' => $admin->account->name]));
    }

    public function removeManager(Request $request, int $admin)
    {
        $mutual = $this->authorizeMutual($request);
        \App\Models\Social\PageAdmin::where('mutual_id', $mutual->id)->findOrFail($admin)->delete();

        return redirect()->route('social-presence.profile')->with('success', __('Gestionnaire retiré.'));
    }

    // --- Publications ---

    public function create(Request $request)
    {
        $this->authorizeMutual($request);

        return view('tenant.social.form', ['post' => new Post(['type' => 'annonce', 'visibility' => 'public', 'status' => 'published'])]);
    }

    public function store(Request $request)
    {
        $mutual = $this->authorizeMutual($request);
        $data = $this->validatePost($request);
        $event = \Illuminate\Support\Arr::pull($data, '_event');
        if ($why = $this->eventProblem($data, $event)) {
            return back()->withInput()->withErrors(['event_closes_at' => $why]);
        }
        $docs = $request->validate(\App\Services\Social\DocumentService::rules(\App\Services\Social\DocumentService::MAX_PER_POST), \App\Services\Social\DocumentService::messages());
        \App\Services\Social\DocumentService::requireConsent($request);

        $post = $this->posts->create($data, $request->file('images', []), null, $mutual,
            $request->user()->id, $request->user()->name);
        app(\App\Services\Social\EventService::class)->save($post, $event);
        if ($request->hasFile('documents')) {
            try {
                app(\App\Services\Social\DocumentService::class)->store($mutual, $request->file('documents'), $docs['document_titles'] ?? [],
                    ['post_id' => $post->id], null, $request->user()->id);
            } catch (\Throwable $e) {
                $this->posts->delete($post->fresh(['media', 'documents']));
                throw $e;
            }
        }

        return redirect()->route('social-presence.index')->with('success',
            $post->status === 'published' ? 'Publication en ligne.' : 'Brouillon enregistré.');
    }

    public function edit(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);

        return view('tenant.social.form', ['post' => $this->ownPost($mutual, $post)->load(['media', 'documents'])]);
    }

    public function update(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);
        $post = $this->ownPost($mutual, $post)->load('media');
        $data = $this->validatePost($request, $post);
        $event = \Illuminate\Support\Arr::pull($data, '_event');
        if ($why = $this->eventProblem($data, $event)) {
            return back()->withInput()->withErrors(['event_closes_at' => $why]);
        }

        $remove = $post->media->whereIn('id', array_map('intval', (array) $request->input('remove_media', [])));
        $remaining = $post->media->count() - $remove->count();
        $newFiles = $request->file('images', []);
        $max = (int) config('mxconnect.social.max_images', 6);
        if ($remaining + count($newFiles) > $max) {
            return back()->withInput()->withErrors(['images' => __('Maximum :max images par publication.', ['max' => $max])]);
        }
        if (trim((string) $data['body']) === '' && $remaining + count($newFiles) === 0) {
            return back()->withInput()->withErrors(['body' => __('Écrivez un message ou gardez au moins une image.')]);
        }

        $stored = [];
        foreach ($newFiles as $f) {
            $stored[] = $this->media->storeImage($f, 'social/posts');
        }
        DB::connection('central')->transaction(function () use ($post, $data, $remove, $stored, $remaining) {
            $post->update([
                'type' => $data['type'], 'category' => $data['category'], 'body' => $data['body'],
                'link_url' => $data['link_url'], 'event_starts_at' => $data['event_starts_at'],
                'event_location' => $data['event_location'], 'visibility' => $data['visibility'],
            ]);
            PostMedia::whereIn('id', $remove->pluck('id'))->delete();
            foreach ($stored as $i => $m) {
                PostMedia::create($m + ['post_id' => $post->id, 'position' => $remaining + $i]);
            }
        });
        $this->media->delete(...$remove->flatMap(fn ($m) => [$m->path, $m->thumb_path])->all());
        app(\App\Services\Social\EventService::class)->save($post->fresh(), $event);
        if ($data['status'] !== $post->status) {
            $this->posts->setStatus($post, $data['status']);
        }

        return redirect()->route('social-presence.index')->with('success', __('Publication mise à jour.'));
    }

    public function status(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);
        $post = $this->ownPost($mutual, $post);
        $data = $request->validate(['status' => ['required', 'in:published,draft,archived']]);
        abort_if($post->status === 'hidden', 403, __('Publication masquée par la modération du réseau.'));
        $this->posts->setStatus($post, $data['status']);

        return back()->with('success', __('Statut mis à jour.'));
    }

    public function destroy(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);
        $this->posts->delete($this->ownPost($mutual, $post));

        return redirect()->route('social-presence.index')->with('success', __('Publication supprimée.'));
    }

    /** Masquer un commentaire sous une publication de la mutuelle. */
    public function hideComment(Request $request, int $comment)
    {
        $mutual = $this->authorizeMutual($request);
        // Commentaires sous les publications de la mutuelle OU dans ses groupes.
        $c = Comment::whereHas('post', fn ($q) => $q->where('mutual_id', $mutual->id)
            ->orWhereIn('group_id', \App\Models\Social\Group::where('mutual_id', $mutual->id)->select('id')))->findOrFail($comment);
        // Même décision que la modération : signalements clos et trace au journal (lot C3b).
        app(\App\Services\Social\ModerationService::class)->hideComment($c, \App\Services\Social\ModerationService::mutualActor($mutual, $request->user()));

        return back()->with('success', __('Commentaire masqué.'));
    }

    public function comments(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);
        $post = Post::where(fn ($q) => $q->where('mutual_id', $mutual->id)
            ->orWhereIn('group_id', \App\Models\Social\Group::where('mutual_id', $mutual->id)->select('id')))->findOrFail($post);
        $comments = Comment::where('post_id', $post->id)->where('status', 'visible')->with('account')->latest()->paginate(50);

        return view('tenant.social.comments', compact('post', 'comments'));
    }

    // --- Messages reçus ---

    public function messages(Request $request)
    {
        $mutual = $this->authorizeMutual($request);
        $messages = ContactRequest::where('mutual_id', $mutual->id)
            ->orderByRaw("status = 'new' desc")->latest()->paginate(25);

        return view('tenant.social.messages', compact('messages'));
    }

    public function messageStatus(Request $request, int $message)
    {
        $mutual = $this->authorizeMutual($request);
        $msg = ContactRequest::where('mutual_id', $mutual->id)->findOrFail($message);
        $msg->update($request->validate(['status' => ['required', 'in:new,read,closed']]));

        return back()->with('success', __('Message mis à jour.'));
    }

    // --- Outils ---

    private function authorizeMutual(Request $request): Mutual
    {
        abort_unless($request->user()?->hasAnyRole(self::ROLES), 403,
            __('Réservé aux rôles « administrateur de la mutuelle » et « community manager ».'));
        /** @var Mutual $mutual */
        $mutual = tenant();
        $mutual->loadMissing('profile');

        return $mutual;
    }

    /** Cohérence des réglages d'inscription (lot C1) : clôture avant le début, lien pour un événement en ligne. */
    private function eventProblem(array $data, array $event): ?string
    {
        if ($data['type'] !== 'evenement') {
            return null;
        }
        $starts = $data['event_starts_at'] ? \Illuminate\Support\Carbon::parse($data['event_starts_at']) : null;
        if (! empty($event['event_closes_at']) && $starts && \Illuminate\Support\Carbon::parse($event['event_closes_at'])->gt($starts)) {
            return __('La clôture des inscriptions doit précéder le début de l’événement.');
        }
        if (in_array($event['event_format'] ?? 'in_person', ['online', 'hybrid'], true) && empty($event['event_online_url']) && ! empty($event['event_registration'])) {
            return __('Indiquez le lien de connexion d’un événement en ligne.');
        }

        return null;
    }

    /** Inscrits d'un événement de la mutuelle : nom et date seulement ; export CSV. */
    public function attendees(Request $request, int $post)
    {
        $mutual = $this->authorizeMutual($request);
        $p = $this->ownPost($mutual, $post);
        abort_unless($p->type === 'evenement' && \App\Services\Social\EventService::ready(), 404);
        $svc = app(\App\Services\Social\EventService::class);
        $list = $svc->attendees($p);
        if ($request->query('format') === 'csv') {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Nom'), __('Statut'), __('Inscrit(e) le'), __('Désinscrit(e) le')], ';');
            foreach ($list as $r) {
                fputcsv($out, [$r->account?->name ?: '—', $r->status === 'registered' ? __('Inscrit(e)') : __('Désinscrit(e)'),
                    $r->registered_at?->format('d/m/Y H:i'), $r->cancelled_at?->format('d/m/Y H:i')], ';');
            }
            rewind($out);

            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="inscrits-evenement-' . $p->id . '.csv"'])->setPrivate();
        }

        return view('tenant.social.attendees', ['post' => $p->load('eventSetting'), 'list' => $list, 'title' => $svc->title($p), 'taken' => $svc->taken($p)]);
    }

    private function ownPost(Mutual $mutual, int $id): Post
    {
        return Post::where('mutual_id', $mutual->id)->findOrFail($id);
    }

    private function validatePost(Request $request, ?Post $post = null): array
    {
        $maxKb = (int) config('mxconnect.social.max_upload_kb', 6144);
        $data = $request->validate([
            'type'            => ['required', Rule::in(self::POST_TYPES)],
            'category'        => ['nullable', Rule::in(array_keys(Post::ACTIVITY_CATEGORIES))],
            'body'            => ['nullable', 'string', 'max:5000'],
            'link_url'        => ['nullable', 'url:https,http', 'max:500', 'required_if:type,lien'],
            'event_starts_at' => ['nullable', 'date', 'required_if:type,evenement'],
            'event_location'  => ['nullable', 'string', 'max:180'],
            // Inscription aux événements (lot C1, 2026-12-23)
            'event_format'       => ['nullable', 'in:in_person,online,hybrid'],
            'event_online_url'   => ['nullable', 'url:https', 'max:500'],
            'event_registration' => ['nullable', 'boolean'],
            'event_capacity'     => ['nullable', 'integer', 'min:1', 'max:100000'],
            'event_closes_at'    => ['nullable', 'date'],
            'event_ends_at'      => ['nullable', 'date', 'after:event_starts_at'],
            'visibility'      => ['required', 'in:public,followers'],
            'status'          => ['required', 'in:published,draft'],
            'images'          => ['nullable', 'array', 'max:' . config('mxconnect.social.max_images', 6)],
            'images.*'        => ['file', 'mimes:jpeg,jpg,png,webp,gif', 'max:' . $maxKb],
            'medical_ack'     => ['accepted'],
        ], [
            'link_url.required_if'        => __('Indiquez le lien à partager.'),
            'event_online_url.url'        => __('Le lien de connexion doit commencer par https://.'),
            'event_ends_at.after'         => __('La fin de l’événement doit suivre son début.'),
            'event_starts_at.required_if' => __('Indiquez la date et l’heure de l’événement.'),
            'medical_ack.accepted'        => __('Confirmez que la publication ne contient aucune donnée médicale personnelle.'),
        ]);
        if ($post && $post->status === 'hidden') {
            $data['status'] = 'hidden';   // la modération du réseau garde la main
        }

        return [
            'type' => $data['type'], 'category' => $data['category'] ?? null,
            'body' => isset($data['body']) ? trim($data['body']) : null,
            'link_url' => $data['link_url'] ?? null,
            'event_starts_at' => $data['type'] === 'evenement' ? ($data['event_starts_at'] ?? null) : null,
            'event_location' => $data['type'] === 'evenement' ? ($data['event_location'] ?? null) : null,
            'visibility' => $data['visibility'], 'status' => $data['status'],
            '_event' => array_intersect_key($data, array_flip(['event_format', 'event_online_url', 'event_registration', 'event_capacity', 'event_closes_at', 'event_ends_at'])),
        ];
    }

    /** Adresse publique sur le domaine central (le back-office est sur le sous-domaine). */
    private function publicUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/') . $path;
    }
}
