<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\TeamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** « Mon mot de passe » : chaque membre de l'équipe change son mot de passe (obligatoire après un mot de passe provisoire). */
class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('tenant.account.password', ['forced' => (bool) ($request->user()->must_change_password ?? false)]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [
            'password.confirmed' => __('Les deux nouveaux mots de passe ne correspondent pas.'),
            'password.min'       => __('Le mot de passe doit contenir au moins 10 caractères.'),
        ]);
        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => __('Mot de passe actuel incorrect.')]);
        }
        if (Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => __('Choisissez un mot de passe différent de l’actuel.')]);
        }
        $user->forceFill(['password' => $request->input('password')] + (TeamService::hasTeamColumns() ? ['must_change_password' => false] : []))->save();
        $request->session()->regenerate();

        return redirect(\App\Support\TenantAccess::home($request->user()))->with('success', __('Votre mot de passe a été changé.'));
    }

    /**
     * « Ajouter à Mes espaces » (lot S4, 2026-12-09) : jeton à usage unique (10 min) puis confirmation
     * depuis le compte personnel, sur le domaine central. Aucun accès n'est partagé.
     */
    public function spaces(Request $request, \App\Services\SpaceService $spaces)
    {
        $user = $request->user();
        $mutual = tenant();
        $label = trim($user->name . ($user->email ? ' · ' . $user->email : ''));
        $token = $spaces->issueStaffToken($mutual, (int) $user->id, $label);

        return redirect()->away(rtrim((string) config('app.url'), '/') . '/mes-espaces/relier/' . $token);
    }
}
