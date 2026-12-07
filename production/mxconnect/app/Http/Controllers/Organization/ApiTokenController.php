<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\OrganizationApiToken;
use App\Services\Organization\OrganizationApiService;
use App\Services\OrganizationRefusal;
use App\Support\OrganizationAccess;
use App\Support\OrganizationApi;
use Illuminate\Http\Request;

/** Jetons d'API de l'organisation (lot I1) : administrateur seul ; jeton affiché une seule fois. */
class ApiTokenController extends Controller
{
    public function index()
    {
        $org = OrganizationAccess::current()->organization;
        abort_unless(OrganizationApiService::ready(), 404);

        return view('organization.api', ['org' => $org, 'scopes' => array_map('__', OrganizationApi::scopesFor($org->type)),
            'tokens' => OrganizationApiToken::where('organization_id', $org->id)->latest('id')->limit(50)->get()]);
    }

    public function store(Request $request, OrganizationApiService $svc)
    {
        $m = OrganizationAccess::current();
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'scopes' => ['required', 'array'], 'scopes.*' => ['string', 'max:40'],
            'days' => ['required', 'integer']], ['scopes.required' => __('Choisissez au moins une donnée accessible par ce jeton.')]);
        try {
            [, $plain] = $svc->issue($m->organization, $d['name'], $d['scopes'], (int) $d['days'], (int) $m->id, $request->user('org')?->name);
        } catch (OrganizationRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('org.api')->with('success', __('Jeton créé. Copiez-le maintenant : il ne sera plus jamais affiché.'))->with('api_token', $plain);
    }

    public function revoke(Request $request, int $token, OrganizationApiService $svc)
    {
        $org = OrganizationAccess::current()->organization;
        $svc->revoke(OrganizationApiToken::where('organization_id', $org->id)->findOrFail($token), $request->user('org')?->name);

        return back()->with('success', __('Jeton révoqué : il ne donne plus accès à l’API.'));
    }
}
