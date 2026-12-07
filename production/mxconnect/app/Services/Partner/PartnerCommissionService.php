<?php

namespace App\Services\Partner;

use App\Models\Central\BillingInvoice;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerCampaign;
use App\Models\Partner\PartnerCommission;
use App\Models\Partner\PartnerCommissionPayment;
use App\Models\Partner\PartnerCommissionRule;
use App\Models\Partner\PartnerMutualLink;
use App\Models\Partner\PartnerPayout;
use App\Services\OrganizationRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6, lots PA3-PA4 (VERSION 2027.01.01) : commissions et bonus des partenaires.
 *  - Base : factures d'abonnement PAYÉES des mutuelles rattachées au partenaire à la date de début de la période
 *    facturée, dans la durée de récurrence de la grille. Aucun taux par défaut : sans grille, aucune commission.
 *  - Une commission par facture ; montant arrondi à l'unité inférieure, dans la devise de la facture.
 *  - Facture annulée : commission annulée, ou « à régulariser » si elle était déjà payée.
 *  - Validation par l'équipe ; paiement ENREGISTRÉ par une autre personne que celle qui a validé.
 *  - Bonus de campagne : nouvelles mutuelles clientes ayant PAYÉ une facture pendant la période.
 */
class PartnerCommissionService
{
    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('partner_commissions');
        } catch (\Throwable) {
            return false;
        }
    }

    // ------------------------------------------------------------------ grille

    /** Ligne de grille en vigueur à cette date : celle de l'offre d'abord, sinon la ligne générale ; la plus récente gagne. */
    public function ruleFor(?int $planId, string $date): ?PartnerCommissionRule
    {
        $q = fn ($plan) => PartnerCommissionRule::query()
            ->when($plan, fn ($x) => $x->where('billing_plan_id', $plan), fn ($x) => $x->whereNull('billing_plan_id'))
            ->whereDate('valid_from', '<=', $date)
            ->where(fn ($x) => $x->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date))
            ->orderByDesc('valid_from')->orderByDesc('id')->first();

        return ($planId ? $q($planId) : null) ?? $q(null);
    }

    public function saveRule(array $d, ?string $by): PartnerCommissionRule
    {
        $rate = (int) round(((float) str_replace(',', '.', (string) $d['rate'])) * 100);
        if ($rate <= 0 || $rate > 5000) {
            throw new OrganizationRefusal(__('Le taux doit être compris entre 0,01 % et 50 %.'));
        }

        return PartnerCommissionRule::create(['billing_plan_id' => ($d['billing_plan_id'] ?? null) ?: null, 'rate_bp' => $rate,
            'recurrence_months' => (int) $d['recurrence_months'], 'valid_from' => $d['valid_from'], 'note' => $d['note'] ?? null, 'created_by_name' => $by]);
    }

    /** Une ligne de grille n'est jamais modifiée : on la termine (les commissions déjà calculées ne changent pas). */
    public function endRule(PartnerCommissionRule $r, string $date): void
    {
        if (Carbon::parse($date)->lt($r->valid_from)) {
            throw new OrganizationRefusal(__('La date de fin ne peut pas précéder la date de début.'));
        }
        $r->update(['valid_to' => $date]);
    }

    // ------------------------------------------------------------------ calcul

    /** Calcule les commissions dues (idempotent) et répercute les factures annulées. */
    public function computeDue(int $limit = 500): array
    {
        $created = 0;
        $invoices = BillingInvoice::with('subscription:id,billing_plan_id', 'subscription.plan:id,currency_id')
            ->where('status', 'paid')->whereNotNull('paid_on')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('partner_commissions')->whereColumn('partner_commissions.billing_invoice_id', 'billing_invoices.id'))
            ->orderBy('id')->limit($limit)->get();
        foreach ($invoices as $inv) {
            $start = ($inv->period_start ?? $inv->issued_on)->toDateString();
            $link = PartnerRelationsService::partnerAt($inv->mutual_id, $start);
            if (! $link || $link->organization?->status === 'suspended') {
                continue;
            }
            $rule = $this->ruleFor($inv->subscription?->billing_plan_id, $inv->paid_on->toDateString());
            if (! $rule || Carbon::parse($start)->gte($link->started_on->copy()->addMonthsNoOverflow($rule->recurrence_months))) {
                continue;
            }
            $amount = intdiv((int) $inv->amount_minor * $rule->rate_bp, 10000);
            $currency = $inv->currency_id ?? $inv->subscription?->plan?->currency_id;
            if ($amount <= 0 || ! $currency) {
                continue;
            }
            $created += DB::connection('central')->table('partner_commissions')->insertOrIgnore([
                'organization_id' => $link->organization_id, 'kind' => 'commission', 'billing_invoice_id' => $inv->id,
                'partner_mutual_link_id' => $link->id, 'mutual_id' => $inv->mutual_id, 'invoice_number' => $inv->number,
                'base_minor' => (int) $inv->amount_minor, 'partner_commission_rule_id' => $rule->id, 'rate_bp' => $rule->rate_bp,
                'amount_minor' => $amount, 'currency_id' => $currency, 'earned_on' => $inv->paid_on->toDateString(),
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Factures annulées après coup.
        $voided = PartnerCommission::where('kind', 'commission')->whereIn('status', ['pending', 'validated', 'paid'])
            ->whereIn('billing_invoice_id', BillingInvoice::where('status', 'void')->select('id'))->get();
        foreach ($voided as $c) {
            $c->update(['status' => $c->status === 'paid' ? 'to_recover' : 'cancelled', 'cancel_reason' => 'Facture annulée']);
        }

        return ['created' => $created, 'voided' => $voided->count()];
    }

    public function validate(array $ids, int $userId, string $name): int
    {
        return PartnerCommission::whereIn('id', $ids)->where('status', 'pending')
            ->update(['status' => 'validated', 'validated_by_id' => $userId, 'validated_by_name' => $name, 'validated_at' => now()]);
    }

    public function cancel(PartnerCommission $c, string $reason): void
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw new OrganizationRefusal(__('Indiquez le motif de l’annulation (5 caractères au moins).'));
        }
        if (! in_array($c->status, ['pending', 'validated'], true)) {
            throw new OrganizationRefusal(__('Seule une commission à valider ou à payer peut être annulée.'));
        }
        $c->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
    }

    /** Paiement enregistré d'un ensemble de commissions validées (même partenaire, même devise). */
    public function pay(Organization $org, array $ids, array $d, int $userId, string $name): PartnerCommissionPayment
    {
        if (mb_strlen(trim((string) ($d['reference'] ?? ''))) < 3) {
            throw new OrganizationRefusal(__('La référence du paiement est obligatoire.'));
        }
        if (Carbon::parse($d['paid_on'])->isFuture()) {
            throw new OrganizationRefusal(__('La date de paiement ne peut pas être dans le futur.'));
        }

        return DB::connection('central')->transaction(function () use ($org, $ids, $d, $userId, $name) {
            $items = PartnerCommission::where('organization_id', $org->id)->whereIn('id', $ids)->lockForUpdate()->get();
            if ($items->isEmpty() || $items->count() !== count(array_unique($ids))) {
                throw new OrganizationRefusal(__('Sélectionnez des commissions de ce partenaire.'));
            }
            if ($items->contains(fn ($c) => $c->status !== 'validated')) {
                throw new OrganizationRefusal(__('Seules des commissions validées peuvent être payées.'));
            }
            if ($items->pluck('currency_id')->unique()->count() > 1) {
                throw new OrganizationRefusal(__('Un paiement ne mélange pas les devises : payez chaque devise séparément.'));
            }
            if ($items->contains(fn ($c) => (int) $c->validated_by_id === $userId)) {
                throw new OrganizationRefusal(__('Une autre personne que celle qui a validé doit enregistrer le paiement.'));
            }
            $total = (int) $items->sum('amount_minor');
            $payoutId = null;
            if ($d['method'] === 'campay') {
                $po = PartnerPayout::where('organization_id', $org->id)->whereKey((int) ($d['partner_payout_id'] ?? 0))->where('status', 'paid')->lockForUpdate()->first();
                if (! $po || PartnerCommissionPayment::where('partner_payout_id', $po->id)->exists()) {
                    throw new OrganizationRefusal(__('Choisissez un versement CamPay effectué à ce partenaire et pas encore utilisé.'));
                }
                if ((int) $po->amount_minor !== $total || \App\Models\Central\Currency::whereKey($items->first()->currency_id)->value('code') !== 'XAF') {
                    throw new OrganizationRefusal(__('Le versement CamPay doit être du même montant (en XAF) que les commissions choisies.'));
                }
                $payoutId = $po->id;
            }
            $p = PartnerCommissionPayment::create(['organization_id' => $org->id, 'currency_id' => $items->first()->currency_id, 'amount_minor' => $total,
                'method' => $d['method'], 'reference' => mb_substr($d['reference'], 0, 120), 'paid_on' => $d['paid_on'], 'partner_payout_id' => $payoutId,
                'recorded_by_id' => $userId, 'recorded_by_name' => $name]);
            PartnerCommission::whereIn('id', $items->pluck('id'))->update(['status' => 'paid', 'partner_commission_payment_id' => $p->id, 'updated_at' => now()]);

            return $p;
        });
    }

    /** Portefeuille par devise : [currency_id => [pending, validated, paid, to_recover]]. */
    public function wallet(int $orgId): array
    {
        $out = [];
        PartnerCommission::where('organization_id', $orgId)->selectRaw('currency_id, status, sum(amount_minor) total')
            ->groupBy('currency_id', 'status')->get()
            ->each(function ($r) use (&$out) {
                $out[$r->currency_id] ??= ['pending' => 0, 'validated' => 0, 'paid' => 0, 'to_recover' => 0, 'cancelled' => 0];
                $out[$r->currency_id][$r->status] = (int) $r->total;
            });

        return $out;
    }

    // ------------------------------------------------------------------ campagnes (PA4)

    /** Nouvelles mutuelles clientes (rattachées pendant la période) ayant PAYÉ une facture pendant la période. */
    public function campaignProgress(PartnerCampaign $c, int $orgId): int
    {
        $from = $c->starts_on->toDateString();
        $to = $c->ends_on->toDateString();
        $mutuals = PartnerMutualLink::where('organization_id', $orgId)->whereDate('started_on', '>=', $from)->whereDate('started_on', '<=', $to)->pluck('mutual_id')->unique();

        return $mutuals->isEmpty() ? 0 : BillingInvoice::whereIn('mutual_id', $mutuals)->where('status', 'paid')
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->distinct()->count('mutual_id');
    }

    public function campaignOrgs(PartnerCampaign $c)
    {
        return Organization::where('type', 'partner')->when($c->organization_id, fn ($q) => $q->whereKey($c->organization_id))->orderBy('name')->get();
    }

    /** Clôture après la fin : bonus « à valider » pour chaque partenaire ayant atteint l'objectif. Une seule fois. */
    public function closeCampaign(PartnerCampaign $c): int
    {
        if ($c->status !== 'active') {
            throw new OrganizationRefusal(__('Cette campagne n’est plus en cours.'));
        }
        if ($c->ends_on->gte(today())) {
            throw new OrganizationRefusal(__('Une campagne se clôture après sa date de fin.'));
        }

        return DB::connection('central')->transaction(function () use ($c) {
            $c = PartnerCampaign::whereKey($c->id)->lockForUpdate()->firstOrFail();
            if ($c->status !== 'active') {
                throw new OrganizationRefusal(__('Cette campagne n’est plus en cours.'));
            }
            $n = 0;
            foreach ($this->campaignOrgs($c) as $org) {
                if ($org->status === 'active' && $this->campaignProgress($c, $org->id) >= $c->target_clients) {
                    $n += DB::connection('central')->table('partner_commissions')->insertOrIgnore([
                        'organization_id' => $org->id, 'kind' => 'bonus', 'partner_campaign_id' => $c->id, 'amount_minor' => $c->bonus_minor,
                        'currency_id' => $c->currency_id, 'earned_on' => $c->ends_on->toDateString(), 'status' => 'pending',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $c->update(['status' => 'closed', 'closed_at' => now()]);

            return $n;
        });
    }

    // ------------------------------------------------------------------ relevé mensuel (PA4)

    /** Relevé d'un mois : gagné (date de paiement de la facture), payé, et solde à payer fin de mois, par devise. */
    public function statement(int $orgId, string $month): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $earned = PartnerCommission::with('currency', 'campaign:id,name')->where('organization_id', $orgId)
            ->whereBetween('earned_on', [$start->toDateString(), $end->toDateString()])->orderBy('earned_on')->get();
        $payments = PartnerCommissionPayment::with('currency')->where('organization_id', $orgId)
            ->whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])->orderBy('paid_on')->get();
        $totals = [];
        foreach ($earned->where('status', '!=', 'cancelled') as $c) {
            $totals[$c->currency_id] ??= ['earned' => 0, 'paid' => 0, 'due' => 0];
            $totals[$c->currency_id]['earned'] += $c->amount_minor;
        }
        foreach ($payments as $p) {
            $totals[$p->currency_id] ??= ['earned' => 0, 'paid' => 0, 'due' => 0];
            $totals[$p->currency_id]['paid'] += $p->amount_minor;
        }
        // Solde à payer fin de mois : gagné jusqu'au dernier jour, ni payé avant, ni annulé.
        PartnerCommission::where('organization_id', $orgId)->whereDate('earned_on', '<=', $end->toDateString())
            ->whereIn('status', ['pending', 'validated', 'paid', 'to_recover'])
            ->where(fn ($q) => $q->whereNull('partner_commission_payment_id')->orWhereIn('partner_commission_payment_id',
                PartnerCommissionPayment::where('organization_id', $orgId)->whereDate('paid_on', '>', $end->toDateString())->select('id')))
            ->selectRaw('currency_id, sum(amount_minor) total')->groupBy('currency_id')->get()
            ->each(function ($r) use (&$totals) {
                $totals[$r->currency_id] ??= ['earned' => 0, 'paid' => 0, 'due' => 0];
                $totals[$r->currency_id]['due'] = (int) $r->total;
            });

        return ['month' => $month, 'start' => $start, 'end' => $end, 'earned' => $earned, 'payments' => $payments, 'totals' => $totals];
    }
}
