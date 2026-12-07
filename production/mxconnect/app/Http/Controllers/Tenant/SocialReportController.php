<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Social\Report;
use App\Services\Social\ModerationService;
use Illuminate\Http\Request;

/**
 * Modération déléguée (écosystème, phase 5, lot C3b — 2026-12-26) : signalements visant les
 * publications de la mutuelle, celles de ses groupes et les commentaires publiés sous celles-ci.
 * Droits : « Réseau social » (administrateur, community manager — règle social-presence.*).
 * La mutuelle peut masquer ; elle ne classe jamais sans suite et ne voit pas qui a signalé.
 * Les signalements qu'elle ne traite pas restent dans la file de l'équipe MX-CONNECT.
 */
class SocialReportController extends Controller
{
    public function index(Request $request, ModerationService $mod)
    {
        $status = in_array($request->get('statut'), ['open', 'resolved', 'dismissed'], true) ? $request->get('statut') : 'open';
        $reports = $mod->reportsForMutual(tenant('id'), $status)->paginate(30)->withQueryString();

        return view('tenant.social.reports', [
            'reports' => $reports, 'status' => $status,
            'openCount' => $mod->reportsForMutual(tenant('id'))->count(),
            'decisions' => \App\Services\Social\SpamGuard::ready() && $status !== 'open'
                ? \App\Models\Social\ModerationLog::whereIn('report_id', $reports->pluck('id'))->orderBy('id')->get()->keyBy('report_id') : collect(),
        ]);
    }

    public function hide(Request $request, int $report, ModerationService $mod)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        /** @var \App\Models\Central\Mutual $mutual */
        $mutual = tenant();
        $r = $mod->reportsForMutual($mutual->id)->findOrFail($report);   // hors périmètre ou déjà traité : 404
        $mod->hideForMutual($r, $mutual, $request->user(), trim((string) ($data['note'] ?? '')) ?: null);

        return back()->with('success', __('Contenu masqué. Le signalement est clos.'));
    }
}
