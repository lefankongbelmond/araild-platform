<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\BodyMandate;
use App\Models\Tenant\GovernanceBody;
use App\Models\Tenant\GovernanceMeeting;
use App\Services\AccountingRefusal;
use App\Services\Tenant\GovernanceService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Vie institutionnelle : organes, mandats, réunions (écosystème, phase 3, lot P2 — 2026-12-11).
 * Lecture : A, C, T, U ; écriture : A (matrice TenantAccess).
 */
class GovernanceController extends Controller
{
    public function __construct(private GovernanceService $gov)
    {
    }

    public function index()
    {
        abort_unless(GovernanceService::ready(), 404);

        return view('tenant.governance.index', [
            'bodies' => GovernanceBody::withCount(['mandates as current_count' => fn ($q) => $q->whereNull('ended_on')])->orderByDesc('active')->orderBy('name')->get(),
            'upcoming' => GovernanceMeeting::with('body')->where('status', 'planned')->orderBy('scheduled_at')->limit(10)->get(),
            'recent' => GovernanceMeeting::with('body')->where('status', 'held')->orderByDesc('scheduled_at')->limit(5)->get(),
            'alerts' => GovernanceService::mandateAlerts(),
            'canEdit' => TenantAccess::can('governance.bodies.store'),
        ]);
    }

    public function storeBody(Request $request)
    {
        $d = $request->validate(['kind' => ['required', Rule::in(array_keys(GovernanceBody::KINDS))], 'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000']]);
        $b = GovernanceBody::create($d + ['active' => true]);

        return redirect()->route('governance.show', $b->id)->with('success', __('Organe enregistré.'));
    }

    public function show(int $body)
    {
        $b = $this->body($body);

        return view('tenant.governance.show', [
            'body' => $b,
            'current' => $b->mandates()->with('member')->whereNull('ended_on')->orderBy('role')->orderBy('person_name')->get(),
            'past' => $b->mandates()->whereNotNull('ended_on')->orderByDesc('ended_on')->limit(50)->get(),
            'meetings' => $b->meetings()->orderByDesc('scheduled_at')->limit(50)->get(),
            'canEdit' => TenantAccess::can('governance.bodies.update'),
        ]);
    }

    public function updateBody(Request $request, int $body)
    {
        $b = $this->body($body);
        $d = $request->validate(['name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'], 'active' => ['nullable', 'boolean']]);
        $b->update(['name' => $d['name'], 'description' => $d['description'] ?? null, 'active' => (bool) ($d['active'] ?? false)]);

        return back()->with('success', __('Organe enregistré.'));
    }

    public function storeMandate(Request $request, int $body)
    {
        $b = $this->body($body);
        $d = $request->validate(['person_name' => ['required', 'string', 'max:160'], 'member_code' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(array_keys(BodyMandate::ROLES))], 'started_on' => ['required', 'date'], 'ends_on' => ['nullable', 'date']]);

        return $this->run(fn () => $this->gov->addMandate($b, $d), __('Mandat enregistré.'));
    }

    public function endMandate(Request $request, int $mandate)
    {
        $m = BodyMandate::findOrFail($mandate);
        $d = $request->validate(['ended_on' => ['required', 'date', 'before_or_equal:today'], 'end_note' => ['nullable', 'string', 'max:300']],
            ['ended_on.before_or_equal' => __('La fin du mandat ne peut pas être dans le futur.')]);

        return $this->run(fn () => $this->gov->endMandate($m, $d['ended_on'], $d['end_note'] ?? null), __('Mandat clos.'));
    }

    public function storeMeeting(Request $request, int $body)
    {
        $b = $this->body($body);
        $d = $request->validate(['kind' => ['required', Rule::in(array_keys(GovernanceMeeting::KINDS))], 'scheduled_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:200'], 'agenda' => ['required', 'string', 'max:5000']]);
        $m = $this->gov->planMeeting($b, $d, $request->user());

        return redirect()->route('governance.meetings.show', $m->id)->with('success', __('Réunion :ref enregistrée.', ['ref' => $m->label()]));
    }

    public function meeting(int $meeting)
    {
        abort_unless(GovernanceService::ready(), 404);

        return view('tenant.governance.meeting', ['m' => GovernanceMeeting::with('body')->findOrFail($meeting),
            'canEdit' => TenantAccess::can('governance.meetings.held')]);
    }

    public function held(Request $request, int $meeting)
    {
        $m = GovernanceMeeting::findOrFail($meeting);
        $d = $request->validate([
            'attendees_count' => ['required', 'integer', 'min:0', 'max:100000'], 'quorum_required' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'decisions' => ['nullable', 'string', 'max:10000'],
            'minutes' => ['nullable', 'file', 'max:' . GovernanceService::MAX_KB, 'mimetypes:application/pdf,application/x-pdf'],
        ], $this->fileMessages('minutes'));

        return $this->run(fn () => $this->gov->recordHeld($m, $d, $request->file('minutes'), $request->user()), __('Réunion enregistrée comme tenue.'));
    }

    public function cancel(Request $request, int $meeting)
    {
        $m = GovernanceMeeting::findOrFail($meeting);
        $d = $request->validate(['note' => ['required', 'string', 'max:300']]);

        return $this->run(fn () => $this->gov->cancelMeeting($m, $d['note']), __('Réunion annulée.'));
    }

    public function minutes(int $meeting)
    {
        $m = GovernanceMeeting::findOrFail($meeting);

        return $this->gov->download((string) $m->minutes_path, 'pv-' . $m->label());
    }

    private function fileMessages(string $f): array
    {
        return [
            "$f.max" => __('Le fichier ne doit pas dépasser 10 Mo.'),
            "$f.mimetypes" => __('Le fichier doit être un PDF.'),
            "$f.uploaded" => __('Le fichier n’a pas pu être envoyé (trop lourd ?). 10 Mo au plus.'),
        ];
    }

    private function run(callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $ok);
    }

    private function body(int $id): GovernanceBody
    {
        abort_unless(GovernanceService::ready(), 404);

        return GovernanceBody::findOrFail($id);
    }
}
