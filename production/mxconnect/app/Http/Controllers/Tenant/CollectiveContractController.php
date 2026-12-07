<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveContractMember;
use App\Models\Tenant\Guarantee;
use App\Services\AccountingRefusal;
use App\Services\Tenant\CollectiveContractService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Contrats collectifs des entreprises partenaires (lot E1, 2026-12-19). Lecture : A, E, C, T, U, K ;
 * contrats : administrateur ; salariés (rattacher, importer, sortir) : administrateur et agent d'adhésion.
 */
class CollectiveContractController extends Controller
{
    use MutualContext;

    public function __construct(private CollectiveContractService $svc) {}

    public function index()
    {
        abort_unless(CollectiveContractService::ready(), 404);

        return view('tenant.collective.index', [
            'contracts' => CollectiveContract::with('guarantee')->withCount(['workers as active_count' => fn ($q) => $q->where('status', 'active')])
                ->when(\Illuminate\Support\Facades\Schema::hasTable('collective_requests'), fn ($q) => $q->withCount(['requests as pending_requests' => fn ($r) => $r->where('status', 'pending')]))
                ->orderByRaw("case status when 'active' then 0 when 'suspended' then 1 else 2 end")->orderBy('employer_name')->get(),
            'partners' => $this->svc->partners(),
            'guarantees' => Guarantee::orderBy('name')->get(['id', 'name', 'code']),
            'canCreate' => TenantAccess::can('collective.store'),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'organization_id' => ['required', 'integer'], 'guarantee_id' => ['required', 'integer'],
            'employer_share_percent' => ['required', 'numeric', 'min:0', 'max:100'], 'starts_on' => ['required', 'date'],
            'contact_name' => ['nullable', 'string', 'max:160'], 'contact_email' => ['nullable', 'email', 'max:180'],
            'contact_phone' => ['nullable', 'string', 'max:40'], 'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        try {
            $c = $this->svc->create($d, (int) $request->user()->id, $request->user()->name);
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('collective.show', $c->id)->with('success', __('Contrat collectif :ref enregistré.', ['ref' => $c->reference]));
    }

    public function show(int $contract)
    {
        $c = $this->find($contract);

        return view('tenant.collective.show', ['c' => $c, 'split' => $this->svc->split($c), 'cur' => $this->currency(),
            'left' => $c->workers()->with('member')->where('status', 'left')->orderByDesc('left_on')->limit(50)->get(),
            'requests' => \App\Models\Tenant\CollectiveRequest::with('worker.member')->where('collective_contract_id', $c->id)
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")->orderByDesc('id')->limit(30)->get(),
            'canDecide' => TenantAccess::can('collective.requests.decide'),
            'calls' => \App\Services\Tenant\CollectiveCallService::ready() ? \App\Models\Tenant\CollectiveCall::where('collective_contract_id', $c->id)->orderByDesc('id')->limit(24)->get()
                ->map(fn ($call) => ['call' => $call] + app(\App\Services\Tenant\CollectiveCallService::class)->state($call)) : null,
            'canCall' => TenantAccess::can('collective.calls.store'),
            'canEdit' => TenantAccess::can('collective.update'), 'canWorkers' => TenantAccess::can('collective.attach')]);
    }

    public function update(Request $request, int $contract)
    {
        $c = $this->find($contract);
        $d = $request->validate(['employer_share_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:160'], 'contact_email' => ['nullable', 'email', 'max:180'],
            'contact_phone' => ['nullable', 'string', 'max:40'], 'notes' => ['nullable', 'string', 'max:2000']]);

        return $this->attempt(fn () => $this->svc->update($c, $d, $request->user()->name), __('Contrat mis à jour.'));
    }

    public function status(Request $request, int $contract)
    {
        $c = $this->find($contract);
        $d = $request->validate(['status' => ['required', 'in:active,suspended,ended'], 'note' => ['nullable', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->svc->setStatus($c, $d['status'], $d['note'] ?? null, $request->user()->name), __('Statut du contrat modifié.'));
    }

    public function attach(Request $request, int $contract)
    {
        $c = $this->find($contract);
        $d = $request->validate(['member_code' => ['required', 'string', 'max:40'], 'employee_number' => ['required', 'string', 'max:40'], 'joined_on' => ['nullable', 'date']]);

        return $this->attempt(fn () => $this->svc->attach($c, $d['member_code'], $d['employee_number'], $d['joined_on'] ?? null, (int) $request->user()->id), __('Salarié rattaché au contrat.'));
    }

    public function import(Request $request, int $contract)
    {
        $c = $this->find($contract);
        $request->validate(['file' => ['required', 'file', 'max:1024', 'mimes:csv,txt']], ['file.mimes' => __('Fichier CSV attendu.')]);
        try {
            $r = $this->svc->import($c, (string) file_get_contents($request->file('file')->getRealPath()), (int) $request->user()->id);
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', trans_choice(':count salarié rattaché.|:count salariés rattachés.', $r['done'], ['count' => $r['done']]))
            ->with('import_errors', array_slice($r['errors'], 0, 100));
    }

    public function detach(Request $request, int $worker)
    {
        $w = CollectiveContractMember::findOrFail($worker);
        $d = $request->validate(['left_on' => ['nullable', 'date'], 'note' => ['required', 'string', 'max:300']]);

        return $this->attempt(fn () => $this->svc->detach($w, $d['left_on'] ?? null, $d['note']), __('Sortie du salarié enregistrée.'));
    }

    /** Demande de l'entreprise : appliquer (ajout = code d'un adhérent existant) ou refuser avec motif. */
    public function decideRequest(Request $request, int $collectiveRequest)
    {
        $r = \App\Models\Tenant\CollectiveRequest::findOrFail($collectiveRequest);
        $d = $request->validate(['decision' => ['required', 'in:apply,reject'], 'member_code' => ['nullable', 'string', 'max:40'], 'note' => ['nullable', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->svc->decideRequest($r, $d['decision'] === 'apply', $d['member_code'] ?? null, $d['note'] ?? null, (int) $request->user()->id),
            $d['decision'] === 'apply' ? __('Demande appliquée.') : __('Demande refusée.'));
    }

    /** Liste des salariés actifs et répartition des cotisations (CSV, ouvrable dans Excel). */
    public function export(int $contract)
    {
        $c = $this->find($contract);
        $s = $this->svc->split($c);
        $cur = $this->currency();
        $m = fn ($v) => number_format($v / (10 ** $cur->minor_unit), $cur->minor_unit, ',', '');
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [__('Matricule'), __('Code adhérent'), __('Nom'), __('Rattaché le'), __('Cotisation par échéance (:c)', ['c' => $cur->code]),
            __('Part patronale (:c)', ['c' => $cur->code]), __('Part salariale (:c)', ['c' => $cur->code])], ';');
        foreach ($s['workers'] as $w) {
            $r = $s['rows'][$w->id];
            fputcsv($out, [$w->employee_number, $w->member?->member_code, trim(($w->member?->last_name ?? '') . ' ' . ($w->member?->first_name ?? '')),
                $w->joined_on->format('d/m/Y'), $m($r['contribution']), $m($r['employer']), $m($r['worker'])], ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="contrat-' . strtolower($c->reference) . '.csv"'])->setPrivate();
    }

    private function find(int $id): CollectiveContract
    {
        abort_unless(CollectiveContractService::ready(), 404);

        return CollectiveContract::with('guarantee')->findOrFail($id);
    }

    private function attempt(callable $fn, string $message)
    {
        try {
            $fn();
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
