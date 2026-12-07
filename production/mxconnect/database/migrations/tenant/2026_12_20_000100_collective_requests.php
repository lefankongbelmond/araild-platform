<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 4, lot E2a (2026-12-20) : demandes de l'entreprise (ajout ou retrait d'un salarié)
 * sur son contrat collectif. Écrites depuis l'espace organisation, décidées et appliquées par la
 * mutuelle (aucune modification directe des adhérents par l'entreprise). Aucune donnée médicale.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('collective_requests')) {
            Schema::create('collective_requests', function (Blueprint $t) {
                $t->id();
                $t->foreignId('collective_contract_id')->constrained('collective_contracts')->cascadeOnDelete();
                $t->string('kind', 10);                                   // add | remove
                $t->foreignId('collective_contract_member_id')->nullable()->constrained('collective_contract_members');   // retrait
                $t->json('payload')->nullable();                          // ajout : identité, matricule, date souhaitée
                $t->date('effective_on')->nullable();
                $t->text('note')->nullable();                             // message de l'entreprise
                $t->string('status', 12)->default('pending');             // pending | applied | rejected | withdrawn
                $t->text('decision_note')->nullable();
                $t->string('requested_by_name', 180)->nullable();         // personne de l'entreprise (compte central)
                $t->unsignedBigInteger('requested_by_account')->nullable();
                $t->unsignedBigInteger('decided_by')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->timestamps();
                $t->index(['collective_contract_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_requests');
    }
};
