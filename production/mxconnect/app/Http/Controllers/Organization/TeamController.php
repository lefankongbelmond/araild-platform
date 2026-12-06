<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\OrganizationMembership;
use App\Services\Organization\OrganizationAccountService;
use App\Services\OrganizationRefusal;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Équipe de l'organisation (phase 4, lot F1 — 2026-12-16), gérée par son administrateur : ajout avec mot
 * de passe provisoire affiché une seule fois, rôle, désactivation, réinitialisation du mot de passe et
 * de la double authentification. Le dernier administrateur actif est protégé.
 */
class TeamController extends Controller
{
    public function __construct(private OrganizationAccountService $accounts) {}

    public function index()
    {
        $m = OrganizationAccess::current();

        return view('organization.team', [
            'org'     => $m->organization,
            'members' => OrganizationMembership::where('organization_id', $m->organization_id)->with('account')
                ->orderByDesc('active')->orderBy('id')->get(),
            'roles'   => OrganizationAccess::roles($m->organization->type),
        ]);
    }

    public function store(Request $request)
    {
        $m = OrganizationAccess::current();
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:180'], 'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(OrganizationAccess::roles($m->organization->type)))],
        ]);
        try {
            [, $temp] = $this->accounts->add($m->organization, $data, $request->user('org')->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('org.team')->with('success', $temp
            ? __('Accès créé. Transmettez les informations ci-dessous à la personne.')
            : __('Accès ajouté : cette personne a déjà un compte et retrouvera l’organisation après sa prochaine connexion.'))
            ->with('temp_password', $temp ? ['email' => \Illuminate\Support\Str::lower(trim($data['email'])), 'password' => $temp] : null);
    }

    public function update(Request $request, int $membership)
    {
        $target = $this->target($membership);
        $data = $request->validate(['role' => ['required', 'string', 'max:24']]);

        return $this->attempt(fn () => $this->accounts->changeRole($target, $data['role'], $request->user('org')->name), __('Rôle modifié.'));
    }

    public function toggle(Request $request, int $membership)
    {
        $target = $this->target($membership);
        abort_if($target->organization_account_id === $request->user('org')->id, 403, __('Vous ne pouvez pas retirer votre propre accès.'));

        return $this->attempt(fn () => $this->accounts->toggle($target, $request->user('org')->name)
            ? __('Accès rétabli.') : __('Accès désactivé.'));
    }

    public function password(Request $request, int $membership)
    {
        $target = $this->target($membership);
        abort_if($target->organization_account_id === $request->user('org')->id, 403);
        try {
            $temp = $this->accounts->resetPassword($target, true);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Nouveau mot de passe provisoire créé pour :name.', ['name' => $target->account->name]))
            ->with('temp_password', ['email' => $target->account->email, 'password' => $temp]);
    }

    public function mfa(Request $request, int $membership)
    {
        $target = $this->target($membership);
        abort_if($target->organization_account_id === $request->user('org')->id, 403);
        try {
            $this->accounts->resetMfa($target, true);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Double authentification réinitialisée : :name l’activera à nouveau à sa prochaine connexion.', ['name' => $target->account->name]));
    }

    /** Rattachement de l'organisation en cours seulement (404 sinon). */
    private function target(int $id): OrganizationMembership
    {
        return OrganizationMembership::where('organization_id', OrganizationAccess::current()->organization_id)->with('account', 'organization')->findOrFail($id);
    }

    private function attempt(callable $fn, ?string $message = null)
    {
        try {
            $result = $fn();
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message ?? $result);
    }
}
