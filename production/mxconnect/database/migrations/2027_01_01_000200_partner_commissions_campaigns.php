<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6, lots PA3 et PA4 (VERSION 2027.01.01) : grille de commissions (aucun taux par défaut), commissions
 * calculées sur les factures d'abonnement PAYÉES des mutuelles rattachées, validation et paiements enregistrés,
 * campagnes à bonus sur les ventes payées. Tables CENTRALES. Montants toujours dans la devise de la facture.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');

        if (! $s->hasTable('partner_commission_rules')) {
            $s->create('partner_commission_rules', function (Blueprint $t) {
                $t->id();
                $t->foreignId('billing_plan_id')->nullable()->constrained('billing_plans')->nullOnDelete();   // null = toutes les offres
                $t->unsignedInteger('rate_bp');                    // taux en points de base : 1000 = 10 %
                $t->unsignedSmallInteger('recurrence_months')->default(12);   // factures dont la période commence dans les N mois du rattachement
                $t->date('valid_from');
                $t->date('valid_to')->nullable();
                $t->string('note', 255)->nullable();
                $t->string('created_by_name', 160)->nullable();
                $t->timestamps();
            });
        }

        if (! $s->hasTable('partner_campaigns')) {
            $s->create('partner_campaigns', function (Blueprint $t) {
                $t->id();
                $t->string('name', 160);
                $t->text('description')->nullable();
                $t->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();   // null = tous les partenaires
                $t->date('starts_on');
                $t->date('ends_on');
                $t->unsignedInteger('target_clients');            // nouvelles mutuelles clientes ayant payé une 1re facture
                $t->unsignedBigInteger('bonus_minor');
                $t->foreignId('currency_id')->constrained('currencies');
                $t->string('status', 10)->default('active');       // active | closed | cancelled
                $t->timestamp('closed_at')->nullable();
                $t->string('created_by_name', 160)->nullable();
                $t->timestamps();
            });
        }

        if (! $s->hasTable('partner_commission_payments')) {
            $s->create('partner_commission_payments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->foreignId('currency_id')->constrained('currencies');
                $t->unsignedBigInteger('amount_minor');
                $t->string('method', 10);                          // mtn | orange | bank | campay | other
                $t->string('reference', 120);
                $t->date('paid_on');
                $t->unsignedBigInteger('partner_payout_id')->nullable()->unique();   // versement CamPay déjà effectué
                $t->unsignedBigInteger('recorded_by_id');
                $t->string('recorded_by_name', 160);
                $t->timestamps();
            });
        }

        if (! $s->hasTable('partner_commissions')) {
            $s->create('partner_commissions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('kind', 10)->default('commission');     // commission | bonus
                $t->unsignedBigInteger('billing_invoice_id')->nullable()->unique();   // une commission par facture
                $t->unsignedBigInteger('partner_campaign_id')->nullable();
                $t->unsignedBigInteger('partner_mutual_link_id')->nullable();
                $t->string('mutual_id')->nullable();
                $t->string('invoice_number', 24)->nullable();
                $t->unsignedBigInteger('base_minor')->default(0);  // montant de la facture
                $t->unsignedBigInteger('partner_commission_rule_id')->nullable();
                $t->unsignedInteger('rate_bp')->nullable();
                $t->unsignedBigInteger('amount_minor');
                $t->foreignId('currency_id')->constrained('currencies');
                $t->date('earned_on');                             // date de paiement de la facture (ou de clôture de la campagne)
                $t->string('status', 12)->default('pending');      // pending | validated | paid | cancelled | to_recover
                $t->unsignedBigInteger('validated_by_id')->nullable();
                $t->string('validated_by_name', 160)->nullable();
                $t->timestamp('validated_at')->nullable();
                $t->string('cancel_reason', 255)->nullable();
                $t->unsignedBigInteger('partner_commission_payment_id')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status']);
                $t->unique(['partner_campaign_id', 'organization_id'], 'pc_campaign_org_unique');
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('partner_commissions');
        $s->dropIfExists('partner_commission_payments');
        $s->dropIfExists('partner_campaigns');
        $s->dropIfExists('partner_commission_rules');
    }
};
