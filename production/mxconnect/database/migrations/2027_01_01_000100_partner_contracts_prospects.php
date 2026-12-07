<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6, lot PA2 (VERSION 2027.01.01) : contrat de partenariat versionné, acceptations, prospects du
 * partenaire, rattachement EXCLUSIF et daté d'une mutuelle cliente à un partenaire. Tables CENTRALES.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');

        if (! $s->hasTable('partner_contract_versions')) {
            $s->create('partner_contract_versions', function (Blueprint $t) {
                $t->id();
                $t->string('version', 20)->unique();
                $t->string('title', 180);
                $t->longText('body');
                $t->string('status', 12)->default('draft');      // draft | published | retired
                $t->timestamp('published_at')->nullable();
                $t->string('updated_by_name', 160)->nullable();
                $t->timestamps();
            });
            // Modèle de départ, NON publié : à compléter et à faire valider juridiquement avant publication.
            DB::connection('central')->table('partner_contract_versions')->insert([
                'version' => '1.0', 'title' => 'Contrat de partenariat commercial MX-CONNECT (MODÈLE À COMPLÉTER)', 'status' => 'draft',
                'body' => "MODÈLE À COMPLÉTER ET À FAIRE VALIDER JURIDIQUEMENT AVANT PUBLICATION.\n\n"
                    . "1. Parties : ARAILD, éditeur de MX-CONNECT, et le partenaire identifié dans son espace.\n"
                    . "2. Objet : faire connaître MX-CONNECT auprès de mutuelles de santé et organisations du secteur.\n"
                    . "3. Engagements du partenaire : information loyale, aucune promesse au nom d'ARAILD, respect des données personnelles (aucune transmission sans consentement).\n"
                    . "4. Rattachement d'une mutuelle cliente : décidé par ARAILD, exclusif et daté.\n"
                    . "5. Rémunération : [À COMPLÉTER : taux par offre, durée, conditions]. Aucune rémunération n'est due en dehors des conditions écrites ici.\n"
                    . "6. Paiement : [À COMPLÉTER : périodicité, moyen de paiement, justificatifs].\n"
                    . "7. Durée et résiliation : [À COMPLÉTER].\n"
                    . "8. Droit applicable et litiges : [À COMPLÉTER].",
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        if (! $s->hasTable('partner_contract_acceptances')) {
            $s->create('partner_contract_acceptances', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->foreignId('partner_contract_version_id')->constrained('partner_contract_versions');
                $t->unsignedBigInteger('accepted_by_account_id');
                $t->string('accepted_by_name', 160);
                $t->string('body_sha256', 64);                     // empreinte du texte accepté
                $t->timestamp('accepted_at');
                $t->timestamps();
                $t->unique(['organization_id', 'partner_contract_version_id'], 'pca_org_version_unique');
            });
        }

        if (! $s->hasTable('partner_prospects')) {
            $s->create('partner_prospects', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('name', 180);                           // structure prospectée
                $t->string('kind', 20)->default('mutual');         // mutual | federation | ngo | company | other
                $t->string('city', 120)->nullable();
                $t->string('country', 120)->nullable();
                $t->string('contact_name', 160)->nullable();       // seulement avec consentement
                $t->string('contact_phone', 40)->nullable();
                $t->string('contact_email', 180)->nullable();
                $t->timestamp('consent_at')->nullable();
                $t->string('consent_note', 255)->nullable();       // comment le consentement a été obtenu
                $t->string('stage', 12)->default('new');           // new | contacted | demo | proposal | won | lost
                $t->date('next_action_on')->nullable();
                $t->text('notes')->nullable();
                $t->string('lost_reason', 255)->nullable();
                $t->unsignedBigInteger('created_by_account_id')->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'stage']);
            });
        }

        if (! $s->hasTable('partner_mutual_links')) {
            $s->create('partner_mutual_links', function (Blueprint $t) {
                $t->id();
                $t->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
                $t->string('mutual_id');
                $t->foreign('mutual_id')->references('id')->on('mutuals')->cascadeOnDelete();
                $t->string('active_mutual_id')->nullable()->unique();   // = mutual_id tant que le lien est actif : un seul partenaire par mutuelle
                $t->string('status', 10)->default('active');            // active | ended
                $t->date('started_on');
                $t->date('ended_on')->nullable();
                $t->string('end_note', 255)->nullable();
                $t->string('source', 12)->default('manual');            // manual | lead | prospect
                $t->unsignedBigInteger('partner_prospect_id')->nullable();
                $t->string('created_by_name', 160)->nullable();
                $t->json('history')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('partner_mutual_links');
        $s->dropIfExists('partner_prospects');
        $s->dropIfExists('partner_contract_acceptances');
        $s->dropIfExists('partner_contract_versions');
    }
};
