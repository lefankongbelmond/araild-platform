<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\Mutual;
use App\Models\Social\PageApiToken;
use App\Models\Social\ScheduledPost;
use App\Services\Social\EditorialRefusal;
use App\Services\Social\EditorialService;
use Illuminate\Http\Request;

/**
 * Lot N3 : planning éditorial de la page de la mutuelle (back-office, règle social-presence.* = A/M).
 * Programmer, relire et valider ce que propose un assistant, gérer les jetons « Publication ».
 * Tout est TOUJOURS filtré sur la mutuelle en cours (404 pour une autre).
 */
class EditorialController extends Controller
{
    public function __construct(private EditorialService $svc) {}

    public function index(Request $request)
    {
        $page = $this->page();
        $base = ScheduledPost::where('mutual_id', $page->id);

        return view('tenant.social.planning', [
            'proposed' => (clone $base)->where('status', 'proposed')->with(EditorialService::mediaReady() ? ['media'] : [])->orderBy('publish_at')->get(),
            'upcoming' => (clone $base)->whereIn('status', ['approved', 'publishing'])->with(EditorialService::mediaReady() ? ['media'] : [])->orderBy('publish_at')->get(),
            'history' => (clone $base)->whereIn('status', ['published', 'rejected', 'cancelled', 'failed'])->orderByDesc('updated_at')->limit(30)->get(),
            'tokens' => PageApiToken::where('mutual_id', $page->id)->orderByDesc('id')->limit(20)->get(),
            'edit' => $request->integer('modifier') ? $this->find($request->integer('modifier')) : null,
            'newToken' => session('page_token'),
            'base' => \App\Support\PageApi::base(),
            // Lot N6 : calendrier du mois.
            'cal' => $this->svc->calendar($page, EditorialService::monthFrom($request->query('mois'))),
            'calUrl' => fn (array $q) => route('social-presence.planning', $q),
            'selected' => is_string($request->query('jour')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('jour')) ? $request->query('jour') : null,
            'prefill' => EditorialService::prefillFor($request->query('date')),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['body' => ['required', 'string', 'max:' . EditorialService::MAX_BODY], 'publish_at' => ['required', 'date'],
            'visibility' => ['required', 'in:public,followers'], 'medical_ack' => ['accepted'], 'images' => ['nullable', 'array', 'max:' . EditorialService::MAX_IMAGES], 'images.*' => ['file', 'max:' . (int) config('mxconnect.social.max_upload_kb', 8192)],
            'remove_media' => ['nullable', 'array'], 'remove_media.*' => ['integer'], ],
            ['medical_ack.accepted' => __('Confirmez que la publication ne contient aucune donnée médicale.')]);

        return $this->attempt(fn () => $this->svc->schedule($this->page(), $d, 'manual', null, $request->user()->name, null, (array) $request->file('images', [])),
            __('Publication programmée.'));
    }

    public function update(Request $request, int $item)
    {
        $d = $request->validate(['body' => ['required', 'string', 'max:' . EditorialService::MAX_BODY], 'publish_at' => ['required', 'date'],
            'medical_ack' => ['accepted'], 'images' => ['nullable', 'array', 'max:' . EditorialService::MAX_IMAGES], 'images.*' => ['file', 'max:' . (int) config('mxconnect.social.max_upload_kb', 8192)],
            'remove_media' => ['nullable', 'array'], 'remove_media.*' => ['integer'], ], ['medical_ack.accepted' => __('Confirmez que la publication ne contient aucune donnée médicale.')]);

        return $this->attempt(fn () => $this->svc->update($this->find($item), $d, null, (array) $request->file('images', []), (array) ($d['remove_media'] ?? [])),
            __('Publication modifiée.'));
    }

    public function approve(Request $request, int $item)
    {
        $request->validate(['medical_ack' => ['accepted']], ['medical_ack.accepted' => __('Confirmez que la publication ne contient aucune donnée médicale.')]);

        return $this->attempt(fn () => $this->svc->approve($this->find($item), $request->user()->name), __('Proposition validée : elle sera publiée à l’heure prévue.'));
    }

    public function reject(Request $request, int $item)
    {
        return $this->attempt(fn () => $this->svc->reject($this->find($item), $request->user()->name, (string) $request->input('note')), __('Proposition refusée.'));
    }

    public function cancel(Request $request, int $item)
    {
        return $this->attempt(fn () => $this->svc->cancel($this->find($item), $request->user()->name), __('Publication annulée.'));
    }

    public function tokenStore(Request $request)
    {
        $d = $request->validate(['name' => ['required', 'string', 'min:3', 'max:120'], 'days' => ['required', 'integer', 'in:' . implode(',', EditorialService::DURATIONS)],
            'requires_review' => ['nullable', 'boolean']]);
        $review = $request->boolean('requires_review');
        if (! $review && ! $request->boolean('direct_ack')) {
            return back()->withInput()->with('error', __('Pour une publication sans relecture, cochez la case d’engagement.'));
        }
        try {
            [, $plain] = $this->svc->issueToken($this->page(), $d['name'], (int) $d['days'], $review, $request->user()->name, $request->user()->id);
        } catch (EditorialRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('social-presence.planning')->with('page_token', $plain)->with('success', __('Jeton créé. Copiez-le maintenant : il ne sera plus affiché.'));
    }

    public function tokenRevoke(Request $request, int $token)
    {
        $t = PageApiToken::where('mutual_id', $this->page()->id)->findOrFail($token);
        $this->svc->revoke($t, $request->user()->name);

        return back()->with('success', __('Jeton révoqué : l’assistant n’a plus accès à la page.'));
    }

    private function attempt(callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (EditorialRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('social-presence.planning')->with('success', $ok);
    }

    private function page(): Mutual
    {
        abort_unless(EditorialService::ready(), 404);

        return tenant();
    }

    private function find(int $id): ScheduledPost
    {
        return ScheduledPost::where('mutual_id', $this->page()->id)->findOrFail($id);
    }
}
