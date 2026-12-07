<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 4, lot E2b (2026-12-21) : appel de cotisation groupé adressé à l'employeur d'un
 * contrat collectif, et versements de l'employeur ENREGISTRÉS par la mutuelle (argent déjà reçu par
 * elle, hors plateforme). Chaque versement est réparti en encaissements ordinaires (un par salarié et
 * par échéance, reçu ENC-…, mouvement de trésorerie, annulation « 4 yeux » inchangée).
 * Aucune donnée médicale.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('collective_calls')) {
            Schema::create('collective_calls', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 30)->unique();                 // APG-AAAA-NNNNN
                $t->foreignId('collective_contract_id')->constrained('collective_contracts')->cascadeOnDelete();
                $t->date('period_from');                                // échéances dont la date est dans la période
                $t->date('period_to');
                $t->string('scope', 10)->default('full');               // full (cotisation entière, part salariale précomptée) | employer (part patronale seule)
                $t->date('pay_by')->nullable();                         // date limite de règlement indiquée à l'employeur
                $t->unsignedBigInteger('called_minor')->default(0);     // total appelé (figé à l'émission)
                $t->string('status', 12)->default('issued');            // issued | cancelled (payé / partiel = calculés)
                $t->text('note')->nullable();
                $t->text('cancel_note')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['collective_contract_id', 'status']);
            });
        }
        if (! Schema::hasTable('collective_call_lines')) {
            Schema::create('collective_call_lines', function (Blueprint $t) {
                $t->id();
                $t->foreignId('collective_call_id')->constrained('collective_calls')->cascadeOnDelete();
                $t->foreignId('collective_contract_member_id')->constrained('collective_contract_members');
                $t->unsignedBigInteger('member_id');
                $t->unsignedBigInteger('schedule_id');                  // contribution_schedules.id
                $t->string('employee_number', 40);
                $t->string('period', 20)->nullable();                   // libellé de l'échéance (figé)
                $t->date('due_date');
                $t->unsignedBigInteger('called_minor');                 // montant appelé pour cette échéance
                $t->unsignedBigInteger('employer_minor');               // part patronale (information)
                $t->unsignedBigInteger('worker_minor');                 // part salariale (information)
                $t->timestamps();
                $t->index('schedule_id');
            });
        }
        if (! Schema::hasTable('collective_call_payments')) {
            Schema::create('collective_call_payments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('collective_call_id')->constrained('collective_calls')->cascadeOnDelete();
                $t->unsignedBigInteger('amount_minor');
                $t->date('paid_on');
                $t->string('mode', 20);                                 // bank | mobile_money | cash
                $t->string('reference', 120);                           // virement, chèque, transaction
                $t->json('collection_refs')->nullable();                // encaissements ENC-… créés
                $t->unsignedBigInteger('recorded_by')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_call_payments');
        Schema::dropIfExists('collective_call_lines');
        Schema::dropIfExists('collective_calls');
    }
};
