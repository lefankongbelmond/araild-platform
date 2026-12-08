<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VERSION 2027.01.10 : annulation PARTIELLE d'un encaissement de cotisation (même contrôle « 4 yeux »).
 *  - collection_cancellations.partial : la demande ne porte que sur une partie du montant ;
 *  - contribution_payments.replaces_id : ligne de paiement qui remplace une ligne réduite (la ligne d'origine
 *    est annulée et gardée en base : l'historique reste complet).
 * Aucune nouvelle table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('collection_cancellations') && ! Schema::hasColumn('collection_cancellations', 'partial')) {
            Schema::table('collection_cancellations', function (Blueprint $t) {
                $t->boolean('partial')->default(false);
            });
        }
        if (Schema::hasTable('contribution_payments') && ! Schema::hasColumn('contribution_payments', 'replaces_id')) {
            Schema::table('contribution_payments', function (Blueprint $t) {
                $t->unsignedBigInteger('replaces_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('collection_cancellations', 'partial')) {
            Schema::table('collection_cancellations', fn (Blueprint $t) => $t->dropColumn('partial'));
        }
        if (Schema::hasColumn('contribution_payments', 'replaces_id')) {
            Schema::table('contribution_payments', fn (Blueprint $t) => $t->dropColumn('replaces_id'));
        }
    }
};
