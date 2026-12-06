<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Central\CareProvider;
use App\Models\Tenant\HospitalStay;
use App\Services\AccountingRefusal;
use App\Services\Tenant\HospitalStayService;
use App\Support\HealthAccessLog;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Hospitalisations (écosystème, phase 3, lot P4 — 2026-12-13), côté mutuelle.
 * Séjours ouverts par les établissements depuis le portail. Lecture : A, C, B, D (une hospitalisation
 * est une donnée de santé) ; sortie et annulation (corrections) : A, B.
 */
class HospitalStayController extends Controller
{
    use MutualContext;

    public function __construct(private HospitalStayService $stays)
    {
    }

    public function index(Request $request)
    {
        abort_unless(HospitalStayService::ready(), 404);
        $status = in_array($request->get('statut'), ['open', 'discharged', 'cancelled', 'all'], true) ? $request->get('statut') : 'open';
        $search = trim((string) $request->get('q')) ?: null;
        $q = HospitalStay::with(['member', 'dependent'])
            ->withSum(['prestations as mutual_sum' => fn ($w) => $w->where('status', '!=', 'rejected')], 'mutual_part_minor')
            ->withCount(['prestations as care_count' => fn ($w) => $w->where('status', '!=', 'rejected')]);
        if ($status !== 'all') {
            $q->where('status', $status);
        }
        if ($search) {
            $q->where(fn ($w) => $w->where('reference', 'like', '%' . $search . '%')
                ->orWhereHas('member', fn ($m) => $m->where('member_code', 'like', '%' . $search . '%')
                    ->orWhere('last_name', 'like', '%' . $search . '%')->orWhere('first_name', 'like', '%' . $search . '%')));
        }
        $stays = $q->orderByDesc('admitted_on')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('tenant.stays.index', [
            'stays' => $stays, 'status' => $status, 'search' => $search, 'currency' => $this->currency(),
            'providers' => $this->providerNames($stays->pluck('care_provider_id')->all()),
            'counts' => HospitalStay::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(int $stay)
    {
        abort_unless(HospitalStayService::ready(), 404);
        $s = HospitalStay::with(['member', 'dependent'])->findOrFail($stay);
        HealthAccessLog::record('hospital_stay', $s->id);

        return view('tenant.stays.show', [
            'stay' => $s, 'currency' => $this->currency(), 'totals' => $this->stays->totals($s),
            'prestations' => $s->prestations()->with('actType')->orderBy('care_date')->orderBy('id')->get(),
            'overlaps' => $this->stays->overlaps($s),
            'providers' => $this->providerNames(array_merge([$s->care_provider_id], $this->stays->overlaps($s)->pluck('care_provider_id')->all())),
            'canEdit' => TenantAccess::can('stays.discharge'),
        ]);
    }

    public function discharge(Request $request, int $stay)
    {
        $s = HospitalStay::findOrFail($stay);
        $d = $request->validate(['discharged_on' => ['required', 'date']]);
        try {
            $this->stays->discharge($s, $d['discharged_on'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Sortie enregistrée.'));
    }

    public function cancel(Request $request, int $stay)
    {
        $s = HospitalStay::findOrFail($stay);
        $d = $request->validate(['note' => ['required', 'string', 'max:300']]);
        try {
            $this->stays->cancel($s, $d['note'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Séjour annulé.'));
    }

    private function providerNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids === [] ? [] : CareProvider::on('central')->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
