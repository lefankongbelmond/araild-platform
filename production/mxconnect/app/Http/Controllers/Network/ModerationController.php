<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Social\Comment;
use App\Models\Social\Post;
use App\Models\Social\Report;
use App\Models\Social\ModerationLog;
use App\Services\Social\FeedService;
use App\Services\Social\ModerationService;
use Illuminate\Http\Request;

/**
 * Modération du réseau social (signalements). Droits : matrice NetworkAccess (network.moderation.*).
 * Masquer ≠ supprimer : le contenu reste en base, invisible du public, et peut être réaffiché.
 * Lot C3b (2026-12-26) : décisions inscrites au journal (motif facultatif), publications retenues
 * par l'anti-spam, journal consultable.
 */
class ModerationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRole($request);
        $status = in_array($request->get('statut'), ['open', 'resolved', 'dismissed'], true) ? $request->get('statut') : 'open';

        $reports = Report::where('status', $status)
            ->with(['reporter', 'post.mutual', 'post.account', 'comment.account', 'comment.post', 'reportedAccount', 'reportedMutual.profile'])
            ->latest()->paginate(30)->withQueryString();

        return view('network.moderation.index', [
            'reports' => $reports, 'status' => $status,
            'counts'  => Report::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'hidden'  => Post::where('status', 'hidden')->count(),
            'heldCount' => Post::where('status', 'held')->count(),
            // Dernière décision inscrite au journal pour chaque signalement affiché (qui, motif).
            'decisions' => \App\Services\Social\SpamGuard::ready() && $status !== 'open'
                ? ModerationLog::whereIn('report_id', $reports->pluck('id'))->orderBy('id')->get()->keyBy('report_id') : collect(),
        ]);
    }

    /** Masquer le contenu signalé et clore tous les signalements le concernant (décision inscrite au journal). */
    public function hide(Request $request, Report $report, ModerationService $mod)
    {
        $this->authorizeRole($request);
        $note = $this->note($request);
        $actor = ModerationService::networkActor($request->user('network'));
        if ($report->comment_id && ($c = Comment::find($report->comment_id))) {
            $mod->hideComment($c, $actor, $report->id, $note);
        } elseif ($report->reported_account_id && ($acc = \App\Models\Central\PublicAccount::find($report->reported_account_id))) {
            // Profil signalé : le compte est suspendu (connexion impossible, publications masquées).
            $acc->forceFill(['suspended_at' => now(), 'suspension_reason' => $note ?: (Report::REASONS[$report->reason] ?? $report->reason)])->save();
            $mod->close(Report::where('reported_account_id', $acc->id), 'resolved', $actor);
            ModerationService::log($actor, 'suspend_account', 'account', $acc->id, $report->id, $note);
        } elseif ($report->reported_mutual_id && ($m = \App\Models\Central\Mutual::with('profile')->find($report->reported_mutual_id))) {
            // Seules les pages créées par des membres sont suspendues ici (une mutuelle se gère dans « Mutuelles »).
            abort_unless($m->profile?->owner_account_id, 422, __('Organisation gérée sur MX-CONNECT : utilisez la page « Mutuelles ».'));
            \App\Models\Central\Mutual::withoutEvents(fn () => $m->update(['status' => 'suspended']));
            $mod->close(Report::where('reported_mutual_id', $m->id), 'resolved', $actor);
            ModerationService::log($actor, 'suspend_page', 'page', $m->id, $report->id, $note);
        } elseif ($report->post_id && ($p = Post::find($report->post_id))) {
            $mod->hidePost($p, $actor, $report->id, $note);
        }

        return back()->with('success', __('Contenu masqué.'));
    }

    public function dismiss(Request $request, Report $report, ModerationService $mod)
    {
        $this->authorizeRole($request);
        abort_unless($report->status === 'open', 422);
        $actor = ModerationService::networkActor($request->user('network'));
        $mod->close(Report::whereKey($report->id), 'dismissed', $actor);
        ModerationService::log($actor, 'dismiss', 'report', $report->id, $report->id, $this->note($request));

        return back()->with('success', __('Signalement classé sans suite.'));
    }

    /** Réafficher une publication masquée par erreur. */
    public function restore(Request $request, Post $post)
    {
        $this->authorizeRole($request);
        abort_unless($post->status === 'hidden', 422);
        $post->update(['status' => 'published', 'published_at' => $post->published_at ?? now()]);
        if ($post->mutual_id) {
            app(FeedService::class)->refreshMutualCounters($post->mutual_id);
        }
        ModerationService::log(ModerationService::networkActor($request->user('network')), 'restore', 'post', $post->id);

        return back()->with('success', __('Publication réaffichée.'));
    }

    public function hiddenPosts(Request $request)
    {
        $this->authorizeRole($request);

        return view('network.moderation.hidden', [
            'posts' => Post::where('status', 'hidden')->with(['mutual', 'account'])->latest('updated_at')->paginate(30),
        ]);
    }

    /** Comptes suspendus : liste et réactivation. */
    public function accounts(Request $request)
    {
        $this->authorizeRole($request);

        return view('network.moderation.accounts', [
            'accounts' => \App\Models\Central\PublicAccount::whereNotNull('suspended_at')->latest('suspended_at')->paginate(30),
        ]);
    }

    public function restoreAccount(Request $request, int $account)
    {
        $this->authorizeRole($request);
        $acc = \App\Models\Central\PublicAccount::findOrFail($account);
        $acc->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        ModerationService::log(ModerationService::networkActor($request->user('network')), 'restore_account', 'account', $acc->id);

        return back()->with('success', __('Compte de :name réactivé.', ['name' => $acc->name]));
    }

    /** Pages créées par les membres : contrôle et suspension. */
    public function pages(Request $request)
    {
        $this->authorizeRole($request);
        $pages = \App\Models\Central\Mutual::whereHas('profile', fn ($p) => $p->whereNotNull('owner_account_id'))
            ->with(['profile.owner', 'country'])->latest()->paginate(30);

        return view('network.moderation.pages', ['pages' => $pages]);
    }

    public function togglePage(Request $request, string $mutual)
    {
        $this->authorizeRole($request);
        $page = \App\Models\Central\Mutual::whereKey($mutual)->whereHas('profile', fn ($p) => $p->whereNotNull('owner_account_id'))->firstOrFail();
        $suspend = $page->status !== 'suspended';
        \App\Models\Central\Mutual::withoutEvents(fn () => $page->update(['status' => $suspend ? 'suspended' : 'pending']));
        ModerationService::log(ModerationService::networkActor($request->user('network')), $suspend ? 'suspend_page' : 'restore_page', 'page', $page->id);

        return back()->with('success', $suspend ? __('Page « :name » suspendue : elle n’est plus visible.', ['name' => $page->name]) : __('Page « :name » réactivée.', ['name' => $page->name]));
    }

    // --- Publications retenues par l'anti-spam (lot C3b) ---

    public function held(Request $request, ModerationService $mod)
    {
        $this->authorizeRole($request);

        return view('network.moderation.held', ['posts' => $mod->held()->paginate(30)]);
    }

    public function decideHeld(Request $request, Post $post, ModerationService $mod)
    {
        $this->authorizeRole($request);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note'     => ['nullable', 'required_if:decision,reject', 'string', 'min:5', 'max:500'],
        ], ['note.required_if' => __('Indiquez le motif du refus (5 caractères au moins) : il est envoyé à l’auteur.')]);
        abort_unless($post->status === 'held', 422, __('Cette publication a déjà été traitée.'));
        $actor = ModerationService::networkActor($request->user('network'));
        $data['decision'] === 'approve' ? $mod->approveHeld($post, $actor) : $mod->rejectHeld($post, $actor, $data['note']);

        return back()->with('success', $data['decision'] === 'approve' ? __('Publication mise en ligne.') : __('Publication refusée. L’auteur est prévenu.'));
    }

    /** Journal des décisions de modération. */
    public function log(Request $request)
    {
        $this->authorizeRole($request);
        $action = array_key_exists((string) $request->get('action'), ModerationLog::ACTIONS) ? $request->get('action') : '';
        $actor = array_key_exists((string) $request->get('par'), ModerationLog::ACTORS) ? $request->get('par') : '';

        return view('network.moderation.log', [
            'logs' => ModerationLog::when($action, fn ($q) => $q->where('action', $action))->when($actor, fn ($q) => $q->where('actor_kind', $actor))
                ->latest('id')->paginate(50)->withQueryString(),
            'action' => $action, 'actor' => $actor,
        ]);
    }

    /** Motif facultatif d'une décision (journal). */
    private function note(Request $request): ?string
    {
        $note = trim((string) $request->input('note', ''));

        return $note === '' ? null : mb_substr($note, 0, 500);
    }

    private function authorizeRole(Request $request): void
    {
        abort_unless(\App\Support\NetworkAccess::can($request->user('network'), $request->route()?->getName()), 403);   // matrice NetworkAccess
    }
}
