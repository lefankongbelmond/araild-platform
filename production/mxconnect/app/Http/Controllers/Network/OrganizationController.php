<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\Country;
use App\Models\Central\Mutual;
use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Services\OrganizationRefusal;
use App\Services\OrganizationService;
use App\Support\NetworkAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Organisations du réseau (écosystème, phase 2, lot S2 — 2026-12-07) : fédérations ou réseaux
 * mutualistes, entreprises ou employeurs, partenaires commerciaux. Base des futurs produits
 * MX-CONNECT FEDERATION, ENTREPRISE et PARTNERS.
 * Droits (NetworkAccess) : consultation S/A/SEC/AN ; création, modification, suspension et
 * demandes d'affiliation S/A. L'affiliation ne devient effective qu'avec l'accord de la mutuelle.
 */
class OrganizationController extends Controller
{
    public function __construct(private OrganizationService $service)
    {
    }

    public function index(Request $request)
    {
        $type = $request->query('type');
        $type = array_key_exists((string) $type, Organization::TYPES) ? $type : null;
        $q = trim((string) $request->query('q', ''));

        $orgs = Organization::with('country')
            ->withCount(['links as active_links_count' => fn ($l) => $l->where('status', 'active'),
                'links as pending_links_count' => fn ($l) => $l->where('status', 'requested')])
            ->when($type, fn ($b) => $b->where('type', $type))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', '%' . $q . '%')->orWhere('short_name', 'like', '%' . $q . '%')))
            ->orderBy('name')->paginate(30)->withQueryString();

        $counts = Organization::selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');

        return view('network.organizations.index', [
            'orgs' => $orgs, 'type' => $type, 'q' => $q, 'counts' => $counts,
            'countries' => Country::where('active', true)->orderBy('name')->get(['id', 'name']),
            'canEdit' => NetworkAccess::can($request->user('network'), 'network.organizations.store'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $by = $request->user('network');
        $org = new Organization($data + ['status' => 'active', 'created_by' => $by->id]);
        $org->log('created', $by->name);
        $org->save();

        return redirect()->route('network.organizations.show', $org->id)->with('success', __('Organisation enregistrée.'));
    }

    public function show(Request $request, int $organization)
    {
        $org = Organization::with('country')->findOrFail($organization);
        $links = OrganizationMutualLink::with('mutual')->where('organization_id', $org->id)
            ->orderByRaw("case status when 'requested' then 0 when 'active' then 1 else 2 end")->orderByDesc('id')->get();
        $busy = $links->whereIn('status', ['requested', 'active'])->pluck('mutual_id')->all();

        return view('network.organizations.show', [
            'org' => $org, 'links' => $links,
            'mutuals' => Mutual::where('status', 'approved')->whereNotIn('id', $busy)->orderBy('name')->get(['id', 'name']),
            'countries' => Country::where('active', true)->orderBy('name')->get(['id', 'name']),
            'canEdit' => NetworkAccess::can($request->user('network'), 'network.organizations.update'),
            // Espace organisation (lot F1) : accès des personnes de l'organisation.
            'access' => \App\Models\Organization\OrganizationMembership::with('account')->where('organization_id', $org->id)
                ->orderByDesc('active')->orderBy('id')->get(),
            'accessRoles' => \App\Support\OrganizationAccess::roles($org->type),
            // Jetons d'API (phase 7, lot I1).
            'apiTokens' => \App\Services\Organization\OrganizationApiService::ready()
                ? \App\Models\Organization\OrganizationApiToken::where('organization_id', $org->id)->latest('id')->limit(30)->get() : collect(),
        ]);
    }

    // --- Espace organisation (phase 4, lot F1 — 2026-12-16) : premier accès et dépannage ---

    public function storeAccess(Request $request, int $organization, \App\Services\Organization\OrganizationAccountService $accounts)
    {
        $org = Organization::findOrFail($organization);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:180'], 'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', 'max:24'],
        ]);
        try {
            [, $temp] = $accounts->add($org, $data, $request->user('network')->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $org->log('access_added', $request->user('network')->name, \Illuminate\Support\Str::lower(trim($data['email'])));
        $org->save();

        return back()->with('success', $temp ? __('Accès créé. Transmettez les informations ci-dessous à la personne.')
                : __('Accès ajouté : cette personne a déjà un compte et retrouvera l’organisation après sa prochaine connexion.'))
            ->with('temp_password', $temp ? ['email' => \Illuminate\Support\Str::lower(trim($data['email'])), 'password' => $temp] : null);
    }

    public function toggleAccess(Request $request, int $membership, \App\Services\Organization\OrganizationAccountService $accounts)
    {
        $m = \App\Models\Organization\OrganizationMembership::with('organization')->findOrFail($membership);
        try {
            $on = $accounts->toggle($m, $request->user('network')->name);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $on ? __('Accès rétabli.') : __('Accès désactivé.'));
    }

    /** Mot de passe provisoire ET double authentification réinitialisés (personne qui a perdu l'accès). */
    public function resetAccess(Request $request, int $membership, \App\Services\Organization\OrganizationAccountService $accounts)
    {
        $m = \App\Models\Organization\OrganizationMembership::with('account', 'organization')->findOrFail($membership);
        $temp = $accounts->resetPassword($m);
        $accounts->resetMfa($m);
        $m->organization->log('access_reset', $request->user('network')->name, $m->account->email);
        $m->organization->save();

        return back()->with('success', __('Mot de passe et double authentification réinitialisés pour :name.', ['name' => $m->account->name]))
            ->with('temp_password', ['email' => $m->account->email, 'password' => $temp]);
    }

    public function update(Request $request, int $organization)
    {
        $org = Organization::findOrFail($organization);
        $data = $this->validated($request, $org);
        $org->fill($data);
        if ($org->isDirty()) {
            $org->log('updated', $request->user('network')->name, implode(', ', array_keys($org->getDirty())));
            $org->save();
        }

        return back()->with('success', __('Fiche de l’organisation enregistrée.'));
    }

    public function status(Request $request, int $organization)
    {
        $org = Organization::findOrFail($organization);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Organization::STATUSES))], 'note' => ['nullable', 'string', 'max:500']]);

        try {
            $this->service->setStatus($org, $data['status'], $request->user('network')->name, $data['note'] ?? null);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $data['status'] === 'suspended' ? __('Organisation suspendue.') : __('Organisation réactivée.'));
    }

    public function requestLink(Request $request, int $organization)
    {
        $org = Organization::findOrFail($organization);
        $data = $request->validate(['mutual_id' => ['required', 'string', 'max:64'], 'note' => ['nullable', 'string', 'max:1000']]);
        $mutual = Mutual::find($data['mutual_id']);
        if (! $mutual) {
            return back()->with('error', __('Mutuelle introuvable.'));
        }

        try {
            $this->service->requestAffiliation($org, $mutual, $request->user('network')->name, $data['note'] ?? null);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $org->type === 'employer'
            ? __('Proposition de partenariat envoyée : elle sera effective quand l’administrateur de :mutual l’aura acceptée.', ['mutual' => $mutual->name])
            : __('Demande d’affiliation envoyée : elle sera effective quand l’administrateur de :mutual l’aura acceptée.', ['mutual' => $mutual->name]));
    }

    public function endLink(Request $request, int $link)
    {
        $l = OrganizationMutualLink::findOrFail($link);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']], ['note.*' => __('Indiquez le motif (5 caractères au moins).')]);

        try {
            $this->service->end($l, $request->user('network')->name, $data['note']);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Affiliation terminée.'));
    }

    private function validated(Request $request, ?Organization $org = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'level' => ['nullable', Rule::in(array_keys(Organization::LEVELS))],
            'country_id' => ['nullable', 'integer', Rule::exists('central.countries', 'id')],
            'region' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'registration_number' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:180'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
        // Le type est fixé à la création (il détermine le produit) : il ne change pas ensuite.
        if (! $org) {
            $rules['type'] = ['required', Rule::in(array_keys(Organization::TYPES))];
        }
        $data = $request->validate($rules, ['type.in' => __('Choisissez un type de la liste.'), 'contact_email.email' => __('Adresse e-mail invalide.')]);

        return array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
    }

    /** Révocation d'un jeton d'API d'une organisation par l'équipe (lot I1). */
    public function revokeApiToken(Request $request, int $token)
    {
        $this->authorize('network-route');
        app(\App\Services\Organization\OrganizationApiService::class)->revoke(\App\Models\Organization\OrganizationApiToken::findOrFail($token), $request->user('network')?->name);

        return back()->with('success', __('Jeton révoqué : il ne donne plus accès à l’API.'));
    }
}
