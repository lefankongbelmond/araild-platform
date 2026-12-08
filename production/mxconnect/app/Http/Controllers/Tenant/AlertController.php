<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Tenant\Alert;
use App\Services\AccountingRefusal;
use App\Services\Tenant\SignalBoardService;
use App\Support\HealthAccessLog;
use App\Support\TenantAccess;
use Illuminate\Http\Request;

/**
 * Tableau des signaux anti-fraude (VERSION 2027.01.11 ; avant : simple file « Alertes »).
 * Lecture, export et traitement : A, C (règle « alerts.* » de TenantAccess). L'acte n'est affiché
 * qu'avec le droit « capacite.donnees-sante ». Jamais montré à l'établissement.
 */
class AlertController extends Controller
{
    use MutualContext;

    public function __construct(private SignalBoardService $board)
    {
    }

    public function index(Request $request)
    {
        if (! SignalBoardService::ready()) {
            return $this->legacy($request);   // migration pas encore appliquée
        }
        $f = $this->board->filters($request->query());
        $health = TenantAccess::can('capacite.donnees-sante');
        if ($health) {
            HealthAccessLog::record('signal_board');
        }

        $alerts = $this->board->list($f);
        $items = collect($alerts->items());

        return view('tenant.alerts.index', [
            'f'         => $f,
            'board'     => $this->board->board($f),
            'alerts'    => $alerts,
            'names'     => $this->board->providerNames($items->map(fn ($a) => (int) $a->prestation?->provider_id)->filter()->all()),
            'users'     => \App\Models\Tenant\User::whereIn('id', $items->pluck('cleared_by')->filter()->unique())->get()->mapWithKeys(fn ($u) => [$u->id => $u->name]),
            'me'        => $request->user()->id,
            'providers' => $this->board->providerOptions(),
            'health'    => $health,
            'canClaim'  => TenantAccess::can('claims.show'),
            'currency'  => $this->currency(),
            'params'    => $this->board->params($f),
            'svc'       => $this->board,
        ]);
    }

    public function clear(Request $request, Alert $alert)
    {
        $d = $request->validate(['decision' => ['nullable', 'string'], 'note' => ['nullable', 'string', 'max:1000']]);
        if (! SignalBoardService::ready()) {
            $alert->update(['status' => 'cleared', 'cleared_by' => $request->user()->id]);

            return back()->with('success', __('mxconnect.alert.cleared'));
        }
        try {
            $this->board->treat($alert->id, (string) ($d['decision'] ?? ''), (string) ($d['note'] ?? ''), $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', __('Signal traité.'));
    }

    public function bulk(Request $request)
    {
        abort_unless(SignalBoardService::ready(), 404);
        $d = $request->validate(['alerts' => ['required', 'array', 'max:' . SignalBoardService::MAX_BULK], 'alerts.*' => ['integer'],
            'decision' => ['nullable', 'string'], 'note' => ['nullable', 'string', 'max:1000']],
            ['alerts.required' => __('Choisissez au moins un signal.')]);
        try {
            [$done, $skipped] = $this->board->treatMany($d['alerts'], (string) ($d['decision'] ?? ''), (string) ($d['note'] ?? ''), $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with($done > 0 ? 'success' : 'error', __('Signaux traités : :done. Laissés tels quels (déjà traités ou saisis par vous) : :skipped.',
            ['done' => $done, 'skipped' => $skipped]));
    }

    public function export(Request $request)
    {
        abort_unless(SignalBoardService::ready(), 404);
        $f = $this->board->filters($request->query());
        $health = TenantAccess::can('capacite.donnees-sante');
        $c = $this->currency();
        $m = fn (?int $minor) => $minor === null ? '' : number_format($minor / (10 ** $c->minor_unit), $c->minor_unit, ',', '');
        $statuses = array_map('__', SignalBoardService::STATUSES);

        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_merge([__('Date du signal'), __('Niveau'), __('Catégorie'), __('Signal'), __('Établissement'), __('Date de soin')],
            $health ? [__('Acte')] : [],
            [__('Montant déclaré'), __('Devise'), __('Statut de la prestation'), __('Statut du signal'), __('Motif'), __('Traité par'), __('Traité le')]), ';');

        $names = [];
        $this->board->scoped($f)->with(['prestation.actType'])->orderBy('alerts.id')->chunk(500, function ($rows) use (&$names, $out, $health, $m, $c, $statuses) {
            $pids = $rows->map(fn ($a) => (int) $a->prestation?->provider_id)->filter()->diff(array_keys($names))->all();
            $names += $this->board->providerNames($pids);
            $users = \App\Models\Tenant\User::whereIn('id', $rows->pluck('cleared_by')->filter()->unique())->get()->mapWithKeys(fn ($u) => [$u->id => $u->name]);
            foreach ($rows as $a) {
                $p = $a->prestation;
                $state = $a->status === 'open' ? $statuses['open'] : ($a->decision ? __(Alert::DECISIONS[$a->decision] ?? $a->decision) : __('Traité'));
                fputcsv($out, array_merge([
                    $a->created_at?->format('d/m/Y H:i'), __('mxconnect.alert.level_' . $a->level), __('mxconnect.alert.cat_' . $a->category),
                    __('mxconnect.alert.code_' . $a->codeKey()), $p ? ($names[(int) $p->provider_id] ?? '#' . $p->provider_id) : '', $p?->care_date ? \Illuminate\Support\Carbon::parse($p->care_date)->format('d/m/Y') : '',
                ], $health ? [(string) $p?->actType?->label] : [], [
                    $m($p?->total_minor), $c->code, $p ? __('mxconnect.prestation.status_' . $p->status) : '', $state,
                    (string) $a->decision_note, $a->cleared_by ? ($users[$a->cleared_by] ?? '') : '', $a->cleared_at?->format('d/m/Y H:i') ?? '',
                ]), ';');
            }
        });
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="signaux-' . $f['from']->format('Ymd') . '-' . $f['to']->format('Ymd') . '.csv"',
        ])->setPrivate();
    }

    /** Ancienne file (tant que la migration 2027_01_11 n'est pas appliquée). */
    private function legacy(Request $request)
    {
        $level = $request->get('level');

        return view('tenant.alerts.legacy', [
            'alerts' => Alert::open()
                ->when(in_array($level, ['normal', 'watch', 'critical']), fn ($q) => $q->where('level', $level))
                ->orderByRaw("FIELD(level, 'critical', 'watch', 'normal')")
                ->orderByDesc('created_at')
                ->paginate(30)->withQueryString(),
            'level'  => $level,
            'counts' => [
                'critical' => Alert::open()->where('level', 'critical')->count(),
                'watch'    => Alert::open()->where('level', 'watch')->count(),
            ],
        ]);
    }
}
