<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VERSION 2027.01.14 : le paiement d'un remboursement à l'adhérent enregistre, comme celui d'une facture
 * d'établissement, le mode, la référence du paiement effectué et sa date (paiement fait hors plateforme).
 * Colonnes facultatives : un remboursement payé avant cette version les garde vides.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reimbursements') && ! Schema::hasColumn('reimbursements', 'payment_reference')) {
            Schema::table('reimbursements', function (Blueprint $t) {
                $t->string('payment_mode', 20)->nullable();
                $t->string('payment_reference', 60)->nullable();
                $t->date('paid_on')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reimbursements', 'payment_reference')) {
            Schema::table('reimbursements', fn (Blueprint $t) => $t->dropColumn(['payment_mode', 'payment_reference', 'paid_on']));
        }
    }
};
