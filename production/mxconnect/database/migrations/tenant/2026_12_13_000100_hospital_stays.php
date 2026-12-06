<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 3, lot P4 (2026-12-13) : hospitalisation et séjour.
 * - hospital_stays : séjour d'un bénéficiaire dans un établissement conventionné (entrée, sortie,
 *   hospitalisation complète ou de jour, urgence). AUCUN diagnostic ni motif médical n'est stocké.
 * - prestations.hospital_stay_id (nullable) : soins rattachés à un séjour ; sert au plafond
 *   « par séjour » (jusque-là traité comme « par acte »).
 * Ajouts seulement : aucune colonne existante modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hospital_stays')) {
            Schema::create('hospital_stays', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 30)->nullable()->unique();
                $t->unsignedBigInteger('care_provider_id');            // établissement (registre central)
                $t->foreignId('member_id')->constrained('members');
                $t->unsignedBigInteger('dependent_id')->nullable();
                $t->string('kind', 10)->default('full');               // full | day
                $t->date('admitted_on');
                $t->date('discharged_on')->nullable();
                $t->string('status', 15)->default('open');            // open | discharged | cancelled
                $t->boolean('emergency')->default(false);
                $t->string('cancel_note', 300)->nullable();
                $t->string('source', 10)->default('provider');         // provider | mutual
                $t->unsignedBigInteger('opened_by')->nullable();
                $t->unsignedBigInteger('closed_by')->nullable();
                $t->timestamps();
                $t->index(['care_provider_id', 'status']);
                $t->index(['member_id', 'dependent_id', 'admitted_on']);
            });
        }
        if (Schema::hasTable('prestations') && ! Schema::hasColumn('prestations', 'hospital_stay_id')) {
            Schema::table('prestations', function (Blueprint $t) {
                $t->unsignedBigInteger('hospital_stay_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('prestations', 'hospital_stay_id')) {
            Schema::table('prestations', fn (Blueprint $t) => $t->dropColumn('hospital_stay_id'));
        }
        Schema::dropIfExists('hospital_stays');
    }
};
