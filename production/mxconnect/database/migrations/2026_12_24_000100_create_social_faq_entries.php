<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 5, lot C2 (2026-12-24) : questions fréquentes publiques d'une mutuelle (droits,
 * cotisations, démarches…), rédigées au back-office, lues sur sa page du réseau social et dans le
 * centre d'aide. Réponses générales seulement : aucune donnée personnelle ni médicale.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('social_faq_entries')) {
            $s->create('social_faq_entries', function (Blueprint $t) {
                $t->id();
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('topic', 20)->default('autre');        // droits | cotisations | demarches | prestations | autre
                $t->string('question', 200);
                $t->text('answer');
                $t->unsignedSmallInteger('position')->default(0);
                $t->boolean('published')->default(true);
                $t->unsignedBigInteger('updated_by')->nullable(); // utilisateur du back-office (base de la mutuelle)
                $t->timestamps();
                $t->index(['mutual_id', 'published', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('social_faq_entries');
    }
};
