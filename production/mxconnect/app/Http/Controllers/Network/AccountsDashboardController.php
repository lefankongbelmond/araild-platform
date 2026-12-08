<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Social\AccountDevice;
use App\Services\AccountsDashboardService;
use App\Support\CountryCatalog;
use App\Support\NetworkAccess;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lot N2 : App Center → Comptes et appareils. Liste filtrable des comptes membres (dernier appareil, mode,
 * réseau, pays, ville, sexe déclarés), chiffres clés comptés, export Excel/CSV JOURNALISÉ.
 * Adresse IP : seulement pour le super-administrateur et l'administrateur sécurité (capacite.ip-appareils).
 */
class AccountsDashboardController extends Controller
{
    public function __construct(private AccountsDashboardService $svc) {}

    public function index(Request $request)
    {
        $this->authorize('network-route');
        $ready = AccountsDashboardService::ready();
        $f = $ready ? $this->svc->filters($request) : [];
        $rows = $ready ? $this->svc->query($f)->orderByRaw('d.last_seen_at IS NULL, d.last_seen_at DESC')->orderByDesc('a.id')->paginate(50)->withQueryString() : null;
        $oses = $ready ? DB::connection('central')->table('account_devices')->whereNotNull('os')->distinct()->orderBy('os')->pluck('os') : collect();
        $exports = $ready ? DB::connection('central')->table('account_export_logs')->orderByDesc('id')->limit(5)->get() : collect();

        return view('network.appcenter.accounts', [
            'ready' => $ready, 'f' => $f, 'rows' => $rows, 'sum' => $ready ? $this->svc->summary($f) : null,
            'oses' => $oses, 'exports' => $exports, 'showIp' => NetworkAccess::can($request->user('network'), 'capacite.ip-appareils'),
            'countries' => CountryCatalog::all(),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('network-route');
        abort_unless(AccountsDashboardService::ready(), 404);
        $user = $request->user('network');
        $f = $this->svc->filters($request);
        $showIp = NetworkAccess::can($user, 'capacite.ip-appareils');
        $list = $this->svc->query($f)->orderByDesc('a.id')->limit(AccountsDashboardService::EXPORT_MAX)->get();
        $countries = CountryCatalog::all();
        $lbl = fn (array $map, ?string $k) => $k !== null && isset($map[$k]) ? __($map[$k]) : '';
        $date = fn ($v) => $v ? Carbon::parse($v)->format('Y-m-d H:i') : '';

        $head = [__('N°'), __('Prénom'), __('Nom'), __('E-mail'), __('Téléphone'), __('Inscrit le'), __('Statut'), __('Pays'), __('Ville'), __('Sexe'),
            __('Dernière activité'), __('Dernière connexion'), __('Appareil'), __('Système'), __('Navigateur'), __('Mode'), __('Réseau'), __('Débit estimé'),
            __('Appareils avec notifications')];
        if ($showIp) {
            $head[] = __('Dernière adresse IP');
        }
        $rows = [$head];
        foreach ($list as $r) {
            $line = [$r->id, $r->first_name, $r->last_name, (string) $r->email, (string) $r->phone, $date($r->created_at),
                $r->suspended_at ? __('Suspendu') : __('Actif'), $countries[$r->country_code][1] ?? '', (string) $r->city, $lbl(AccountDevice::GENDERS, $r->gender),
                $date($r->last_seen_at), $date($r->last_login_at), $lbl(AccountDevice::TYPES, $r->device_type), (string) $r->os, (string) $r->browser,
                $lbl(AccountDevice::MODES, $r->app_mode), $lbl(AccountDevice::NETWORKS, $r->net_type), strtoupper((string) $r->net_effective), (int) $r->push_devices];
            if ($showIp) {
                $line[] = (string) $r->last_ip;
            }
            $rows[] = $line;
        }
        $xlsx = SimpleXlsx::available() && $request->query('format') !== 'csv';
        DB::connection('central')->table('account_export_logs')->insert([
            'network_user_id' => $user?->id, 'network_user_name' => mb_substr((string) ($user?->name ?: $user?->email), 0, 160),
            'filters' => json_encode($f, JSON_UNESCAPED_UNICODE), 'rows' => $list->count(), 'with_ip' => $showIp,
            'format' => $xlsx ? 'xlsx' : 'csv', 'created_at' => now(),
        ]);
        $name = 'comptes-appareils-' . now()->format('Ymd-Hi');
        if (! $xlsx) {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $line) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $line), ';');
            }
            rewind($out);

            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$name}.csv\"", 'Cache-Control' => 'no-store'])->setPrivate();
        }

        return response(SimpleXlsx::build([__('Comptes et appareils') => $rows]), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$name}.xlsx\"", 'Cache-Control' => 'no-store',
        ])->setPrivate();
    }
}
