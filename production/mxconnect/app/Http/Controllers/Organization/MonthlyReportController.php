<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\MonthlyReportController as Outcome;
use App\Services\MonthlyReportService;
use App\Support\OrganizationAccess;
use Illuminate\Http\Request;

/** Résumé mensuel par e-mail pour une fédération ou une entreprise (lot A3) : abonnement personnel, par rattachement. */
class MonthlyReportController extends Controller
{
    public function toggle(Request $request)
    {
        $m = OrganizationAccess::current();
        $on = $request->boolean('active');
        MonthlyReportService::setActive('organization', (string) $m->organization_id, (int) $m->id, $on);

        return back()->with('success', $on ? __('Vous recevrez chaque mois le résumé à :email.', ['email' => $request->user('org')->email])
            : __('Vous ne recevrez plus le résumé mensuel.'));
    }

    public function test(Request $request, MonthlyReportService $svc)
    {
        $m = OrganizationAccess::current();
        $s = MonthlyReportService::find('organization', (string) $m->organization_id, (int) $m->id)
            ?? MonthlyReportService::setActive('organization', (string) $m->organization_id, (int) $m->id, false);

        return back()->with(...Outcome::outcome($svc->sendNow($s), $request->user('org')->email));
    }
}
