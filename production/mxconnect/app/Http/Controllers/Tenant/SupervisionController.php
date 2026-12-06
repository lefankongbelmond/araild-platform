<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\SupervisionMessage;
use App\Models\Central\SupervisionMission;
use App\Models\Central\SupervisionRecommendation;
use App\Services\OrganizationRefusal;
use App\Services\SupervisionService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Missions de supervision de la fédération, côté MUTUELLE (lot F3 — 2026-12-18). Les missions sont
 * en base centrale et TOUJOURS filtrées sur la mutuelle courante (404 sinon). Lecture : A, C, U ;
 * réponses et messages : A, C. L'auditeur ne remet pas les non-lus à zéro.
 */
class SupervisionController extends Controller
{
    public function __construct(private SupervisionService $svc) {}

    public function index()
    {
        return view('tenant.supervision.index', [
            'missions' => SupervisionService::ready() ? SupervisionMission::with('organization:id,name,short_name')
                ->withCount(['recommendations as pending_count' => fn ($q) => $q->whereIn('status', SupervisionRecommendation::PENDING)])
                ->where('mutual_id', tenant('id'))->orderByRaw("case when status = 'open' then 0 else 1 end")->orderByDesc('id')->paginate(20) : null,
        ]);
    }

    public function show(Request $request, int $mission)
    {
        $m = $this->find($mission);
        if (TenantAccess::can('supervision.reply')) {
            $this->svc->markRead($m, 'mutual');
        }

        return view('tenant.supervision.show', ['mission' => $m->load('recommendations', 'messages'),
            'blocker' => $this->svc->blocker($m), 'canWrite' => TenantAccess::can('supervision.reply')]);
    }

    public function reply(Request $request, int $mission)
    {
        $m = $this->find($mission);
        $d = $request->validate(['body' => ['nullable', 'string', 'max:4000'],
            'file' => ['nullable', 'file', 'max:' . SupervisionService::MAX_KB, 'mimetypes:application/pdf,application/x-pdf']],
            ['file.max' => __('Le fichier ne doit pas dépasser 10 Mo.'), 'file.mimetypes' => __('Seuls les fichiers PDF sont acceptés.')]);

        return $this->attempt(fn () => $this->svc->message($m, 'mutual', $request->user()->name, (string) ($d['body'] ?? ''), $request->file('file')), __('Message envoyé à la fédération.'));
    }

    public function respond(Request $request, int $recommendation)
    {
        $r = SupervisionRecommendation::with('mission.organization')->findOrFail($recommendation);
        abort_unless($r->mission->mutual_id === tenant('id'), 404);
        $d = $request->validate(['status' => ['required', Rule::in(['in_progress', 'done_declared'])], 'response' => ['required', 'string', 'max:2000']]);

        return $this->attempt(fn () => $this->svc->respond($r, $d['status'], $d['response'], $request->user()->name), __('Réponse transmise à la fédération.'));
    }

    public function file(int $mission, int $message)
    {
        $m = $this->find($mission);

        return $this->svc->download(SupervisionMessage::where('supervision_mission_id', $m->id)->findOrFail($message));
    }

    private function find(int $id): SupervisionMission
    {
        abort_unless(SupervisionService::ready(), 404);

        return SupervisionMission::with('organization')->where('mutual_id', tenant('id'))->findOrFail($id);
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
}
