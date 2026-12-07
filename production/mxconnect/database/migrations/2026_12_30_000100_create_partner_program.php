<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 6, lot PA1 (2026-12-30) : programme partenaire.
 *  - partner_applications : candidatures publiques (validées ou refusées par l'équipe MX-CONNECT) ;
 *  - partner_profiles : code de parrainage d'une organisation de type « partner » ;
 *  - partner_visits : visites par jour venues du lien (compteur anonyme, aucune adresse IP) ;
 *  - partner_leads : demandes de démonstration arrivées avec le code (lien vers demo_requests).
 * Nouvelles tables seulement.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('partner_applications')) {
            $s->create('partner_applications', function (Blueprint $t) {
                $t->id();
                $t->string('contact_name', 160);
                $t->string('organisation', 180);
                $t->string('kind', 20);                 // individual | company | association | other
                $t->string('email', 180);
                $t->string('phone', 40)->nullable();
                $t->string('country', 120)->nullable();
                $t->string('city', 120)->nullable();
                $t->text('message')->nullable();
                $t->string('status', 12)->default('new');   // new | approved | rejected
                $t->text('decision_note')->nullable();
                $t->string('decided_by_name', 160)->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->unsignedBigInteger('organization_id')->nullable();
                $t->timestamps();
                $t->index(['status', 'created_at']);
            });
        }
        if (! $s->hasTable('partner_profiles')) {
            $s->create('partner_profiles', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id')->unique();
                $t->string('code', 12)->unique();
                $t->string('status', 10)->default('active');   // active | paused
                $t->json('history')->nullable();
                $t->timestamps();
            });
        }
        if (! $s->hasTable('partner_visits')) {
            $s->create('partner_visits', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id');
                $t->date('day');
                $t->unsignedInteger('visits')->default(0);
                $t->unique(['organization_id', 'day']);
            });
        }
        if (! $s->hasTable('partner_leads')) {
            $s->create('partner_leads', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id');
                $t->unsignedBigInteger('demo_request_id')->unique();
                $t->timestamp('created_at')->nullable();
                $t->index('organization_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['partner_leads', 'partner_visits', 'partner_profiles', 'partner_applications'] as $t) {
            Schema::connection('central')->dropIfExists($t);
        }
    }
};
