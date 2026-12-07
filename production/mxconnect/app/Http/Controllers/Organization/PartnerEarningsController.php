<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Central\Currency;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerCampaign;
use App\Models\Partner\PartnerCommission;
use App\Models\Partner\PartnerCommissionPayment;
use App\Services\Partner\PartnerCommissionService;
use App\Support\OrganizationAccess;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;

/** Espace partenaire (lots PA3-PA4) : commissions, relevé mensuel, campagnes. Montants par devise, jamais convertis. */
class PartnerEarningsController extends Controller
{
    public function commissions(PartnerCommissionService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(PartnerCommissionService::ready(), 404);
        $wallet = $svc->wallet($org->id);

        return view('organization.partner-commissions', [
            'org' => $org, 'wallet' => $wallet, 'currencies' => Currency::whereIn('id', array_keys($wallet))->get()->keyBy('id'),
            'items' => PartnerCommission::with('currency', 'campaign:id,name')->where('organization_id', $org->id)->latest('earned_on')->latest('id')->paginate(40),
            'payments' => PartnerCommissionPayment::with('currency')->where('organization_id', $org->id)->latest('paid_on')->limit(20)->get(),
        ]);
    }

    public static function months(): array
    {
        $out = [];
        for ($i = 0; $i < 24; $i++) {
            $m = now()->startOfMonth()->subMonthsNoOverflow($i);
            $out[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }

        return $out;
    }

    private function month(Request $request): string
    {
        $m = (string) $request->query('mois');

        return array_key_exists($m, self::months()) ? $m : now()->format('Y-m');
    }

    public function statement(Request $request, PartnerCommissionService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(PartnerCommissionService::ready(), 404);
        $st = $svc->statement($org->id, $this->month($request));

        return view('organization.partner-statement', ['org' => $org, 'st' => $st, 'months' => self::months(),
            'currencies' => Currency::whereIn('id', array_keys($st['totals']))->get()->keyBy('id')]);
    }

    public function export(Request $request, PartnerCommissionService $svc)
    {
        return self::download(OrganizationAccess::current()->organization, $this->month($request), $svc, $request->query('format') === 'csv');
    }

    /** Relevé en Excel (repli CSV) ; partagé avec le super-admin. */
    public static function download(Organization $org, string $month, PartnerCommissionService $svc, bool $csv = false)
    {
        $st = $svc->statement($org->id, $month);
        $cur = Currency::whereIn('id', array_keys($st['totals']))->get()->keyBy('id');
        $major = fn ($minor, $c) => $c ? round($minor / (10 ** $c->minor_unit), (int) $c->minor_unit) : $minor;
        $summary = [[__('Relevé partenaire'), $org->name], [__('Mois'), $month], [__('Établi le'), now()->format('d/m/Y H:i')], [],
            [__('Devise'), __('Gagné dans le mois'), __('Payé dans le mois'), __('Reste à payer en fin de mois')]];
        foreach ($st['totals'] as $cid => $t) {
            $c = $cur[$cid] ?? null;
            $summary[] = [$c?->code ?? '—', $major($t['earned'], $c), $major($t['paid'], $c), $major($t['due'], $c)];
        }
        $lines = [[__('Date'), __('Type'), __('Facture ou campagne'), __('Base'), __('Taux (%)'), __('Montant'), __('Devise'), __('État')]];
        foreach ($st['earned'] as $e) {
            $c = $e->currency;
            $lines[] = [$e->earned_on->format('d/m/Y'), __(PartnerCommission::KINDS[$e->kind] ?? $e->kind), $e->kind === 'bonus' ? ($e->campaign?->name ?? '') : $e->invoice_number,
                $major($e->base_minor, $c), $e->rate_bp ? round($e->rate_bp / 100, 2) : '', $major($e->amount_minor, $c), $c?->code, __(PartnerCommission::STATUSES[$e->status] ?? $e->status)];
        }
        $pays = [[__('Date'), __('Moyen'), __('Référence'), __('Montant'), __('Devise')]];
        foreach ($st['payments'] as $p) {
            $pays[] = [$p->paid_on->format('d/m/Y'), __(PartnerCommissionPayment::METHODS[$p->method] ?? $p->method), $p->reference, $major($p->amount_minor, $p->currency), $p->currency?->code];
        }
        $sheets = [__('Synthèse') => $summary, __('Commissions et bonus') => $lines, __('Paiements') => $pays];
        $name = 'releve-partenaire-' . \Illuminate\Support\Str::slug($org->name) . '-' . $month;
        if ($csv || ! SimpleXlsx::available()) {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($sheets as $sheet => $rows) {
                fputcsv($out, [$sheet], ';');
                foreach ($rows as $r) {
                    fputcsv($out, $r, ';');
                }
                fputcsv($out, [], ';');
            }
            rewind($out);

            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$name}.csv\""])->setPrivate();
        }

        return response(SimpleXlsx::build($sheets), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$name}.xlsx\""])->setPrivate();
    }

    public function campaigns(PartnerCommissionService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(PartnerCommissionService::ready(), 404);
        $list = PartnerCampaign::with('currency')->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $org->id))
            ->whereIn('status', ['active', 'closed'])->latest('starts_on')->limit(30)->get();

        return view('organization.partner-campaigns', ['org' => $org, 'campaigns' => $list,
            'progress' => $list->mapWithKeys(fn ($c) => [$c->id => $svc->campaignProgress($c, $org->id)]),
            'bonuses' => PartnerCommission::where('organization_id', $org->id)->where('kind', 'bonus')->pluck('status', 'partner_campaign_id')]);
    }
}
