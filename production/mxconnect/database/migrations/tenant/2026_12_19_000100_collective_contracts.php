<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 4, lot E1 (2026-12-19) : contrats collectifs des entreprises, DANS la mutuelle.
 * Le contrat lie une entreprise partenaire (organisation centrale, lien « employer_client » accepté)
 * à une formule de la mutuelle, avec une part patronale en POURCENTAGE de la cotisation ; les
 * salariés sont des adhérents existants rattachés avec leur matricule (pas de doublon d'adhérent).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('collective_contracts')) {
            Schema::create('collective_contracts', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 20)->unique();                    // CC-AAAA-NNN
                $t->unsignedBigInteger('organization_id');                // organisations (base centrale)
                $t->unsignedBigInteger('organization_link_id')->nullable();
                $t->string('employer_name', 180);                         // instantané du nom
                $t->foreignId('guarantee_id')->constrained('guarantees');
                $t->decimal('employer_share_percent', 5, 2);              // 0 à 100
                $t->date('starts_on');
                $t->date('ends_on')->nullable();
                $t->string('status', 20)->default('active');              // active | suspended | ended
                $t->string('contact_name', 160)->nullable();
                $t->string('contact_email', 180)->nullable();
                $t->string('contact_phone', 40)->nullable();
                $t->text('notes')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status']);
            });
        }
        if (! Schema::hasTable('collective_contract_members')) {
            Schema::create('collective_contract_members', function (Blueprint $t) {
                $t->id();
                $t->foreignId('collective_contract_id')->constrained('collective_contracts')->cascadeOnDelete();
                $t->foreignId('member_id')->constrained('members');
                $t->string('employee_number', 40);                        // matricule chez l'employeur
                $t->date('joined_on');
                $t->date('left_on')->nullable();
                $t->string('status', 12)->default('active');              // active | left
                $t->string('leave_note', 300)->nullable();
                $t->unsignedBigInteger('added_by')->nullable();
                $t->timestamps();
                $t->index(['member_id', 'status']);
                $t->index(['collective_contract_id', 'employee_number'], 'ccm_contract_number');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_contract_members');
        Schema::dropIfExists('collective_contracts');
    }
};
