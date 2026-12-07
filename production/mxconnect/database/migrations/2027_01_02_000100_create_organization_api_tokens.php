<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phase 7, lot I1 (VERSION 2027.01.02) : jetons d'API des organisations (lecture seule). Table CENTRALE. */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('organization_api_tokens')) {
            $s->create('organization_api_tokens', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('name', 120);
                $t->string('token_hash', 64)->unique();      // sha256 du jeton ; le jeton n'est jamais stocké
                $t->string('prefix', 12);                     // début du jeton, pour le reconnaître
                $t->json('scopes');
                $t->unsignedBigInteger('created_by_membership_id')->nullable();
                $t->string('created_by_name', 160)->nullable();
                $t->timestamp('expires_at');
                $t->timestamp('last_used_at')->nullable();
                $t->unsignedInteger('use_count')->default(0);
                $t->timestamp('revoked_at')->nullable();
                $t->string('revoked_by_name', 160)->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'revoked_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('organization_api_tokens');
    }
};
