<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE — écosystème, phase 2, lot S2 (2026-12-07). ADDITIVE (deux nouvelles tables) :
 *  - organizations : organisations du réseau qui ne sont PAS des mutuelles — fédérations et réseaux
 *    mutualistes, entreprises et employeurs, partenaires commerciaux. Elles ne contiennent jamais de
 *    données d'adhérents : celles-ci restent dans la base de chaque mutuelle.
 *  - organization_mutual_links : lien entre une organisation et une mutuelle (affiliation d'une mutuelle
 *    à une fédération). Le lien ne devient actif qu'après l'ACCORD de la mutuelle (son administrateur).
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('organizations')) {
            $s->create('organizations', function (Blueprint $t) {
                $t->id();
                $t->string('type', 20);                       // federation | employer | partner
                $t->string('name', 180);
                $t->string('short_name', 40)->nullable();      // sigle (ex. FENAMUSCAM)
                $t->string('level', 20)->nullable();           // fédération : local | regional | national | international
                $t->foreignId('country_id')->nullable()->constrained('countries');
                $t->string('region', 120)->nullable();
                $t->string('department', 120)->nullable();
                $t->string('city', 120)->nullable();
                $t->string('registration_number', 80)->nullable();   // agrément, registre, n° contribuable
                $t->string('contact_name', 160)->nullable();
                $t->string('contact_email', 180)->nullable();
                $t->string('contact_phone', 40)->nullable();
                $t->string('status', 20)->default('active');  // active | suspended
                $t->text('description')->nullable();
                $t->json('history')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->index(['type', 'status']);
            });
        }
        if (! $s->hasTable('organization_mutual_links')) {
            $s->create('organization_mutual_links', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('kind', 30)->default('federation_member');   // affiliation à une fédération
                $t->string('status', 20)->default('requested');         // requested | active | rejected | ended
                $t->text('request_note')->nullable();
                $t->text('decision_note')->nullable();
                $t->unsignedBigInteger('requested_by')->nullable();      // network_users.id
                $t->string('decided_by_name', 180)->nullable();          // personne de la mutuelle (base de la mutuelle)
                $t->timestamp('decided_at')->nullable();
                $t->timestamp('ended_at')->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['mutual_id', 'status']);
                $t->index(['organization_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('organization_mutual_links');
        $s->dropIfExists('organizations');
    }
};
