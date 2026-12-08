<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * VERSION 2027.01.11 : tableau des signaux anti-fraude (portail prestataire V2, fin de la phase 6).
 *  - alerts.code          : type précis du signal (copié de details.code, pour filtrer et compter sans SQL brut) ;
 *  - alerts.decision      : founded (fondé) | unfounded (non fondé) — NULL pour les signaux traités avant cette version ;
 *  - alerts.decision_note : motif écrit par la personne qui traite ;
 *  - alerts.cleared_at    : date du traitement (reprise de updated_at pour les signaux déjà traités).
 * Aucune nouvelle table. Un signal ne bloque jamais une prestation et n'est jamais montré à l'établissement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alerts') || Schema::hasColumn('alerts', 'code')) {
            return;
        }
        Schema::table('alerts', function (Blueprint $t) {
            $t->string('code', 60)->nullable();
            $t->string('decision', 12)->nullable();
            $t->text('decision_note')->nullable();
            $t->timestamp('cleared_at')->nullable();
            $t->index(['status', 'created_at']);
            $t->index('code');
        });

        // Reprise des signaux existants (par lots, sans SQL brut : compatible tables préfixées).
        DB::table('alerts')->select(['id', 'details', 'status', 'updated_at'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                $details = json_decode((string) $r->details, true);
                $code = is_array($details) ? substr((string) ($details['code'] ?? ''), 0, 60) : '';
                DB::table('alerts')->where('id', $r->id)->update([
                    'code'       => $code !== '' ? $code : null,
                    'cleared_at' => $r->status === 'cleared' ? $r->updated_at : null,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('alerts', 'code')) {
            Schema::table('alerts', function (Blueprint $t) {
                $t->dropIndex(['status', 'created_at']);
                $t->dropIndex(['code']);
                $t->dropColumn(['code', 'decision', 'decision_note', 'cleared_at']);
            });
        }
    }
};
