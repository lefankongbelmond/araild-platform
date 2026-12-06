<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Tenant\ContributionSchedule;
use App\Models\Tenant\CoverageRule;
use App\Services\AccountingRefusal;
use App\Services\Tenant\RenewalService;
use App\Support\ArrearsPolicy;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Renouvellements à venir (écosystème, phase 3, lot P3 — 2026-12-12).
 * Lecture et export : A, E, C, T, U, K ; rappels : A, T, K (matrice TenantAccess).
 */
class RenewalController extends Controller
{
    use MutualContext;

    public function __construct(private RenewalService $renewals)
    {
    }

    public function index(Request $request)
    {
        abort_unless(RenewalService::ready(), 404);
        $days = RenewalService::window($request->get('jours'));
        $search = trim((string) $request->get('q')) ?: null;
        $dues = $this->renewals->dues($days, $search);

        return view('tenant.renewals.index', [
            'days'      => $days,
            'search'    => $search,
            'dues'      => $dues,
            'endings'   => $this->renewals->endings($days),
            'ages'      => $this->renewals->ageChanges($days),
            'sales'     => $this->renewals->salesEnding($days),
            'currency'  => $this->currency(),
            'grace'     => ArrearsPolicy::graceDays(),
            'lateCount' => ContributionSchedule::where('status', '!=', 'paid')->whereDate('due_date', '<', now()->toDateString())->count(),
            'categories' => array_map('__', CoverageRule::BENEFICIARY_CATEGORIES),
            'canRemind' => TenantAccess::can('renewals.remind'),
        ]);
    }

    public function remind(Request $request)
    {
        abort_unless(RenewalService::ready(), 404);
        $d = $request->validate(['members' => ['required', 'array', 'max:' . RenewalService::MAX_REMIND], 'members.*' => ['integer'],
            'jours' => ['nullable', 'integer']], ['members.required' => __('Choisissez au moins un adhérent.')]);
        $days = RenewalService::window($d['jours'] ?? null);
        try {
            [$sent, $noAccount, $already] = $this->renewals->remind($d['members'], $days, $request->user(), $this->currency());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Rappels envoyés : :sent. Sans compte MX-CONNECT relié (à relancer par SMS ou appel) : :none. Déjà rappelés : :already.',
            ['sent' => $sent, 'none' => $noAccount, 'already' => $already]));
    }

    public function export(Request $request)
    {
        abort_unless(RenewalService::ready(), 404);
        $days = RenewalService::window($request->get('jours'));
        $c = $this->currency();
        $m = fn (int $minor) => number_format($minor / (10 ** $c->minor_unit), $c->minor_unit, ',', '');
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [__('Code adhérent'), __('Nom'), __('Prénom'), __('Téléphone'), __('Prochaine échéance'), __('Échéances dans la période'),
            __('Reste à payer'), __('Devise'), __('Droits suspendus à partir du'), __('Déjà en retard'), __('Compte MX-CONNECT relié'), __('Dernier rappel')], ';');
        foreach ($this->renewals->dues($days, trim((string) $request->get('q')) ?: null) as $r) {
            fputcsv($out, [$r->member->member_code, $r->member->last_name, $r->member->first_name, $r->member->phone,
                $r->first_due->format('d/m/Y'), $r->count, $m($r->remaining), $c->code, $r->suspended_from->format('d/m/Y'),
                $r->late ? __('oui') : __('non'), $r->linked ? __('oui') : __('non'), $r->last_reminder?->format('d/m/Y') ?? ''], ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="renouvellements-' . $days . 'j-' . now()->format('Ymd') . '.csv"',
        ])->setPrivate();
    }
}
