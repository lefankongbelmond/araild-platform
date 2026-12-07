<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Central\Currency;
use App\Models\Partner\PartnerCommission;
use App\Models\Partner\PartnerCommissionPayment;
use App\Models\Partner\PartnerMutualLink;
use App\Models\Partner\PartnerProfile;
use App\Services\Organization\EmployerIndicatorsService;
use App\Services\Organization\EmployerSpaceService;
use App\Services\Organization\FederationIndicatorsService;
use App\Services\Partner\PartnerCommissionService;
use App\Services\Partner\PartnerProgramService;
use App\Services\Partner\PartnerRelationsService;
use App\Support\OrganizationApi;
use Illuminate\Http\Request;

/**
 * API des organisations v1 (lot I1). Réutilise les services des espaces (mêmes définitions, mêmes règles de
 * confidentialité). Le type d'organisation est vérifié en plus de la portée.
 */
class OrganizationApiController extends Controller
{
    private function token(Request $r)
    {
        return $r->attributes->get('org_api_token');
    }

    private function json(array $data)
    {
        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function year(Request $r): int
    {
        $y = (int) $r->query('annee', now()->year);

        return in_array($y, [now()->year, now()->year - 1, now()->year - 2], true) ? $y : now()->year;
    }

    private function type(Request $r, string $type)
    {
        $org = $this->token($r)->organization;
        abort_unless($org->type === $type, 403);

        return $org;
    }

    private static function currencies(array $ids): array
    {
        return Currency::whereIn('id', array_filter($ids))->get(['id', 'code', 'minor_unit'])
            ->mapWithKeys(fn ($c) => [$c->id => ['code' => $c->code, 'minor_unit' => (int) $c->minor_unit]])->all();
    }

    public function openapi()
    {
        return response()->json(OrganizationApi::spec(), 200, ['Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    public function me(Request $r)
    {
        $t = $this->token($r);

        return $this->json(['organization' => ['id' => $t->organization->id, 'name' => $t->organization->name, 'type' => $t->organization->type],
            'token' => ['name' => $t->name, 'prefix' => $t->prefix, 'scopes' => $t->scopes, 'expires_at' => $t->expires_at->toIso8601String()]]);
    }

    public function federationIndicators(Request $r, FederationIndicatorsService $svc)
    {
        $d = $svc->build($this->type($r, 'federation'), $this->year($r));
        $rows = array_map(fn ($row) => $row['state'] === 'ok' ? $row : array_intersect_key($row, array_flip(['id', 'name', 'state', 'currency_id', 'suspended'])), $d['rows']);

        return $this->json(['year' => $d['year'], 'computed_at' => $d['computed_at'], 'threshold' => FederationIndicatorsService::THRESHOLD,
            'totals' => $d['totals'], 'mutuals' => array_values($rows),
            'currencies' => self::currencies(array_merge(array_column($d['rows'], 'currency_id'), array_keys($d['totals']['by_currency'] ?? [])))]);
    }

    public function employerIndicators(Request $r, EmployerIndicatorsService $svc)
    {
        $d = $svc->build($this->type($r, 'employer'), $this->year($r));

        return $this->json(['year' => $d['year'], 'computed_at' => $d['computed_at'], 'totals' => $d['totals'],
            'currencies' => self::currencies(array_keys($d['totals']['by_currency'] ?? []))]);
    }

    public function employerContracts(Request $r, EmployerSpaceService $svc)
    {
        $d = $svc->contracts($this->type($r, 'employer'));
        $rows = array_map(fn ($c) => ['mutual_id' => $c['mutual_id'], 'mutual' => $c['mutual'], 'contract_id' => $c['id'], 'reference' => $c['reference'],
            'formula' => $c['formula'], 'employer_share_percent' => $c['pct'], 'status' => $c['status'], 'starts_on' => $c['starts_on'],
            'active_workers' => $c['workers'], 'pending_requests' => $c['pending']], $d['rows']);

        return $this->json(['contracts' => $rows, 'unavailable_mutuals' => $d['errors']]);
    }

    public function partnerSummary(Request $r, PartnerProgramService $program)
    {
        $org = $this->type($r, 'partner');
        $p = PartnerProgramService::ready() ? PartnerProfile::where('organization_id', $org->id)->first() : null;

        return $this->json([
            'code' => $p?->code, 'code_status' => $p?->status, 'link' => $p?->link(),
            'stats' => $p ? $program->stats($org->id) : null,
            'leads' => $p ? $program->leads($org->id)->map(fn ($l) => ['date' => substr((string) $l->created_at, 0, 10), 'status' => $l->status, 'members_range' => $l->members_range])->values() : [],
            'clients' => PartnerRelationsService::ready() ? PartnerMutualLink::with('mutual:id,name')->where('organization_id', $org->id)->orderByDesc('started_on')->get()
                ->map(fn ($l) => ['mutual' => $l->mutual?->name, 'status' => $l->status, 'started_on' => $l->started_on->toDateString(), 'ended_on' => $l->ended_on?->toDateString()])->values() : [],
        ]);
    }

    public function partnerCommissions(Request $r, PartnerCommissionService $svc)
    {
        $org = $this->type($r, 'partner');
        if (! PartnerCommissionService::ready()) {
            return $this->json(['wallet' => [], 'commissions' => [], 'payments' => []]);
        }
        $page = PartnerCommission::where('organization_id', $org->id)->latest('earned_on')->latest('id')->paginate(50);
        $wallet = $svc->wallet($org->id);

        return $this->json([
            'wallet' => $wallet, 'currencies' => self::currencies(array_keys($wallet)),
            'commissions' => collect($page->items())->map(fn ($c) => ['id' => $c->id, 'kind' => $c->kind, 'invoice' => $c->invoice_number, 'campaign_id' => $c->partner_campaign_id,
                'base_minor' => $c->base_minor, 'rate_bp' => $c->rate_bp, 'amount_minor' => $c->amount_minor, 'currency_id' => $c->currency_id,
                'earned_on' => $c->earned_on->toDateString(), 'status' => $c->status])->values(),
            'pagination' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'payments' => PartnerCommissionPayment::where('organization_id', $org->id)->latest('paid_on')->limit(50)->get()
                ->map(fn ($p) => ['paid_on' => $p->paid_on->toDateString(), 'amount_minor' => $p->amount_minor, 'currency_id' => $p->currency_id, 'method' => $p->method, 'reference' => $p->reference])->values(),
        ]);
    }
}
