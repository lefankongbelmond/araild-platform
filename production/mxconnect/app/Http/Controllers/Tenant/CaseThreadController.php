<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\CareProvider;
use App\Models\Tenant\CaseThread;
use App\Models\Tenant\ProviderInvoice;
use App\Services\AccountingRefusal;
use App\Services\Tenant\CaseThreadService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Messages et réclamations des établissements de soins (écosystème, phase 3, lot P1 — 2026-12-10).
 * Lecture : A, C, B, T, U ; réponse et clôture : A, C, B, T ; décision sur une réclamation : A, C.
 */
class CaseThreadController extends Controller
{
    public function __construct(private CaseThreadService $cases)
    {
    }

    public function index(Request $request)
    {
        abort_unless(CaseThreadService::ready(), 404);
        $filter = in_array($request->query('voir'), ['all', 'disputes', 'unread'], true) ? $request->query('voir') : 'active';
        $q = CaseThread::query()
            ->when($filter === 'active', fn ($b) => $b->whereIn('status', CaseThread::ACTIVE))
            ->when($filter === 'disputes', fn ($b) => $b->where('kind', 'dispute'))
            ->when($filter === 'unread', fn ($b) => $b->where('mutual_unread', true))
            ->orderByDesc('mutual_unread')->orderByDesc('last_message_at');
        $threads = $q->paginate(30)->withQueryString();

        return view('tenant.cases.index', [
            'threads' => $threads, 'filter' => $filter,
            'invoices' => ProviderInvoice::whereIn('id', $threads->pluck('subject_id'))->get()->keyBy('id'),
            'providers' => CareProvider::on('central')->whereIn('id', $threads->pluck('care_provider_id')->unique())->pluck('name', 'id'),
            'unread' => CaseThreadService::unreadForMutual(),
        ]);
    }

    public function show(int $case)
    {
        $t = $this->find($case);
        // Seuls ceux qui peuvent répondre marquent le fil comme lu (l'auditeur consulte sans effet).
        if (TenantAccess::can('cases.reply')) {
            $this->cases->markRead($t, 'mutual');
        }

        return view('tenant.cases.show', [
            't' => $t, 'messages' => $t->messages()->get(), 'inv' => ProviderInvoice::find($t->subject_id),
            'provider' => CareProvider::on('central')->find($t->care_provider_id),
            'canReply' => TenantAccess::can('cases.reply'), 'canDecide' => TenantAccess::can('cases.decide'),
        ]);
    }

    public function reply(Request $request, int $case)
    {
        $t = $this->find($case);
        $data = $request->validate(['body' => ['required', 'string', 'max:' . CaseThreadService::MAX_BODY]]);

        return $this->run(fn () => $this->cases->reply($t, 'mutual', $request->user(), $data['body']), __('Réponse envoyée à l’établissement.'));
    }

    public function decide(Request $request, int $case)
    {
        $t = $this->find($case);
        $data = $request->validate(['decision' => ['required', 'in:accept,reject'], 'note' => ['nullable', 'string', 'max:1000']]);

        return $this->run(fn () => $this->cases->decide($t, $data['decision'] === 'accept', $request->user(), $data['note'] ?? null),
            $data['decision'] === 'accept' ? __('Réclamation acceptée. Faites les corrections utiles depuis la facture.') : __('Réclamation refusée.'));
    }

    public function close(Request $request, int $case)
    {
        $t = $this->find($case);

        return $this->run(fn () => $this->cases->close($t, $request->user()), __('Fil clos.'));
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

    private function find(int $id): CaseThread
    {
        abort_unless(CaseThreadService::ready(), 404);

        return CaseThread::findOrFail($id);
    }
}
