<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Audit trail viewer (CDC §25). Reads the owen-it `audits` table in the tenant DB.
 * Restricted to admin/controller/security roles — the audit log is sensitive.
 */
class AuditController extends Controller
{
    /** Événements du journal (owen-it) : libellés affichés. */
    public const EVENTS = ['created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression', 'restored' => 'Restauration'];

    /** Objets suivis par le journal (nom de la classe) : libellés affichés ; un objet absent garde son nom technique. */
    public const OBJECTS = [
        'Member' => 'Adhérent', 'Subscription' => 'Souscription', 'User' => 'Compte du personnel', 'CareClaim' => 'Recours',
        'Prestation' => 'Prestation', 'Reimbursement' => 'Remboursement', 'ProviderInvoice' => 'Facture d’établissement',
        'ProviderConvention' => 'Convention d’établissement', 'Preauthorization' => 'Accord préalable', 'Prescription' => 'Ordonnance',
        'Dispensation' => 'Délivrance en pharmacie', 'Medicine' => 'Médicament', 'ActType' => 'Acte de soins',
        'CoverageRule' => 'Garantie d’une formule', 'CoverageLimit' => 'Plafond d’une formule', 'WaitingPeriod' => 'Délai de carence',
        'CoverageException' => 'Dérogation', 'FormulaMigration' => 'Changement de formule', 'AccountingEntry' => 'Écriture comptable',
        'Budget' => 'Budget', 'BudgetLine' => 'Ligne de budget', 'CollectionCancellation' => 'Annulation d’encaissement',
        'MemberChangeRequest' => 'Demande d’un adhérent', 'Complaint' => 'Réclamation', 'Incident' => 'Incident', 'Risk' => 'Risque',
        'Antenna' => 'Antenne',
    ];

    public function index(Request $request)
    {
        \App\Support\TenantAccess::authorize();

        $type = $request->get('type');

        $query = DB::table('audits')->orderByDesc('created_at');
        if ($type) {
            $query->where('auditable_type', 'like', "%{$type}%");
        }

        $audits = $query->paginate(40)->withQueryString();

        // Distinct model types present, for the filter.
        $types = DB::table('audits')->select('auditable_type')->distinct()->pluck('auditable_type')
            ->map(fn ($t) => class_basename($t))->unique()->values();

        // Accès aux données de santé et opérations sensibles tracées dans audit_logs (2026-11-22).
        $access = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
            $access = DB::table('audit_logs')->whereIn('action', [\App\Support\HealthAccessLog::ACTION, 'test_data_reset', 'identity_updated'])->orderByDesc('occurred_at')->limit(50)->get();
            $names = \App\Models\Tenant\User::whereIn('id', $access->pluck('user_id')->filter()->unique())->get()
                ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name . ' ' . $u->last_name)]);
            $access = $access->map(fn ($a) => (object) ((array) $a + ['who' => $names[$a->user_id] ?? null]));
        }

        // Noms des personnes du personnel (au lieu de « #12 »).
        $people = \App\Models\Tenant\User::whereIn('id', collect($audits->items())->pluck('user_id')->filter()->unique())->get()
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name . ' ' . $u->last_name)]);
        $events = array_map('__', self::EVENTS);
        $objects = array_map('__', self::OBJECTS);

        return view('tenant.audit.index', compact('audits', 'types', 'type', 'access', 'people', 'events', 'objects'));
    }
}
