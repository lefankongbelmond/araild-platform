<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 4, lot F3 (2026-12-18) : missions de supervision d'une fédération auprès d'une
 * mutuelle affiliée. Tables CENTRALES (échange entre deux organisations), lues côté mutuelle
 * toujours filtrées sur la mutuelle courante. Aucune donnée d'adhérent : seulement ce que la mutuelle
 * choisit d'écrire ou de joindre.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('supervision_missions')) {
            $s->create('supervision_missions', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 20)->unique();                 // MIS-AAAA-NNNN
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('title', 180);
                $t->string('theme', 30);                               // governance | finance | benefits | members | other
                $t->text('objective');
                $t->date('planned_from')->nullable();
                $t->date('planned_to')->nullable();
                $t->string('status', 20)->default('open');             // open | closed | cancelled
                $t->text('report')->nullable();                        // conclusions à la clôture
                $t->text('cancel_note')->nullable();
                $t->unsignedInteger('federation_unread')->default(0);
                $t->unsignedInteger('mutual_unread')->default(0);
                $t->unsignedBigInteger('opened_by')->nullable();       // organization_accounts.id
                $t->string('opened_by_name', 180)->nullable();
                $t->timestamp('closed_at')->nullable();
                $t->string('closed_by_name', 180)->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status']);
                $t->index(['mutual_id', 'status']);
            });
        }
        if (! $s->hasTable('supervision_recommendations')) {
            $s->create('supervision_recommendations', function (Blueprint $t) {
                $t->id();
                $t->foreignId('supervision_mission_id')->constrained('supervision_missions')->cascadeOnDelete();
                $t->unsignedSmallInteger('number');
                $t->text('body');
                $t->string('priority', 10)->default('normal');         // low | normal | high
                $t->date('due_on')->nullable();
                $t->string('status', 20)->default('open');             // open | in_progress | done_declared | closed | cancelled
                $t->text('mutual_response')->nullable();
                $t->timestamp('responded_at')->nullable();
                $t->string('responded_by_name', 180)->nullable();
                $t->text('review_note')->nullable();
                $t->timestamp('closed_at')->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->unique(['supervision_mission_id', 'number'], 'sup_reco_number');
            });
        }
        if (! $s->hasTable('supervision_messages')) {
            $s->create('supervision_messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('supervision_mission_id')->constrained('supervision_missions')->cascadeOnDelete();
                $t->string('side', 12);                                // federation | mutual | system
                $t->string('author_name', 180)->nullable();
                $t->text('body');
                $t->string('attachment_path', 255)->nullable();
                $t->string('attachment_name', 180)->nullable();
                $t->unsignedInteger('attachment_size')->nullable();
                $t->string('attachment_sha256', 64)->nullable();
                $t->timestamps();
                $t->index(['supervision_mission_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('supervision_messages');
        $s->dropIfExists('supervision_recommendations');
        $s->dropIfExists('supervision_missions');
    }
};
