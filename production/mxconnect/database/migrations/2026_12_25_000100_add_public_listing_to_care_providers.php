<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 5, lot C3a (2026-12-25) : annuaire public des établissements de soins. Un
 * établissement n'apparaît que s'il l'a CHOISI (public_listing, par défaut non) depuis son espace
 * prestataire. Ajout de deux colonnes, rien d'existant n'est modifié.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasColumn('care_providers', 'public_listing')) {
            $s->table('care_providers', function (Blueprint $t) {
                $t->boolean('public_listing')->default(false);
                $t->timestamp('public_listed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        if ($s->hasColumn('care_providers', 'public_listing')) {
            $s->table('care_providers', fn (Blueprint $t) => $t->dropColumn(['public_listing', 'public_listed_at']));
        }
    }
};
