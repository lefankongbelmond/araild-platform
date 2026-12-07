<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Écosystème, phase 5, lot C1 (2026-12-23) : inscription aux événements publiés par les mutuelles
 * (réunions, formations, webinaires). Base CENTRALE, à côté de social_posts (aucune colonne ajoutée à
 * la table des publications). Aucune donnée médicale ; aucun paiement.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('social_event_settings')) {
            $s->create('social_event_settings', function (Blueprint $t) {
                $t->id();
                $t->foreignId('post_id')->unique()->constrained('social_posts')->cascadeOnDelete();
                $t->string('format', 12)->default('in_person');          // in_person | online | hybrid
                $t->string('online_url', 500)->nullable();               // montré aux SEULS inscrits
                $t->boolean('registration_open')->default(false);
                $t->unsignedInteger('capacity')->nullable();             // null = sans limite
                $t->dateTime('registration_closes_at')->nullable();      // null = jusqu'au début
                $t->dateTime('ends_at')->nullable();
                $t->timestamps();
            });
        }
        if (! $s->hasTable('social_event_registrations')) {
            $s->create('social_event_registrations', function (Blueprint $t) {
                $t->id();
                $t->foreignId('post_id')->constrained('social_posts')->cascadeOnDelete();
                $t->foreignId('public_account_id')->constrained('public_accounts')->cascadeOnDelete();
                $t->string('status', 12)->default('registered');        // registered | cancelled
                $t->timestamp('registered_at')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->timestamp('reminded_at')->nullable();
                $t->timestamps();
                $t->unique(['post_id', 'public_account_id']);
                $t->index(['post_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('social_event_registrations');
        Schema::connection('central')->dropIfExists('social_event_settings');
    }
};
