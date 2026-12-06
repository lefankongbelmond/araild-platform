<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 2, lot S3 (2026-12-08) : produits et modules des offres MX-CONNECT.
 * 100 % additif. billing_plans : produit, gamme, modules inclus (NULL = tous : les plans existants
 * gardent tout). billing_subscriptions : motif du statut et historique des changements.
 * La colonne existante `features` (puces affichées sur la page d'accueil) n'est pas touchée.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        $s->table('billing_plans', function (Blueprint $t) use ($s) {
            if (! $s->hasColumn('billing_plans', 'product')) {
                $t->string('product', 30)->default('mutuelle')->after('code');
            }
            if (! $s->hasColumn('billing_plans', 'tier')) {
                $t->string('tier', 20)->nullable()->after('product');
            }
            if (! $s->hasColumn('billing_plans', 'modules')) {
                $t->json('modules')->nullable()->after('features');
            }
        });
        $s->table('billing_subscriptions', function (Blueprint $t) use ($s) {
            if (! $s->hasColumn('billing_subscriptions', 'status_reason')) {
                $t->string('status_reason', 500)->nullable()->after('status');
            }
            if (! $s->hasColumn('billing_subscriptions', 'history')) {
                $t->json('history')->nullable()->after('trial_ends_on');
            }
        });
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->table('billing_plans', function (Blueprint $t) {
            $t->dropColumn(['product', 'tier', 'modules']);
        });
        $s->table('billing_subscriptions', function (Blueprint $t) {
            $t->dropColumn(['status_reason', 'history']);
        });
    }
};
