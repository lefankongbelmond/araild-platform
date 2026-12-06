<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Central\SupervisionMessage;
use App\Models\Central\SupervisionMission;
use App\Models\Central\SupervisionRecommendation;
use App\Services\OrganizationRefusal;
use App\Services\SupervisionService;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Missions de supervision, côté FÉDÉRATION (lot F3 — 2026-12-18). Lecture : tous les rôles de la
 * fédération ; ouverture, messages, recommandations, décisions, clôture : administrateur et superviseur.
 * Toujours limité aux missions de l'organisation en cours (404 sinon).
 */
class MissionController extends Controller
{
    public function __construct(private SupervisionService $svc) {}

    public function index(Request $request)
    {
        $org = OrganizationAccess::current()->organization;
        $status = in_array($request->query('statut'), ['open', 'closed', 'cancelled'], true) ? $request->query('statut') : null;

        return view('organization.missions.index', [
            'org' => $org,
            'missions' => SupervisionMission::with('mutual:id,name')->withCount(['recommendations as pending_count' => fn ($q) => $q->whereIn('status', SupervisionRecommendation::PENDING)])
                ->where('organization_id', $org->id)->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("case when status = 'open' then 0 else 1 end")->orderByDesc('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'mutuals' => $this->svc->eligibleMutuals($org),
            'canWrite' => OrganizationAccess::can('org.missions.store'),
        ]);
    }

    public function store(Request $request)
    {
        $m = OrganizationAccess::current();
        $d = $request->validate([
            'mutual_id' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'theme' => ['required', Rule::in(array_keys(SupervisionMission::THEMES))],
            'objective' => ['required', 'string', 'min:10', 'max:4000'],
            'planned_from' => ['nullable', 'date'],
            'planned_to' => ['nullable', 'date', 'after_or_equal:planned_from'],
        ]);
        try {
            $mission = $this->svc->open($m->organization, $d['mutual_id'], $d, $request->user('org')->id, $request->user('org')->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('org.missions.show', $mission->id)->with('success', __('Mission :ref ouverte. La mutuelle la voit dans son back-office.', ['ref' => $mission->reference]));
    }

    public function show(int $mission)
    {
        $m = $this->find($mission);
        $this->svc->markRead($m, 'federation');

        return view('organization.missions.show', ['org' => $m->organization, 'mission' => $m->load('recommendations', 'messages', 'mutual:id,name'),
            'blocker' => $this->svc->blocker($m), 'canWrite' => OrganizationAccess::can('org.missions.message')]);
    }

    public function message(Request $request, int $mission)
    {
        $m = $this->find($mission);
        $d = $request->validate(['body' => ['nullable', 'string', 'max:4000'],
            'file' => ['nullable', 'file', 'max:' . SupervisionService::MAX_KB, 'mimetypes:application/pdf,application/x-pdf']], $this->fileMessages());

        return $this->attempt(fn () => $this->svc->message($m, 'federation', $request->user('org')->name, (string) ($d['body'] ?? ''), $request->file('file')), __('Message envoyé.'));
    }

    public function recommend(Request $request, int $mission)
    {
        $m = $this->find($mission);
        $d = $request->validate(['body' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['required', Rule::in(array_keys(SupervisionRecommendation::PRIORITIES))], 'due_on' => ['nullable', 'date', 'after_or_equal:today']]);

        return $this->attempt(fn () => $this->svc->recommend($m, $d, $request->user('org')->name), __('Recommandation ajoutée.'));
    }

    public function review(Request $request, int $recommendation)
    {
        $r = SupervisionRecommendation::with('mission.organization')->findOrFail($recommendation);
        abort_unless($r->mission->organization_id === OrganizationAccess::current()->organization_id, 404);
        $d = $request->validate(['decision' => ['required', Rule::in(['close', 'reopen', 'cancel'])], 'note' => ['nullable', 'string', 'max:1000']]);

        return $this->attempt(fn () => $this->svc->review($r, $d['decision'], $d['note'] ?? null, $request->user('org')->name),
            match ($d['decision']) { 'close' => __('Recommandation levée.'), 'reopen' => __('Recommandation rouverte.'), default => __('Recommandation retirée.') });
    }

    public function close(Request $request, int $mission)
    {
        $m = $this->find($mission);
        $d = $request->validate(['report' => ['required', 'string', 'max:8000']]);

        return $this->attempt(fn () => $this->svc->close($m, $d['report'], $request->user('org')->name), __('Mission clôturée.'));
    }

    public function cancel(Request $request, int $mission)
    {
        $m = $this->find($mission);
        $d = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        return $this->attempt(fn () => $this->svc->cancel($m, $d['note'], $request->user('org')->name), __('Mission annulée.'));
    }

    public function file(int $mission, int $message)
    {
        $m = $this->find($mission);
        $msg = SupervisionMessage::where('supervision_mission_id', $m->id)->findOrFail($message);

        return $this->svc->download($msg);
    }

    private function find(int $id): SupervisionMission
    {
        return SupervisionMission::with('organization')->where('organization_id', OrganizationAccess::current()->organization_id)->findOrFail($id);
    }

    private function attempt(callable $fn, string $message)
    {
        try {
            $fn();
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    private function fileMessages(): array
    {
        return ['file.max' => __('Le fichier ne doit pas dépasser 10 Mo.'), 'file.mimetypes' => __('Seuls les fichiers PDF sont acceptés.')];
    }
}
