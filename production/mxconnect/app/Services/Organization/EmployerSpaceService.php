<?php

namespace App\Services\Organization;

use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveRequest;
use App\Services\AccountingRefusal;
use App\Services\OrganizationRefusal;
use App\Services\Tenant\CollectiveContractService;

/**
 * Espace RH d'une entreprise (écosystème, phase 4, lot E2a — 2026-12-20).
 *
 * Les contrats collectifs sont dans la base de CHAQUE mutuelle partenaire : on les lit DANS la mutuelle
 * (`$mutual->run()`), seulement si le partenariat (lien « employer_client ») est EN VIGUEUR, et toujours
 * filtrés sur l'entreprise (`organization_id`). Ce qui sort : contrat, salariés (nom, matricule, date de
 * rattachement), statut de couverture SANS motif, cotisation et parts, demandes. Jamais de code
 * adhérent, de prestation ni de donnée de santé.
 */
class EmployerSpaceService
{
    public function __construct(private CollectiveContractService $contracts, private \App\Services\Tenant\CollectiveCallService $calls) {}

    /** Mutuelles partenaires en vigueur de l'entreprise. */
    public function mutuals(Organization $org)
    {
        return Mutual::whereIn('id', OrganizationMutualLink::where('organization_id', $org->id)->where('kind', 'employer_client')
            ->where('status', 'active')->pluck('mutual_id'))->orderBy('name')->get();   // modèle COMPLET : run() a besoin des réglages internes (data)
    }

