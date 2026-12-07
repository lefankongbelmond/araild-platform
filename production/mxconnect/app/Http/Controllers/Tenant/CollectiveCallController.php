<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Tenant\CollectiveCall;
use App\Models\Tenant\CollectiveCallPayment;
use App\Models\Tenant\CollectiveContract;
use App\Services\AccountingRefusal;
use App\Services\Tenant\CollectiveCallService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Appels de cotisation groupés des contrats collectifs (lot E2b, 2026-12-21). Lecture et export :
 * A, E, C, T, U, K ; émission : A, T, K ; versement de l'employeur : T, K ; annulation : A, T.
 */
class CollectiveCallController extends Controller
{
    use MutualContext;

    public function __construct(private CollectiveCallService $svc) {}

    public function store(Request $request, int $contract)
    {
        abort_unless(CollectiveCallService::ready(), 404);
        $c = CollectiveContract::findOrFail($contract);
        $d = $request->validate(['period_from' => ['required', 'date'], 'period_to' => ['required', 'date'], 'scope' => ['required', 'in:full,employer'],
            'pay_by' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:500']]);
        try {
            $call = $this->svc->issue($c, $d['period_from'], $d['period_to'], $d['scope'], $d['pay_by'] ?? null, $d['note'] ?? null,
                (int) $request->user()->id, $request->user()->name);
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('collective.calls.show', $call->id)->with('success', __('Appel :ref émis : :amount.', ['ref' => $call->reference, 'amount' => $this->currency()->format($call->called_minor)]));
    }

    public function show(int $call)
    {
        $call = $this->find($call);

        return view('tenant.collective.call', ['call' => $call, 'st' => $this->svc->state($call), 'cur' => $this->currency(),
            'canPay' => TenantAccess::can('collective.calls.pay'), 'canCancel' => TenantAccess::can('collective.calls.cancel')]);
    }

    public function pay(Request $request, int $call)
    {
        $call = $this->find($call);
        $d = $request->validate(['amount' => ['required', 'string', 'max:24'], 'paid_on' => ['required', 'date'],
            'mode' => ['required', 'in:' . implode(',', array_keys(CollectiveCallPayment::MODES))], 'reference' => ['required', 'string', 'max:40']]);
        try {
            $p = $this->svc->recordPayment($call, $this->currency()->toMinor($this->amount($d['amount'])), $d['paid_on'], $d['mode'], $d['reference'],
                (int) $request->user()->id, $request->user()->name);
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', trans_choice('Versement de :amount enregistré : :count encaissement créé (reçu et mouvement de trésorerie).|Versement de :amount enregistré : :count encaissements créés (reçus et mouvements de trésorerie).',
            count($p->collection_refs ?? []), ['amount' => $this->currency()->format($p->amount_minor), 'count' => count($p->collection_refs ?? [])]));
    }

    public function cancel(Request $request, int $call)
    {
        $call = $this->find($call);
        $d = $request->validate(['note' => ['required', 'string', 'max:500']]);
        try {
            $this->svc->cancel($call, $d['note'], $request->user()->name);
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Appel annulé : ses échéances peuvent être appelées de nouveau.'));
    }

    /** Détail de l'appel (CSV, ouvrable dans Excel) : à transmettre à l'employeur. */
    public function export(int $call)
    {
        $call = $this->find($call);
        $st = $this->svc->state($call);

        return response(self::csv($call, $st, $this->currency(), true), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="appel-' . strtolower($call->reference) . '.csv"'])->setPrivate();
    }

    /** CSV commun mutuelle / entreprise ($withCode : code adhérent, pour la mutuelle seulement). */
    public static function csv(CollectiveCall $call, array $st, \App\Models\Central\Currency $cur, bool $withCode): string
    {
        $m = fn ($v) => number_format($v / (10 ** $cur->minor_unit), $cur->minor_unit, ',', '');
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        $head = [__('Matricule')];
        if ($withCode) {
            $head[] = __('Code adhérent');
        }
        fputcsv($out, array_merge($head, [__('Nom'), __('Échéance'), __('Date'), __('Montant appelé (:c)', ['c' => $cur->code]),
            __('Part patronale (:c)', ['c' => $cur->code]), __('Part salariale (:c)', ['c' => $cur->code]), __('Réglé (:c)', ['c' => $cur->code])]), ';');
        foreach ($st['lines'] as $l) {
            $mem = $l->worker?->member;
            $row = [$l->employee_number];
            if ($withCode) {
                $row[] = $mem?->member_code;
            }
            fputcsv($out, array_merge($row, [trim(($mem?->last_name ?? '') . ' ' . ($mem?->first_name ?? '')), $l->period, $l->due_date->format('d/m/Y'),
                $m($l->called_minor), $m($l->employer_minor), $m($l->worker_minor), $m($l->paid_minor)]), ';');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    private function find(int $id): CollectiveCall
    {
        abort_unless(CollectiveCallService::ready(), 404);

        return CollectiveCall::with('contract.guarantee')->findOrFail($id);
    }
}
