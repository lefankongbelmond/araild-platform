<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 3, lot P3 (2026-12-12) : renouvellements à venir.
 * Une seule table nouvelle : la trace des rappels de cotisation envoyés aux adhérents depuis l'écran
 * « Renouvellements à venir » (une ligne par échéance rappelée), pour ne jamais rappeler deux fois la
 * même échéance par le même canal et pour savoir qui a envoyé quoi. Aucune table existante modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('renewal_reminders')) {
            Schema::create('renewal_reminders', function (Blueprint $t) {
                $t->id();
                $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $t->unsignedBigInteger('schedule_id');
                $t->date('due_date');
                $t->string('channel', 20)->default('app');
                $t->unsignedBigInteger('sent_by')->nullable();
                $t->timestamps();
                $t->unique(['schedule_id', 'channel']);
                $t->index(['member_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('renewal_reminders');
    }
};