    /** Contrats de l'entreprise dans toutes ses mutuelles partenaires (une ligne par contrat ; erreurs signalées). */
    public function contracts(Organization $org): array
    {
        $rows = [];
        $errors = [];
        foreach ($this->mutuals($org) as $mutual) {
            try {
                $list = $mutual->run(fn () => CollectiveContractService::ready() ? CollectiveContract::with('guarantee')
                    ->withCount(['workers as active_count' => fn ($q) => $q->where('status', 'active')])
                    ->withCount(['requests as pending_requests' => fn ($q) => $q->where('status', 'pending')])
                    ->where('organization_id', $org->id)->orderByDesc('id')->get()
                    ->map(fn ($c) => ['id' => $c->id, 'reference' => $c->reference, 'formula' => $c->guarantee?->name, 'pct' => CollectiveContractService::pct($c->employer_share_percent),
                        'status' => $c->status, 'status_label' => $c->statusLabel(), 'starts_on' => $c->starts_on?->format('d/m/Y'),
                        'workers' => (int) $c->active_count, 'pending' => (int) $c->pending_requests])->all() : []);
                foreach ($list as $c) {
                    $rows[] = $c + ['mutual_id' => $mutual->id, 'mutual' => $mutual->name];
                }
            } catch (\Throwable $e) {
                report($e);
                $errors[] = $mutual->name;
            }
        }
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /** Détail d'un contrat (salariés, parts, demandes), rendu DANS la mutuelle. 404 si non autorisé. */
    public function contract(Organization $org, string $mutualId, int $contractId): array
    {
        $mutual = $this->partner($org, $mutualId);
        $currency = \App\Models\Central\Currency::on('central')->find($mutual->currency_id);

        return $mutual->run(function () use ($org, $contractId, $mutual, $currency) {
            $c = CollectiveContract::with('guarantee')->where('organization_id', $org->id)->findOrFail($contractId);
            $split = $this->contracts->split($c);
            $workers = [];
            foreach ($split['workers'] as $w) {
                $r = $split['rows'][$w->id];
                $workers[] = ['id' => $w->id, 'name' => trim(($w->member?->last_name ?? '') . ' ' . ($w->member?->first_name ?? '')),
                    'number' => $w->employee_number, 'joined_on' => $w->joined_on->format('d/m/Y'),
                    'coverage' => $this->contracts->coverageStatus($w, $c), 'contribution' => $r['contribution'], 'employer' => $r['employer'], 'worker' => $r['worker']];
            }
            $requests = CollectiveRequest::with('worker.member')->where('collective_contract_id', $c->id)->orderByDesc('id')->limit(50)->get()
                ->map(fn ($r) => ['id' => $r->id, 'kind' => $r->kind, 'kind_label' => $r->kindLabel(), 'person' => $r->personName(), 'number' => $r->employeeNumber(),
                    'status' => $r->status, 'status_label' => $r->statusLabel(), 'effective_on' => $r->effective_on?->format('d/m/Y'),
                    'created' => $r->created_at->format('d/m/Y'), 'by' => $r->requested_by_name, 'decision_note' => $r->decision_note])->all();

            $calls = ! \App\Services\Tenant\CollectiveCallService::ready() ? [] : \App\Models\Tenant\CollectiveCall::where('collective_contract_id', $c->id)
                ->orderByDesc('id')->limit(24)->get()->map(fn ($call) => $this->callSummary($call))->all();

            return ['mutual' => ['id' => $mutual->id, 'name' => $mutual->name], 'currency' => $currency, 'calls' => $calls,
                'contract' => ['id' => $c->id, 'reference' => $c->reference, 'formula' => $c->guarantee?->name, 'pct' => CollectiveContractService::pct($c->employer_share_percent),
                    'status' => $c->status, 'status_label' => $c->statusLabel(), 'starts_on' => $c->starts_on?->format('d/m/Y'), 'ends_on' => $c->ends_on?->format('d/m/Y')],
                'workers' => $workers, 'totals' => $split['totals'], 'requests' => $requests];
        });
    }

    /**
     * Appel de cotisation groupé (lot E2b) : lignes et versements, rendu DANS la mutuelle. Jamais de code
     * adhérent ; $csv = détail à télécharger (même contenu que le CSV de la mutuelle, sans code adhérent).
     */
    public function call(Organization $org, string $mutualId, int $contractId, int $callId, bool $csv = false): array|string
    {
        $mutual = $this->partner($org, $mutualId);
        $currency = \App\Models\Central\Currency::on('central')->find($mutual->currency_id);

        return $mutual->run(function () use ($org, $contractId, $callId, $mutual, $currency, $csv) {
            abort_unless(\App\Services\Tenant\CollectiveCallService::ready(), 404);
            $c = CollectiveContract::with('guarantee')->where('organization_id', $org->id)->findOrFail($contractId);
            $call = \App\Models\Tenant\CollectiveCall::where('collective_contract_id', $c->id)->findOrFail($callId);
            $st = $this->calls->state($call);
            if ($csv) {
                return \App\Http\Controllers\Tenant\CollectiveCallController::csv($call, $st, $currency, false);
            }
            $lines = $st['lines']->map(fn ($l) => ['number' => $l->employee_number,
                'name' => trim(($l->worker?->member?->last_name ?? '') . ' ' . ($l->worker?->member?->first_name ?? '')),
                'period' => $l->period, 'due_date' => $l->due_date->format('d/m/Y'), 'called' => $l->called_minor,
                'employer' => $l->employer_minor, 'worker' => $l->worker_minor, 'paid' => $l->paid_minor])->all();
            $payments = $call->payments->sortByDesc('id')->map(fn ($p) => ['amount' => $p->amount_minor, 'paid_on' => $p->paid_on->format('d/m/Y'),
                'mode' => $p->modeLabel(), 'reference' => $p->reference])->values()->all();

            return ['mutual' => ['id' => $mutual->id, 'name' => $mutual->name], 'currency' => $currency,
                'contract' => ['id' => $c->id, 'reference' => $c->reference, 'formula' => $c->guarantee?->name, 'pct' => CollectiveContractService::pct($c->employer_share_percent)],
                'call' => $this->callSummary($call, $st) + ['note' => $call->note, 'cancel_note' => $call->cancel_note],
                'lines' => $lines, 'payments' => $payments];
        });
    }

    private function callSummary(\App\Models\Tenant\CollectiveCall $call, ?array $st = null): array
    {
        $st ??= $this->calls->state($call);

        return ['id' => $call->id, 'reference' => $call->reference, 'from' => $call->period_from->format('d/m/Y'), 'to' => $call->period_to->format('d/m/Y'),
            'scope' => $call->scopeLabel(), 'pay_by' => $call->pay_by?->format('d/m/Y'), 'called' => $st['called'], 'paid' => $st['paid'],
            'rest' => $st['rest'], 'state' => $st['state'], 'state_label' => \App\Models\Tenant\CollectiveCall::statusLabel($st['state']),
            'issued' => $call->created_at->format('d/m/Y')];
    }

    /** Demande d'ajout ou de retrait, enregistrée dans la mutuelle. */
    public function request(Organization $org, string $mutualId, int $contractId, string $kind, array $d, string $byName, int $accountId): void
    {
        $mutual = $this->partner($org, $mutualId);
        try {
            $mutual->run(function () use ($org, $contractId, $kind, $d, $byName, $accountId) {
                $c = CollectiveContract::where('organization_id', $org->id)->findOrFail($contractId);
                $this->contracts->request($c, $kind, $d, $byName, $accountId);
            });
        } catch (AccountingRefusal $e) {
            throw new OrganizationRefusal($e->getMessage());
        }
    }

    public function withdraw(Organization $org, string $mutualId, int $contractId, int $requestId): void
    {
        $mutual = $this->partner($org, $mutualId);
        try {
            $mutual->run(function () use ($org, $contractId, $requestId) {
                $c = CollectiveContract::where('organization_id', $org->id)->findOrFail($contractId);
                $this->contracts->withdrawRequest(CollectiveRequest::where('collective_contract_id', $c->id)->findOrFail($requestId));
            });
        } catch (AccountingRefusal $e) {
            throw new OrganizationRefusal($e->getMessage());
        }
    }

    private function partner(Organization $org, string $mutualId): Mutual
    {
        $ok = OrganizationMutualLink::where('organization_id', $org->id)->where('mutual_id', $mutualId)
            ->where('kind', 'employer_client')->where('status', 'active')->exists();
        abort_unless($ok, 404);

        return Mutual::findOrFail($mutualId);
    }
}
