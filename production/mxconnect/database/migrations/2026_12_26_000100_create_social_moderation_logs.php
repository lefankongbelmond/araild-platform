<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 5, lot C3b (2026-12-26) : journal des décisions de modération du réseau social
 * (équipe MX-CONNECT, mutuelles pour les signalements qui les concernent, mesures automatiques).
 * Nouvelle table seulement : aucune table existante modifiée.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if ($s->hasTable('social_moderation_logs')) {
            return;
        }
        $s->create('social_moderation_logs', function (Blueprint $t) {
            $t->id();
            $t->string('actor_kind', 12);                 // network | mutual | system
            $t->string('actor_id', 64)->nullable();
            $t->string('actor_name', 160)->nullable();
            $t->string('mutual_id', 64)->nullable();     // mutuelle qui a décidé (actor_kind = mutual)
            $t->string('action', 30);
            $t->string('target_type', 12);                // post | comment | account | page | report
            $t->string('target_id', 64);
            $t->unsignedBigInteger('report_id')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['action', 'created_at']);
            $t->index(['target_type', 'target_id']);
            $t->index('report_id');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('social_moderation_logs');
    }
};
