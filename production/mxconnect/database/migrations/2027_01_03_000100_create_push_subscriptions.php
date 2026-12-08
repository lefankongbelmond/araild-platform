<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N1 (VERSION 2027.01.03) : notifications « push » du réseau social sur les appareils des membres.
 * Une ligne par navigateur / application installée qui a accepté les notifications. Table CENTRALE.
 * Les clés VAPID du serveur sont créées à la première utilisation (social_settings, clé privée chiffrée).
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('push_subscriptions')) {
            $s->create('push_subscriptions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('public_account_id')->constrained('public_accounts')->cascadeOnDelete();
                $t->text('endpoint');
                $t->string('endpoint_hash', 64)->unique();   // sha256 de l'adresse du service de push
                $t->string('p256dh', 120);
                $t->string('auth', 40);
                $t->string('vapid_key', 16);                 // empreinte courte de la clé serveur utilisée
                $t->string('device', 80)->nullable();        // « Android · Chrome » (lu dans l'agent utilisateur)
                $t->boolean('show_preview')->default(true);  // afficher le texte sur l'écran (sinon « Nouvelle notification »)
                $t->timestamp('pending_since')->nullable();  // notification à envoyer
                $t->timestamp('last_sent_at')->nullable();
                $t->unsignedSmallInteger('failures')->default(0);
                $t->string('last_error', 190)->nullable();
                $t->timestamps();
                $t->index(['public_account_id']);
                $t->index(['pending_since']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('push_subscriptions');
    }
};
