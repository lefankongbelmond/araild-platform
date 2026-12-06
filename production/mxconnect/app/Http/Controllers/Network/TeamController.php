<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\NetworkUser;
use App\Support\NetworkAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Équipe du réseau MX-CONNECT (écosystème, phase 2, lot S1 — 2026-12-06).
 * Comptes de l'espace super-admin : ajout avec mot de passe provisoire affiché une fois,
 * changement de rôle, désactivation, réinitialisation du mot de passe et de la double
 * authentification. Le dernier super-administrateur actif est protégé. Droits : NetworkAccess
 * (« network.team.* » = super-administrateur ; « network.account.* » = chacun pour lui-même).
 */
class TeamController extends Controller
{
    public function index(Request $request)
    {
        $users = NetworkUser::with('roles')->orderByDesc('active')->orderBy('last_name')->get();

        return view('network.team.index', [
            'users' => $users,
            'roles' => NetworkAccess::ROLES,
            'me' => $request->user('network'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('central.network_users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(NetworkAccess::roles())],
        ], [
            'email.unique' => __('Un compte du réseau existe déjà avec cette adresse.'),
            'role.in' => __('Choisissez un rôle de la liste.'),
        ]);

        $password = $this->temporaryPassword();
        $by = $request->user('network');
        $user = DB::connection('central')->transaction(function () use ($data, $password, $by) {
            $u = NetworkUser::create([
                'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']),
                'email' => mb_strtolower(trim($data['email'])), 'phone' => $data['phone'] ?? null,
                'password' => $password, 'active' => true, 'mfa_enabled' => false, 'must_change_password' => true,
            ]);
            $u->assignRole($data['role']);
            $u->logEvent('created', $by, $data['role']);

            return $u;
        });

        return back()->with('success', __('Compte créé. Transmettez le mot de passe provisoire à la personne : il ne sera plus affiché.'))
            ->with('temp_access', ['email' => $user->email, 'password' => $password]);
    }

    public function role(Request $request, int $user)
    {
        $target = NetworkUser::findOrFail($user);
        $data = $request->validate(['role' => ['required', Rule::in(NetworkAccess::roles())]], ['role.in' => __('Choisissez un rôle de la liste.')]);
        if ($data['role'] !== NetworkAccess::S && $this->isLastSuperAdmin($target)) {
            return back()->with('error', __('Le réseau doit garder au moins un super-administrateur actif : nommez-en un autre d’abord.'));
        }
        $target->syncRoles([$data['role']]);
        $target->logEvent('role', $request->user('network'), $data['role']);

        return back()->with('success', __('Rôle de :name enregistré : :role.', ['name' => $target->name, 'role' => NetworkAccess::label($data['role'])]));
    }

    public function toggle(Request $request, int $user)
    {
        $target = NetworkUser::findOrFail($user);
        if ($target->id === $request->user('network')->id) {
            return back()->with('error', __('Vous ne pouvez pas désactiver votre propre compte.'));
        }
        if ($target->active && $this->isLastSuperAdmin($target)) {
            return back()->with('error', __('Le réseau doit garder au moins un super-administrateur actif : nommez-en un autre d’abord.'));
        }
        $target->forceFill(['active' => ! $target->active])->save();
        $target->logEvent($target->active ? 'enabled' : 'disabled', $request->user('network'));

        return back()->with('success', $target->active
            ? __('Accès de :name réactivé.', ['name' => $target->name])
            : __('Accès de :name désactivé. Le compte est conservé avec son historique.', ['name' => $target->name]));
    }

    public function reset(Request $request, int $user)
    {
        $target = NetworkUser::findOrFail($user);
        if ($target->id === $request->user('network')->id) {
            return back()->with('error', __('Pour votre propre compte, utilisez « Mon mot de passe ».'));
        }
        $password = $this->temporaryPassword();
        $target->forceFill(['password' => $password, 'must_change_password' => true, 'mfa_enabled' => false, 'mfa_secret' => null])->save();
        $target->logEvent('reset', $request->user('network'));

        return back()->with('success', __('Mot de passe et double authentification réinitialisés. Transmettez le mot de passe provisoire : il ne sera plus affiché.'))
            ->with('temp_access', ['email' => $target->email, 'password' => $password]);
    }

    public function password(Request $request)
    {
        return view('network.team.password', ['user' => $request->user('network')]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user('network');
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:10', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
        ], [
            'password.min' => __('Le mot de passe doit contenir au moins 10 caractères.'),
            'password.regex' => __('Le mot de passe doit contenir des lettres et des chiffres.'),
            'password.confirmed' => __('Les deux mots de passe ne correspondent pas.'),
        ]);
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => __('Mot de passe actuel incorrect.')]);
        }
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => __('Choisissez un mot de passe différent de l’actuel.')]);
        }
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $user->logEvent('password', $user);

        return redirect(NetworkAccess::home($user))->with('success', __('Mot de passe modifié.'));
    }

    private function isLastSuperAdmin(NetworkUser $user): bool
    {
        return $user->hasRole(NetworkAccess::S)
            && NetworkUser::role(NetworkAccess::S, 'network')->where('active', true)->where('id', '!=', $user->id)->doesntExist();
    }

    /** Mot de passe provisoire : 14 caractères, lettres et chiffres garantis. */
    private function temporaryPassword(): string
    {
        return Str::password(12, true, true, false) . random_int(0, 9) . Str::upper(Str::random(1));
    }
}
