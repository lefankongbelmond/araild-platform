<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 5, lot A3 (2026-12-29) : abonnements PERSONNELS au rapport mensuel par e-mail.
 * scope = mutual (owner_id = mutuelle, subscriber_id = compte du personnel dans la mutuelle) ou
 * organization (owner_id = organisation, subscriber_id = rattachement organization_memberships).
 * Nouvelle table seulement.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if ($s->hasTable('report_subscriptions')) {
            return;
        }
        $s->create('report_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 12);
            $t->string('owner_id', 64);
            $t->unsignedBigInteger('subscriber_id');
            $t->boolean('active')->default(true);
            $t->string('last_period', 7)->nullable();     // AAAA-MM du dernier mois traité
            $t->timestamp('last_sent_at')->nullable();
            $t->string('last_status', 12)->nullable();    // sent | failed | revoked
            $t->timestamps();
            $t->unique(['scope', 'owner_id', 'subscriber_id']);
            $t->index(['active', 'last_period']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('report_subscriptions');
    }
};
