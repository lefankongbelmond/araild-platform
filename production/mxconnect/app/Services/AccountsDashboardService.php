<?php

namespace App\Services;

use App\Models\Social\AccountDevice;
use App\Services\Social\DeviceActivityService;
use App\Support\CountryCatalog;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N2 : tableau de bord « Comptes et appareils » de l'App Center (super-admin).
 * Une ligne par compte membre, avec l'appareil utilisé le plus récemment. Tous les chiffres sont COMPTÉS
 * dans les tables (aucune estimation). Les comptes de démonstration sont exclus.
 */
class AccountsDashboardService
{
    public const PERIODS = ['7' => '7 derniers jours', '30' => '30 derniers jours', '90' => '90 derniers jours', 'older' => 'Plus de 90 jours', 'never' => 'Jamais vu depuis la mise en place'];
    public const STATUSES = ['active' => 'Actif', 'suspended' => 'Suspendu'];
    public const PUSH = ['yes' => 'Activées', 'no' => 'Non activées'];
    public const EXPORT_MAX = 20000;

    /** Filtres lus dans l'adresse (valeurs hors liste ignorées). */
    public function filters(Request $r): array
    {
        $in = fn (string $k, array $allowed) => in_array($v = (string) $r->query($k, ''), $allowed, true) ? $v : '';

        return array_filter([
            'q' => mb_substr(trim((string) $r->query('q', '')), 0, 80),
            'seen' => $in('seen', array_map('strval', array_keys(self::PERIODS))),
            'country' => $in('country', array_keys(CountryCatalog::all())),
            'city' => mb_substr(trim((string) $r->query('city', '')), 0, 80),
            'gender' => $in('gender', [...array_keys(AccountDevice::GENDERS), 'none']),
            'type' => $in('type', array_keys(AccountDevice::TYPES)),
            'os' => mb_substr(trim((string) $r->query('os', '')), 0, 20),
            'mode' => $in('mode', array_keys(AccountDevice::MODES)),
            'net' => $in('net', array_keys(AccountDevice::NETWORKS)),
            'push' => $in('push', array_keys(self::PUSH)),
            'status' => $in('status', array_keys(self::STATUSES)),
        ], fn ($v) => $v !== '');
    }

    public static function ready(): bool
    {
        return DeviceActivityService::ready() && Schema::connection('central')->hasColumn('public_accounts', 'gender');
    }

    /** Requête de base : comptes + appareil le plus récent + nombre d'appareils avec notifications. */
    public function query(array $f): Builder
    {
        $db = DB::connection('central');
        $latest = $db->query()->fromSub(
            $db->table('account_devices')->selectRaw('account_devices.*, ROW_NUMBER() OVER (PARTITION BY public_account_id ORDER BY last_seen_at DESC, id DESC) AS rn'),
            'ranked')->where('rn', 1);
        $push = Schema::connection('central')->hasTable('push_subscriptions')
            ? $db->table('push_subscriptions')->selectRaw('public_account_id, COUNT(*) AS n')->groupBy('public_account_id') : null;

        $q = $db->table('public_accounts as a')
            ->leftJoinSub($latest, 'd', 'd.public_account_id', '=', 'a.id')
            ->where('a.is_demo', false);
        if ($push) {
            $q->leftJoinSub($push, 'p', 'p.public_account_id', '=', 'a.id');
        }
        $q->select(['a.id', 'a.first_name', 'a.last_name', 'a.email', 'a.phone', 'a.city', 'a.country_code', 'a.gender', 'a.created_at', 'a.suspended_at',
            'd.device_type', 'd.os', 'd.browser', 'd.app_mode', 'd.net_type', 'd.net_effective', 'd.last_ip', 'd.last_seen_at', 'd.last_login_at'])
            ->selectRaw($push ? 'COALESCE(p.n, 0) AS push_devices' : '0 AS push_devices');

        if ($s = $f['q'] ?? null) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s) . '%';
            $q->where(fn ($w) => $w->where('a.first_name', 'like', $like)->orWhere('a.last_name', 'like', $like)
                ->orWhere('a.email', 'like', $like)->orWhere('a.phone', 'like', $like)
                ->orWhereRaw("CONCAT(a.first_name, ' ', a.last_name) LIKE ?", [$like]));
        }
        match ($f['seen'] ?? null) {
            '7', '30', '90' => $q->where('d.last_seen_at', '>=', now()->subDays((int) $f['seen'])),
            'older' => $q->where('d.last_seen_at', '<', now()->subDays(90)),
            'never' => $q->whereNull('d.id'),
            default => null,
        };
        if ($c = $f['country'] ?? null) { $q->where('a.country_code', $c); }
        if ($c = $f['city'] ?? null) { $q->where('a.city', 'like', '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $c) . '%'); }
        if ($g = $f['gender'] ?? null) { $g === 'none' ? $q->whereNull('a.gender') : $q->where('a.gender', $g); }
        if ($t = $f['type'] ?? null) { $q->where('d.device_type', $t); }
        if ($o = $f['os'] ?? null) { $q->where('d.os', $o); }
        if ($m = $f['mode'] ?? null) { $q->where('d.app_mode', $m); }
        if ($n = $f['net'] ?? null) { $n === 'unknown' ? $q->whereNotNull('d.id')->where(fn ($w) => $w->whereNull('d.net_type')->orWhere('d.net_type', 'unknown')) : $q->where('d.net_type', $n); }
        if (($f['push'] ?? null) && $push) {
            $f['push'] === 'yes' ? $q->whereNotNull('p.n') : $q->whereNull('p.n');
        }
        if ($st = $f['status'] ?? null) { $st === 'active' ? $q->whereNull('a.suspended_at') : $q->whereNotNull('a.suspended_at'); }

        return $q;
    }

    /** Chiffres clés sur l'ensemble filtré (comptages réels). */
    public function summary(array $f): array
    {
        $base = fn () => DB::connection('central')->query()->fromSub($this->query($f), 'x');
        $count = fn (string $col) => $base()->selectRaw("COALESCE($col, '') AS k, COUNT(*) AS n")->groupBy('k')->orderByDesc('n')->pluck('n', 'k')->all();

        return [
            'total' => $base()->count(),
            'active30' => $base()->where('last_seen_at', '>=', now()->subDays(30))->count(),
            'push' => $base()->where('push_devices', '>', 0)->count(),
            'types' => $count('device_type'),
            'modes' => $count('app_mode'),
            'nets' => $count('net_type'),
            'genders' => $count('gender'),
            'countries' => array_slice($count('country_code'), 0, 8, true),
            'oses' => array_filter($count('os'), fn ($k) => $k !== '', ARRAY_FILTER_USE_KEY),
        ];
    }
}
