<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE — écosystème, phase 2, lot S1 (2026-12-06). ADDITIVE :
 *  - network_users : must_change_password (mot de passe provisoire), last_login_at, history (qui a
 *    changé le rôle ou l'accès, quand) ;
 *  - rôles du réseau araild_admin, commercial_admin, analyst (garde « network »), à côté des rôles
 *    existants super_admin, security_admin, moderator qui ne changent pas.
 * Aucun compte ne change de rôle.
 */
return new class extends Migration
{
    public function up(): void
    {
        $s = Schema::connection('central');
        if ($s->hasTable('network_users')) {
            $s->table('network_users', function (Blueprint $t) use ($s) {
                if (! $s->hasColumn('network_users', 'must_change_password')) {
                    $t->boolean('must_change_password')->default(false);
                }
                if (! $s->hasColumn('network_users', 'last_login_at')) {
                    $t->timestamp('last_login_at')->nullable();
                }
                if (! $s->hasColumn('network_users', 'history')) {
                    $t->json('history')->nullable();
                }
            });
        }
        $table = config('permission.table_names.roles', 'roles');
        if ($s->hasTable($table)) {
            foreach (['super_admin', 'security_admin', 'moderator', 'araild_admin', 'commercial_admin', 'analyst'] as $role) {
                $exists = DB::connection('central')->table($table)->where('name', $role)->where('guard_name', 'network')->exists();
                if (! $exists) {
                    DB::connection('central')->table($table)->insert(['name' => $role, 'guard_name' => 'network', 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        $s = Schema::connection('central');
        foreach (['must_change_password', 'last_login_at', 'history'] as $col) {
            if ($s->hasColumn('network_users', $col)) {
                $s->table('network_users', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
    }
};
