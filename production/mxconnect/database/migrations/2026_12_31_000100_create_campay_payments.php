<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Passerelle CamPay (Mobile Money Cameroun) pour les ventes d'ARAILD (VERSION 2026.12.31) : factures d'abonnement
 * des mutuelles, boosters (publications sponsorisées) et versements aux partenaires. Tables CENTRALES.
 * Les cotisations des adhérents NE passent PAS par ici : elles restent encaissées par chaque mutuelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');

        if (! $s->hasTable('payment_gateway_settings')) {
            $s->create('payment_gateway_settings', function (Blueprint $t) {
                $t->string('gateway', 20)->primary();               // 'campay'
                $t->string('mode', 8)->default('demo');             // demo | live
                $t->text('app_username')->nullable();               // chiffré (APP_KEY)
                $t->text('app_password')->nullable();               // chiffré (APP_KEY)
                $t->boolean('billing_enabled')->default(false);     // factures d'abonnement
                $t->boolean('boosters_enabled')->default(false);    // publications sponsorisées
                $t->boolean('payouts_enabled')->default(false);     // versements aux partenaires
                $t->string('updated_by_name', 160)->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
            });
        }

        if (! $s->hasTable('campay_transactions')) {
            $s->create('campay_transactions', function (Blueprint $t) {
                $t->id();
                $t->string('external_reference', 40)->unique();     // généré par MX-CONNECT
                $t->string('reference', 80)->nullable()->unique();  // renvoyé par CamPay
                $t->string('direction', 10);                        // collect | withdraw
                $t->string('purpose', 30);                          // billing_invoice | sponsorship | partner_payout
                $t->string('subject_id', 40);
                $t->unsignedBigInteger('amount_minor');             // XAF : francs entiers
                $t->string('currency', 3)->default('XAF');
                $t->string('phone', 20);
                $t->string('mode', 8);                              // demo | live au moment de la demande
                $t->string('status', 12)->default('pending');       // pending | successful | failed | expired
                $t->string('operator', 20)->nullable();
                $t->string('ussd_code', 60)->nullable();
                $t->string('campay_code', 60)->nullable();
                $t->string('operator_reference', 80)->nullable();
                $t->string('message', 255)->nullable();
                $t->string('initiated_kind', 20);                   // mutual_staff | member | network
                $t->string('initiated_id', 60)->nullable();
                $t->string('initiated_name', 160)->nullable();
                $t->timestamp('checked_at')->nullable();
                $t->timestamp('applied_at')->nullable();            // effet appliqué (une seule fois)
                $t->timestamps();
                $t->index(['purpose', 'subject_id']);
                $t->index(['status', 'created_at']);
            });
        }

        if (! $s->hasTable('partner_payouts')) {
            $s->create('partner_payouts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->unsignedBigInteger('amount_minor');
                $t->string('currency', 3)->default('XAF');
                $t->string('phone', 20);
                $t->string('note', 255);                            // objet : contrat, période…
                $t->string('status', 12)->default('requested');     // requested | rejected | processing | paid | failed
                $t->unsignedBigInteger('requested_by_id');
                $t->string('requested_by_name', 160);
                $t->unsignedBigInteger('decided_by_id')->nullable();
                $t->string('decided_by_name', 160)->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->string('decision_note', 255)->nullable();
                $t->unsignedBigInteger('campay_transaction_id')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status']);
            });
        }

        if ($s->hasTable('partner_profiles') && ! $s->hasColumn('partner_profiles', 'payout_phone')) {
            $s->table('partner_profiles', function (Blueprint $t) {
                $t->string('payout_phone', 20)->nullable()->after('status');   // fixé par le responsable du partenariat
                $t->timestamp('payout_phone_set_at')->nullable()->after('payout_phone');
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        if ($s->hasColumn('partner_profiles', 'payout_phone')) {
            $s->table('partner_profiles', fn (Blueprint $t) => $t->dropColumn(['payout_phone', 'payout_phone_set_at']));
        }
        $s->dropIfExists('partner_payouts');
        $s->dropIfExists('campay_transactions');
        $s->dropIfExists('payment_gateway_settings');
    }
};
