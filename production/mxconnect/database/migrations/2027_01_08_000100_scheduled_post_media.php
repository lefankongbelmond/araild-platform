<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N5 (VERSION 2027.01.08) : photos des publications programmées (planning éditorial).
 * Table CENTRALE : les images sont ré-encodées (WebP, sans métadonnées) dès la programmation, sur le disque
 * « social ». Publiées : elles deviennent les photos de la publication. Refusées, annulées ou en échec : supprimées.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('scheduled_post_media') && $s->hasTable('scheduled_posts')) {
            $s->create('scheduled_post_media', function (Blueprint $t) {
                $t->id();
                $t->foreignId('scheduled_post_id')->constrained('scheduled_posts')->cascadeOnDelete();
                $t->unsignedTinyInteger('position')->default(0);
                $t->string('path');
                $t->string('thumb_path');
                $t->string('mime', 40);
                $t->unsignedInteger('width')->default(0);
                $t->unsignedInteger('height')->default(0);
                $t->unsignedInteger('size')->default(0);
                $t->string('source', 8)->default('upload');   // upload (personne) | url (assistant)
                $t->timestamps();
                $t->index(['scheduled_post_id', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('scheduled_post_media');
    }
};
