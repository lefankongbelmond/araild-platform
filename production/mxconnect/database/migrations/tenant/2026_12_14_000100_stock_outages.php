<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 3, lot P5 (2026-12-14) : ruptures de stock déclarées par les pharmacies et
 * établissements conventionnés, sur les médicaments de la liste de la mutuelle. Table nouvelle seulement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_outages')) {
            Schema::create('stock_outages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('care_provider_id');      // établissement (registre central)
                $t->unsignedBigInteger('medicine_id');
                $t->date('started_on');
                $t->date('expected_on')->nullable();             // retour prévu (indicatif)
                $t->date('ended_on')->nullable();
                $t->string('status', 10)->default('open');       // open | resolved
                $t->string('note', 200)->nullable();             // information pratique, jamais médicale
                $t->unsignedBigInteger('declared_by')->nullable();
                $t->unsignedBigInteger('resolved_by')->nullable();
                $t->timestamps();
                $t->index(['medicine_id', 'status']);
                $t->index(['care_provider_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_outages');
    }
};
