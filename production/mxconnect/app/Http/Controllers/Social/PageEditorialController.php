<?php

namespace App\Http\Controllers\Social;

use App\Models\Central\Mutual;
use App\Models\Social\PageApiToken;
use App\Models\Social\ScheduledPost;
use App\Models\Social\SocialRequest;
use App\Services\Social\EditorialRefusal;
use App\Services\Social\EditorialService;
use App\Services\Social\FeedService;
use App\Services\Social\PageService;
use Illuminate\Http\Request;

/**
 * Lot N4 (2027-01-07) : planning éditorial d'une PAGE CRÉÉE PAR UN MEMBRE (association, organisation…).
 * Même service que le planning des mutuelles (lot N3) :
 *  - programmer, corriger, valider ou refuser une proposition d'assistant, annuler : tout gestionnaire de la page ;
 *  - créer ou révoquer un jeton pour Claude ou ChatGPT : créateur et administrateurs de la page seulement.
 * Les pages des mutuelles gérées sur MX-CONNECT gardent leur planning dans le back-office (404 ici).
 */
class PageEditorialController extends SocialController
{
    public function __construct(FeedService $feed, private EditorialService $svc)
    {
        parent::__construct($feed);
    }

    public function index(Request $request, string $slug)
    {
        $page = $this->page($slug);
        $base = ScheduledPost::where('mutual_id', $page->id);
        $canTokens = PageService::canAdminister($this->viewer(), $page);

        return view('social.manage.planning', [
            'page' => $page, 'tab' => 'planning', 'canInbox' => $canTokens,
            'openRequests' => $canTokens ? SocialRequest::where('mutual_id', $page->id)->where('status', 'submitted')->count() : 0,
            'canTokens' => $canTokens,
            'proposed' => (clone $base)->where('status', 'proposed')->with(EditorialService::mediaReady() ? ['token', 'media'] : ['token'])->orderBy('publish_at')->get(),
            'upcoming' => (clone $base)->whereIn('status', ['approved', 'publishing'])->with(EditorialService::mediaReady() ? ['media'] : [])->orderBy('publish_at')->get(),
            'history' => (clone $base)->whereIn('status', ['published', 'rejected', 'cancelled', 'failed'])->orderByDesc('updated_at')->limit(30)->get(),
            'tokens' => $canTokens ? PageApiToken::where('mutual_id', $page->id)->orderByDesc('id')->limit(20)->get() : collect(),
            'edit' => $request->integer('modifier') ? $this->find($page, $request->integer('modifier')) : null,
            'newToken' => $canTokens ? session('page_token') : null,
            'base' => \App\Support\PageApi::base(),
            'dailyLimit' => \App\Services\Social\SpamGuard::setting('spam_posts_per_day'),
            // Lot N6 : calendrier du mois.
            'cal' => $this->svc->calendar($page, EditorialService::monthFrom($request->query('mois'))),
            'calUrl' => fn (array $q) => route('social.manage.planning', ['slug' => $page->slug] + $q),
            'selected' => is_string($request->query('jour')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('jour')) ? $request->query('jour') : null,
            'prefill' => EditorialService::prefillFor($request->query('date')),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $page = $this->page($slug);
        $d = $request->validate(['body' => ['required', 'string', 'max:' . EditorialService::MAX_BODY], 'publish_at' => ['required', 'date'],
            'visibility' => ['required', 'in:public,followers'], 'medical_ack' => ['accepted'], 'images' => ['nullable', 'array', 'max:' . EditorialService::MAX_IMAGES], 'images.*' => ['file', 'max:' . (int) config('mxconnect.social.max_upload_kb', 8192)],
            'remove_media' => ['nullable', 'array'], 'remove_media.*' => ['integer'], ], $this->ackMessage());

        return $this->attempt($page, fn () => $this->svc->schedule($page, $d, 'manual', null, $this->viewer()->name, $this->viewer(), (array) $request->file('images', [])),
            __('Publication programmée.'));
    }

    public function update(Request $request, string $slug, int $item)
    {
        $page = $this->page($slug);
        $d = $request->validate(['body' => ['required', 'string', 'max:' . EditorialService::MAX_BODY], 'publish_at' => ['required', 'date'],
            'medical_ack' => ['accepted'], 'images' => ['nullable', 'array', 'max:' . EditorialService::MAX_IMAGES], 'images.*' => ['file', 'max:' . (int) config('mxconnect.social.max_upload_kb', 8192)],
            'remove_media' => ['nullable', 'array'], 'remove_media.*' => ['integer'], ], $this->ackMessage());

        return $this->attempt($page, fn () => $this->svc->update($this->find($page, $item), $d, $this->viewer(), (array) $request->file('images', []), (array) ($d['remove_media'] ?? [])),
            __('Publication modifiée.'));
    }

    public function approve(Request $request, string $slug, int $item)
    {
        $page = $this->page($slug);
        $request->validate(['medical_ack' => ['accepted']], $this->ackMessage());

        return $this->attempt($page, fn () => $this->svc->approve($this->find($page, $item), $this->viewer()->name, $this->viewer()),
            __('Proposition validée : elle sera publiée à l’heure prévue.'));
    }

    public function reject(Request $request, string $slug, int $item)
    {
        $page = $this->page($slug);

        return $this->attempt($page, fn () => $this->svc->reject($this->find($page, $item), $this->viewer()->name, (string) $request->input('note'), $this->viewer()),
            __('Proposition refusée.'));
    }

    public function cancel(string $slug, int $item)
    {
        $page = $this->page($slug);

        return $this->attempt($page, fn () => $this->svc->cancel($this->find($page, $item), $this->viewer()->name, $this->viewer()), __('Publication annulée.'));
    }

    public function tokenStore(Request $request, string $slug)
    {
        $page = $this->page($slug, true);
        $d = $request->validate(['name' => ['required', 'string', 'min:3', 'max:120'], 'days' => ['required', 'integer', 'in:' . implode(',', EditorialService::DURATIONS)],
            'requires_review' => ['nullable', 'boolean']]);
        $review = $request->boolean('requires_review');
        if (! $review && ! $request->boolean('direct_ack')) {
            return back()->withInput()->with('error', __('Pour une publication sans relecture, cochez la case d’engagement.'));
        }
        try {
            [, $plain] = $this->svc->issueToken($page, $d['name'], (int) $d['days'], $review, $this->viewer()->name, null, $this->viewer()->id);
        } catch (EditorialRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('social.manage.planning', $page->slug)->with('page_token', $plain)
            ->with('ok', __('Jeton créé. Copiez-le maintenant : il ne sera plus affiché.'));
    }

    public function tokenRevoke(string $slug, int $token)
    {
        $page = $this->page($slug, true);
        $this->svc->revoke(PageApiToken::where('mutual_id', $page->id)->findOrFail($token), $this->viewer()->name);

        return back()->with('ok', __('Jeton révoqué : l’assistant n’a plus accès à la page.'));
    }

    private function attempt(Mutual $page, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (EditorialRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('social.manage.planning', $page->slug)->with('ok', $ok);
    }

    private function ackMessage(): array
    {
        return ['medical_ack.accepted' => __('Confirmez que la publication ne contient aucune donnée médicale.')];
    }

    /** Page créée par un membre, gérée par la personne connectée (administrateur exigé pour les jetons). */
    private function page(string $slug, bool $admin = false): Mutual
    {
        abort_unless(EditorialService::accountsReady(), 404);
        $page = Mutual::where('slug', $slug)->with(['profile', 'country'])->firstOrFail();
        abort_unless(EditorialService::isMemberPage($page), 404);
        $viewer = $this->viewer();
        abort_unless(PageService::canPublish($viewer, $page), 403, __('Vous ne gérez pas cette page.'));
        if ($admin) {
            abort_unless(PageService::canAdminister($viewer, $page), 403, __('Seuls le créateur et les administrateurs de la page gèrent les jetons.'));
        }

        return $page;
    }

    private function find(Mutual $page, int $id): ScheduledPost
    {
        return ScheduledPost::where('mutual_id', $page->id)->findOrFail($id);
    }
}
