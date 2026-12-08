<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N4 (VERSION 2027.01.07) : planning éditorial des pages créées par les membres.
 * Une page de membre n'a pas de personnel de mutuelle : la personne responsable d'une publication programmée
 * est un COMPTE du réseau (gestionnaire de la page). Colonnes CENTRALES, toutes facultatives :
 *  - scheduled_posts.account_id : compte qui a programmé (ou créateur du jeton pour une proposition d'assistant) ;
 *  - scheduled_posts.decided_by_account_id : compte qui a validé, refusé ou annulé ;
 *  - page_api_tokens.created_by_account_id : compte qui a créé le jeton (le jeton cesse de fonctionner si cette
 *    personne n'administre plus la page).
 * Les publications des mutuelles (back-office) ne changent pas : ces colonnes y restent vides.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if ($s->hasTable('scheduled_posts')) {
            if (! $s->hasColumn('scheduled_posts', 'account_id')) {
                $s->table('scheduled_posts', function (Blueprint $t) {
                    $t->unsignedBigInteger('account_id')->nullable();
                    $t->unsignedBigInteger('decided_by_account_id')->nullable();
                });
            }
        }
        if ($s->hasTable('page_api_tokens') && ! $s->hasColumn('page_api_tokens', 'created_by_account_id')) {
            $s->table('page_api_tokens', function (Blueprint $t) {
                $t->unsignedBigInteger('created_by_account_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        if ($s->hasColumn('scheduled_posts', 'account_id')) {
            $s->table('scheduled_posts', fn (Blueprint $t) => $t->dropColumn(['account_id', 'decided_by_account_id']));
        }
        if ($s->hasColumn('page_api_tokens', 'created_by_account_id')) {
            $s->table('page_api_tokens', fn (Blueprint $t) => $t->dropColumn('created_by_account_id'));
        }
    }
};
