<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 3, lot P2 (2026-12-11) : vie institutionnelle et documents officiels de la mutuelle.
 * Tables de la MUTUELLE : organes (AG, conseil, comité de contrôle…), mandats de leurs membres,
 * réunions (ordre du jour, quorum, décisions, procès-verbal PDF) et documents officiels versionnés
 * (statuts, règlement intérieur, agrément, rapports). Les PDF sont sur le disque privé de la mutuelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('governance_bodies')) {
            Schema::create('governance_bodies', function (Blueprint $t) {
                $t->id();
                $t->string('kind', 30);
                $t->string('name', 160);
                $t->text('description')->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('body_mandates')) {
            Schema::create('body_mandates', function (Blueprint $t) {
                $t->id();
                $t->foreignId('governance_body_id')->constrained('governance_bodies')->cascadeOnDelete();
                $t->string('person_name', 160);
                $t->unsignedBigInteger('member_id')->nullable();
                $t->string('role', 30);
                $t->date('started_on');
                $t->date('ends_on')->nullable();      // échéance prévue du mandat
                $t->date('ended_on')->nullable();     // fin effective
                $t->string('end_note', 300)->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('governance_meetings')) {
            Schema::create('governance_meetings', function (Blueprint $t) {
                $t->id();
                $t->string('reference', 24)->nullable()->unique();
                $t->foreignId('governance_body_id')->constrained('governance_bodies')->cascadeOnDelete();
                $t->string('kind', 20)->default('ordinary');   // ordinary | extraordinary
                $t->dateTime('scheduled_at');
                $t->string('place', 200)->nullable();
                $t->text('agenda');
                $t->string('status', 12)->default('planned');  // planned | held | cancelled
                $t->unsignedInteger('attendees_count')->nullable();
                $t->unsignedInteger('quorum_required')->nullable();
                $t->text('decisions')->nullable();
                $t->string('cancel_note', 300)->nullable();
                $t->string('minutes_path')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->unsignedBigInteger('recorded_by')->nullable();
                $t->timestamp('recorded_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('official_documents')) {
            Schema::create('official_documents', function (Blueprint $t) {
                $t->id();
                $t->string('category', 30);
                $t->string('title', 200);
                $t->string('version_label', 40)->nullable();
                $t->date('effective_on')->nullable();
                $t->string('file_path');
                $t->unsignedInteger('file_size')->default(0);
                $t->char('sha256', 64)->nullable();
                $t->string('status', 12)->default('current');  // current | archived
                $t->unsignedBigInteger('replaces_id')->nullable();
                $t->unsignedBigInteger('uploaded_by')->nullable();
                $t->timestamp('archived_at')->nullable();
                $t->timestamps();
                $t->index(['category', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('official_documents');
        Schema::dropIfExists('governance_meetings');
        Schema::dropIfExists('body_mandates');
        Schema::dropIfExists('governance_bodies');
    }
};
