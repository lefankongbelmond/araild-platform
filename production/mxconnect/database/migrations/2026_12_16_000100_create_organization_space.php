<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écosystème, phase 4, lot F1 (2026-12-16) : espace organisation (fédérations et entreprises).
 * Base CENTRALE, tables nouvelles seulement :
 *  - organization_accounts : personnes de l'espace (garde « org »), double authentification obligatoire ;
 *  - organization_memberships : rattachement d'une personne à une organisation, avec un rôle ;
 *  - organization_password_reset_tokens : liens « mot de passe oublié » (60 min).
 * Aucune donnée d'adhérent n'y est stockée.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $s = Schema::connection('central');
        if (! $s->hasTable('organization_accounts')) {
            $s->create('organization_accounts', function (Blueprint $t) {
                $t->id();
                $t->string('first_name', 120);
                $t->string('last_name', 120);
                $t->string('email', 180)->unique();
                $t->string('phone', 30)->nullable();
                $t->string('password');
                $t->text('mfa_secret')->nullable();            // chiffré
                $t->boolean('mfa_enabled')->default(false);
                $t->boolean('must_change_password')->default(false);
                $t->boolean('active')->default(true);
                $t->string('locale', 8)->nullable();
                $t->timestamp('last_login_at')->nullable();
                $t->rememberToken();
                $t->timestamps();
            });
        }
        if (! $s->hasTable('organization_memberships')) {
            $s->create('organization_memberships', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_account_id');
                $t->unsignedBigInteger('organization_id');
                $t->string('role', 24);
                $t->boolean('active')->default(true);
                $t->json('history')->nullable();
                $t->timestamps();
                $t->unique(['organization_account_id', 'organization_id'], 'org_memberships_pair');
                $t->index('organization_id');
            });
        }
        if (! $s->hasTable('organization_password_reset_tokens')) {
            $s->create('organization_password_reset_tokens', function (Blueprint $t) {
                $t->string('email')->primary();
                $t->string('token');
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        $s->dropIfExists('organization_password_reset_tokens');
        $s->dropIfExists('organization_memberships');
        $s->dropIfExists('organization_accounts');
    }
};
