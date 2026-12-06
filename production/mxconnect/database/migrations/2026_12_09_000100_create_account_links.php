<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 2, lot S4 (2026-12-09) : « Mes espaces ». Liens CONFIRMÉS entre le compte
 * personnel (public_accounts) et les autres espaces d'une même personne : administration du réseau,
 * espace prestataire, personnel d'une mutuelle. Aucune fusion de comptes : un lien n'est qu'un
 * raccourci, chaque espace garde sa propre connexion et sa double authentification.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('account_links')) {
            $s->create('account_links', function (Blueprint $t) {
                $t->id();
                $t->foreignId('public_account_id')->constrained('public_accounts')->cascadeOnDelete();
                $t->string('kind', 20);                       // network | provider | mutual_staff
                $t->unsignedBigInteger('target_id');          // id du compte dans l'espace relié
                $t->string('mutual_id')->nullable();          // mutual_staff seulement
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('label', 190);
                $t->timestamp('confirmed_at');
                $t->timestamp('last_opened_at')->nullable();
                $t->timestamps();
                $t->index(['public_account_id', 'kind']);
            });
        }
        if (! $s->hasTable('account_link_tokens')) {
            $s->create('account_link_tokens', function (Blueprint $t) {
                $t->id();
                $t->char('token_hash', 64)->unique();         // sha256 du jeton ; le jeton n'est jamais stocké
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->unsignedBigInteger('target_id');
                $t->string('label', 190);
                $t->timestamp('expires_at');
                $t->timestamp('used_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('account_link_tokens');
        Schema::connection('central')->dropIfExists('account_links');
    }
};
