<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Services\Organization\EmployerSpaceService;
use App\Services\OrganizationRefusal;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;

/**
 * Espace RH de l'entreprise (lot E2a — 2026-12-20) : contrats collectifs, salariés et statut de
 * couverture, demandes d'ajout et de retrait. Lecture : tous les rôles de l'entreprise ; demandes :
 * administrateur et gestionnaire RH. Les contrats sont lus dans chaque mutuelle partenaire.
 */
class EmployerController extends Controller
{
    public function __construct(private EmployerSpaceService $svc) {}

    public function index()
    {
        $org = OrganizationAccess::current()->organization;

        return view('organization.contracts.index', ['org' => $org, 'data' => $this->svc->contracts($org)]);
    }

    /** Appel de cotisation groupé émis par la mutuelle (lot E2b) : détail et versements enregistrés. */
    public function call(string $mutual, int $contract, int $call)
    {
        $org = OrganizationAccess::current()->organization;

        return view('organization.contracts.call', ['org' => $org, 'd' => $this->svc->call($org, $mutual, $contract, $call)]);
    }

    public function callExport(string $mutual, int $contract, int $call)
    {
        $org = OrganizationAccess::current()->organization;
        $csv = $this->svc->call($org, $mutual, $contract, $call, true);

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="appel-cotisation-' . $call . '.csv"'])->setPrivate();
    }

    public function show(string $mutual, int $contract)
    {
        $org = OrganizationAccess::current()->organization;

        return view('organization.contracts.show', ['org' => $org, 'd' => $this->svc->contract($org, $mutual, $contract),
            'canRequest' => OrganizationAccess::can('org.contracts.request')]);
    }

    public function request(Request $request, string $mutual, int $contract)
    {
        $org = OrganizationAccess::current()->organization;
        $kind = $request->input('kind') === 'remove' ? 'remove' : 'add';
        $d = $kind === 'add'
            ? $request->validate(['employee_number' => ['required', 'string', 'max:40'], 'last_name' => ['required', 'string', 'max:120'],
                'first_name' => ['required', 'string', 'max:120'], 'birth_date' => ['required', 'date', 'before:today'], 'sex' => ['required', 'in:M,F'],
                'phone' => ['nullable', 'string', 'max:20'], 'effective_on' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:1000']])
            : $request->validate(['worker_id' => ['required', 'integer'], 'effective_on' => ['nullable', 'date'], 'note' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $this->svc->request($org, $mutual, $contract, $kind, $d, $request->user('org')->name, $request->user('org')->id);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Demande envoyée à la mutuelle : elle l’appliquera après vérification.'));
    }

    public function withdraw(string $mutual, int $contract, int $requestId)
    {
        $org = OrganizationAccess::current()->organization;
        try {
            $this->svc->withdraw($org, $mutual, $contract, $requestId);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Demande retirée.'));
    }
}
