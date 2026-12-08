<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N2 (VERSION 2027.01.04) : tableau de bord « Comptes et appareils » de l'App Center. Tables CENTRALES.
 *  - public_accounts.gender / country_code : déclarés par la personne, FACULTATIFS (jamais déduits) ;
 *  - account_devices : un appareil par compte et par (type, système, navigateur), dernière activité,
 *    mode (site, application installée, application Android), type de réseau si le navigateur le donne,
 *    dernière adresse IP — effacée après 90 jours (social:purge-device-ips) ;
 *  - account_export_logs : chaque téléchargement de la liste (qui, quand, filtres, nombre de lignes).
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        $s->table('public_accounts', function (Blueprint $t) use ($s) {
            if (! $s->hasColumn('public_accounts', 'gender')) {
                $t->string('gender', 12)->nullable();        // female | male | other | undisclosed
            }
            if (! $s->hasColumn('public_accounts', 'country_code')) {
                $t->char('country_code', 2)->nullable();     // pays de résidence déclaré (ISO 3166-1)
            }
        });
        if (! $s->hasTable('account_devices')) {
            $s->create('account_devices', function (Blueprint $t) {
                $t->id();
                $t->foreignId('public_account_id')->constrained('public_accounts')->cascadeOnDelete();
                $t->string('device_key', 40);                // sha1(type|système|navigateur)
                $t->string('device_type', 10);               // mobile | tablet | desktop | unknown
                $t->string('os', 20)->nullable();
                $t->string('browser', 30)->nullable();
                $t->string('app_mode', 8)->nullable();       // web | pwa | twa (donné par la page)
                $t->string('net_type', 10)->nullable();      // wifi | cellular | ethernet | other | unknown
                $t->string('net_effective', 8)->nullable();  // slow-2g | 2g | 3g | 4g
                $t->string('last_ip', 45)->nullable();
                $t->timestamp('first_seen_at')->nullable();
                $t->timestamp('last_seen_at')->nullable();
                $t->timestamp('last_login_at')->nullable();
                $t->timestamps();
                $t->unique(['public_account_id', 'device_key']);
                $t->index(['last_seen_at']);
            });
        }
        if (! $s->hasTable('account_export_logs')) {
            $s->create('account_export_logs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('network_user_id')->nullable();
                $t->string('network_user_name', 160);
                $t->json('filters')->nullable();
                $t->unsignedInteger('rows');
                $t->boolean('with_ip')->default(false);
                $t->string('format', 5);
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('account_export_logs');
        $s->dropIfExists('account_devices');
        $s->table('public_accounts', function (Blueprint $t) {
            $t->dropColumn(['gender', 'country_code']);
        });
    }
};
