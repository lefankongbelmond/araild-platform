<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 3, lot P1 (2026-12-10) : messagerie par dossier entre un établissement de soins et la
 * mutuelle, et réclamation sur facture. Tables de la MUTUELLE (jamais partagées entre mutuelles).
 *  - case_threads : un fil rattaché à un dossier (aujourd'hui : une facture / un bordereau),
 *    message simple (`message`) ou réclamation formelle (`dispute`, motif, montant contesté, décision) ;
 *  - case_messages : les messages du fil (côté établissement, mutuelle ou système).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('case_threads')) {
            Schema::create('case_threads', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 24)->nullable()->unique();
                $t->unsignedBigInteger('care_provider_id');
                $t->string('subject_type', 20);                 // invoice
                $t->unsignedBigInteger('subject_id');
                $t->string('kind', 12)->default('message');     // message | dispute
                $t->string('category', 20)->nullable();        // réclamation : amount | rejected_line | payment_delay | other
                $t->bigInteger('disputed_minor')->nullable();
                $t->string('subject', 160);
                $t->string('status', 12)->default('open');      // open | answered | closed | accepted | rejected | withdrawn
                $t->text('decision_note')->nullable();
                $t->unsignedBigInteger('decided_by')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->unsignedBigInteger('opened_by')->nullable();
                $t->timestamp('last_message_at')->nullable();
                $t->boolean('provider_unread')->default(false);
                $t->boolean('mutual_unread')->default(true);
                $t->timestamps();
                $t->index(['care_provider_id', 'status']);
                $t->index(['subject_type', 'subject_id']);
            });
        }
        if (! Schema::hasTable('case_messages')) {
            Schema::create('case_messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('case_thread_id')->constrained('case_threads')->cascadeOnDelete();
                $t->string('side', 10);                         // provider | mutual | system
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('author_name', 160)->nullable();
                $t->text('body');
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('case_messages');
        Schema::dropIfExists('case_threads');
    }
};
