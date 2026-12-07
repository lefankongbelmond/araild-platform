<?php

namespace App\Http\Controllers;

use App\Support\OrganizationApi;

/** Page publique de documentation de l'API des organisations (lot I1), lue depuis la description OpenAPI. */
class DeveloperController extends Controller
{
    public function api()
    {
        return view('home.developers', ['spec' => OrganizationApi::spec(), 'scopes' => OrganizationApi::SCOPES]);
    }
}
