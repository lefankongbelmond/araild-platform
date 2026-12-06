<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\OrganizationAccount;
use App\Support\MailStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/**
 * Comptes de l'espace organisation (phase 4, lot F1 — 2026-12-16 ; garde « org ») : connexion,
 * mot de passe oublié, mot de passe provisoire, double authentification TOTP obligatoire (même moteur
 * que les autres espaces), paramètres du compte. Pas d'inscription libre : le premier accès d'une
 * organisation est créé par le super-admin, l'équipe ensuite par l'administrateur de l'organisation.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('organization.auth.login', ['mailReady' => MailStatus::configured()]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']],
            ['email.required' => __('Indiquez votre adresse e-mail.'), 'password.required' => __('Indiquez votre mot de passe.')]);
        $data['email'] = Str::lower(trim($data['email']));

        if (! Auth::guard('org')->attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('Adresse e-mail ou mot de passe incorrect.')]);
        }
        $account = Auth::guard('org')->user();
        if (! $account->active) {
            Auth::guard('org')->logout();
            throw ValidationException::withMessages(['email' => __('Ce compte a été désactivé. Contactez l’administrateur de votre organisation.')]);
        }
        $request->session()->regenerate();
        $request->session()->put('org_mfa_passed', false);
        $account->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('org.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('org')->logout();
        $request->session()->forget(['org_mfa_passed', 'org_membership']);
        $request->session()->regenerateToken();

        return redirect()->route('org.login')->with('success', __('Vous êtes déconnecté de l’espace organisation.'));
    }

    // --- Mot de passe oublié ---

    public function forgot()
    {
        return view('organization.auth.forgot', ['mailReady' => MailStatus::configured()]);
    }

    public function sendReset(Request $request)
    {
        abort_unless(MailStatus::configured(), 503, __('L’envoi d’e-mails n’est pas encore configuré sur ce site : demandez à l’administrateur de votre organisation de réinitialiser votre mot de passe.'));
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:180']]);
        Password::broker('organization_accounts')->sendResetLink(['email' => Str::lower(trim($data['email']))]);

        return back()->with('success', __('Si un compte correspond à cette adresse, un e-mail de réinitialisation vient d’être envoyé. Pensez à regarder dans les courriers indésirables.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('organization.auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'], 'email' => ['required', 'email:rfc'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);
        $data['email'] = Str::lower(trim($data['email']));
        $status = Password::broker('organization_accounts')->reset($data, function (OrganizationAccount $a, string $password) {
            $a->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput(['email' => $data['email']])->withErrors(['email' => __('Ce lien n’est plus valable (expiré ou déjà utilisé). Refaites une demande.')]);
        }

        return redirect()->route('org.login')->with('success', __('Mot de passe modifié. Vous pouvez vous connecter.'));
    }

    // --- Mot de passe provisoire (compte créé par le super-admin ou par l'administrateur de l'organisation) ---

    public function showPassword(Request $request)
    {
        return view('organization.auth.password', ['account' => $request->user('org')]);
    }

    public function updatePassword(Request $request)
    {
        $account = $request->user('org');
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ], ['password.confirmed' => __('Les deux mots de passe ne correspondent pas.')]);
        if (! Hash::check($data['current_password'], $account->password)) {
            return back()->withErrors(['current_password' => __('Mot de passe actuel incorrect.')]);
        }
        if (Hash::check($data['password'], $account->password)) {
            return back()->withErrors(['password' => __('Choisissez un mot de passe différent du mot de passe provisoire.')]);
        }
        $account->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

        return redirect()->route('org.dashboard')->with('success', __('Mot de passe enregistré.'));
    }

    // --- Double authentification (TOTP) ---

    public function enroll(Request $request, Google2FA $g2fa)
    {
        $account = $request->user('org');
        if ($account->mfa_enabled) {
            return redirect()->route('org.mfa.challenge');
        }
        if (empty($account->mfa_secret)) {
            $account->forceFill(['mfa_secret' => $g2fa->generateSecretKey()])->save();
        }

        return view('organization.auth.mfa', ['mode' => 'enroll', 'qrUrl' => $g2fa->getQRCodeUrl('MX-CONNECT Organisation', $account->email, $account->mfa_secret)]);
    }

    public function confirm(Request $request, Google2FA $g2fa)
    {
        $request->validate(['code' => ['required', 'digits:6']], ['code.digits' => __('Le code comporte 6 chiffres.')]);
        $account = $request->user('org');
        if ($account->mfa_enabled || ! $account->mfa_secret || ! $g2fa->verifyKey($account->mfa_secret, $request->code)) {
            return back()->withErrors(['code' => __('Code incorrect. Vérifiez l’heure de votre téléphone et réessayez.')]);
        }
        $account->forceFill(['mfa_enabled' => true])->save();
        $request->session()->put('org_mfa_passed', true);

        return redirect()->route('org.dashboard')->with('success', __('Double authentification activée.'));
    }

    public function challenge(Request $request)
    {
        if (! $request->user('org')->mfa_enabled) {
            return redirect()->route('org.mfa.enroll');
        }

        return view('organization.auth.mfa', ['mode' => 'challenge']);
    }

    public function verify(Request $request, Google2FA $g2fa)
    {
        $request->validate(['code' => ['required', 'digits:6']], ['code.digits' => __('Le code comporte 6 chiffres.')]);
        $account = $request->user('org');
        if (! $account->mfa_enabled || ! $g2fa->verifyKey($account->mfa_secret, $request->code)) {
            return back()->withErrors(['code' => __('Code incorrect. Vérifiez l’heure de votre téléphone et réessayez.')]);
        }
        $request->session()->put('org_mfa_passed', true);

        return redirect()->intended(route('org.dashboard'));
    }

    // --- Paramètres du compte ---

    public function settings(Request $request)
    {
        return view('organization.settings', ['account' => $request->user('org')]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $request->user('org')->update($data);

        return back()->with('success', __('Vos informations sont enregistrées.'));
    }

    public function changePassword(Request $request)
    {
        $account = $request->user('org');
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ], ['password.confirmed' => __('Les deux mots de passe ne correspondent pas.')]);
        if (! Hash::check($data['current_password'], $account->password)) {
            return back()->withErrors(['current_password' => __('Mot de passe actuel incorrect.')]);
        }
        $account->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        return back()->with('success', __('Mot de passe modifié.'));
    }
}
