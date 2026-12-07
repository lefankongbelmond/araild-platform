<?php

namespace App\Http\Controllers\Social;

use App\Http\Controllers\Controller;
use App\Models\Social\Post;
use App\Services\Social\EventRefusal;
use App\Services\Social\EventService;
use Illuminate\Http\Request;

/** Inscription aux événements des mutuelles (lot C1, 2026-12-23). */
class EventController extends Controller
{
    public function __construct(private EventService $events) {}

    public function register(Request $request, int $post)
    {
        $p = $this->event($post);
        try {
            $this->events->register($p, $request->user('member'));
        } catch (EventRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', __('Inscription enregistrée. Vous recevrez un rappel la veille.'));
    }

    public function cancel(Request $request, int $post)
    {
        $p = $this->event($post);
        try {
            $this->events->cancel($p, $request->user('member'));
        } catch (EventRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', __('Votre inscription est annulée.'));
    }

    /** Fichier d'agenda (.ics) : public ; le lien de connexion n'y est que pour un inscrit. */
    public function ics(Request $request, int $post)
    {
        $p = $this->event($post);
        $reg = $this->events->registrationOf($p, $request->user('member'));

        return response($this->events->ics($p, $reg?->status === 'registered'), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="evenement-' . $p->id . '.ics"',
        ])->setPrivate();
    }

    /** Mes inscriptions à venir. */
    public function mine(Request $request)
    {
        return view('social.events-mine', ['posts' => $this->events->upcomingFor($request->user('member'))]);
    }

    private function event(int $id): Post
    {
        abort_unless(EventService::ready(), 404);

        return Post::query()->visibleTo(auth('member')->user())->whereNull('group_id')->where('type', 'evenement')
            ->whereNotNull('event_starts_at')->with('eventSetting', 'mutual.profile')->findOrFail($id);
    }
}
