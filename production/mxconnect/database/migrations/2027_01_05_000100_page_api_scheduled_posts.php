<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N3 (VERSION 2027.01.05) : planning éditorial des pages et publication par un assistant (Claude, ChatGPT…).
 * Tables CENTRALES (les publications du réseau social sont centrales).
 *  - page_api_tokens : jeton de « publication » d'UNE page (mutuelle), empreinte seulement, révocable ;
 *  - scheduled_posts : publications programmées (proposées → validées → publiées), par une personne ou par API ;
 *  - social_posts.ai_assisted : mention « Rédigé avec l'aide de l'IA » sur la publication.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('page_api_tokens')) {
            $s->create('page_api_tokens', function (Blueprint $t) {
                $t->id();
                $t->string('mutual_id');                         // page (mutuelle)
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('name', 120);
                $t->string('token_hash', 64)->unique();           // sha256 ; le jeton n'est jamais stocké
                $t->string('prefix', 12);
                $t->boolean('requires_review')->default(true);    // publication seulement après validation humaine
                $t->string('created_by_name', 160)->nullable();
                $t->unsignedBigInteger('created_by_user_id')->nullable();
                $t->timestamp('expires_at');
                $t->timestamp('last_used_at')->nullable();
                $t->unsignedInteger('use_count')->default(0);
                $t->timestamp('revoked_at')->nullable();
                $t->string('revoked_by_name', 160)->nullable();
                $t->timestamps();
                $t->index(['mutual_id', 'revoked_at']);
            });
        }
        if (! $s->hasTable('scheduled_posts')) {
            $s->create('scheduled_posts', function (Blueprint $t) {
                $t->id();
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('source', 8);                          // manual | api
                $t->unsignedBigInteger('page_api_token_id')->nullable();
                $t->text('body');
                $t->string('visibility', 10)->default('public');
                $t->boolean('ai_assisted')->default(false);
                $t->timestamp('publish_at');
                $t->string('status', 12);                         // proposed | approved | publishing | published | rejected | cancelled | failed
                $t->string('created_by_name', 160)->nullable();
                $t->string('decided_by_name', 160)->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->string('decision_note', 500)->nullable();
                $t->unsignedBigInteger('post_id')->nullable();
                $t->string('error', 300)->nullable();
                $t->timestamps();
                $t->index(['mutual_id', 'status', 'publish_at']);
                $t->index(['status', 'publish_at']);
            });
        }
        if (! $s->hasColumn('social_posts', 'ai_assisted')) {
            $s->table('social_posts', function (Blueprint $t) {
                $t->boolean('ai_assisted')->default(false);
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('scheduled_posts');
        $s->dropIfExists('page_api_tokens');
        if ($s->hasColumn('social_posts', 'ai_assisted')) {
            $s->table('social_posts', fn (Blueprint $t) => $t->dropColumn('ai_assisted'));
        }
    }
};
