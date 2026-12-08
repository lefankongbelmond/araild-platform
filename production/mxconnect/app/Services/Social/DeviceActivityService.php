<?php

namespace App\Services\Social;

use App\Models\Central\PublicAccount;
use App\Models\Social\AccountDevice;
use App\Support\DeviceLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Lot N2 : dernière activité des comptes membres par appareil (App Center → Comptes et appareils).
 *
 * - Type d'appareil, système et navigateur : lus dans l'agent utilisateur (indicatif).
 * - Mode (site, application installée, application Android) et type de réseau : envoyés par la page
 *   (API « Network Information » du navigateur, seulement si elle existe ; sinon « non communiqué »).
 * - Adresse IP : la dernière seulement, effacée après RETENTION_DAYS jours (purgeIps).
 * Aucune localisation, aucun identifiant d'appareil, aucun suivi hors de MX-CONNECT.
 */
class DeviceActivityService
{
    public const RETENTION_DAYS = 90;
    public const MAX_DEVICES = 10;
    public const TOUCH_EVERY = 1800;   // secondes entre deux enregistrements pour une même session

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= Schema::connection('central')->hasTable('account_devices');
    }

    /** Enregistre l'activité de l'appareil courant. $client = ['mode' => …, 'net' => …, 'eff' => …] venant de la page. */
    public function touch(PublicAccount $account, Request $request, array $client = [], bool $login = false): ?AccountDevice
    {
        if (! self::ready()) {
            return null;
        }
        $p = DeviceLabel::parse($request->userAgent());
        $key = sha1($p['type'] . '|' . $p['os'] . '|' . $p['browser']);
        $now = now();
        $values = ['device_type' => $p['type'], 'os' => $p['os'] ?: null, 'browser' => $p['browser'] ?: null,
            'last_ip' => $request->ip(), 'last_seen_at' => $now];
        if ($login) {
            $values['last_login_at'] = $now;
        }
        foreach (['mode' => 'app_mode', 'net' => 'net_type', 'eff' => 'net_effective'] as $in => $col) {
            if (! empty($client[$in])) {
                $values[$col] = $client[$in];
            }
        }
        if (($client['net'] ?? null) && empty($client['eff'])) {
            $values['net_effective'] = null;
        }
        $device = AccountDevice::query()->firstOrNew(['public_account_id' => $account->id, 'device_key' => $key]);
        if (! $device->exists) {
            $device->first_seen_at = $now;
        }
        $device->fill($values)->save();

        $ids = AccountDevice::where('public_account_id', $account->id)->orderByDesc('last_seen_at')->orderByDesc('id')->pluck('id');
        if ($ids->count() > self::MAX_DEVICES) {
            AccountDevice::whereIn('id', $ids->slice(self::MAX_DEVICES)->all())->delete();
        }

        return $device;
    }

    /** Enregistrement « au fil des pages » : au plus une fois toutes les 30 min par session. */
    public function touchFromSession(PublicAccount $account, Request $request): void
    {
        $at = (int) $request->session()->get('mx_dev_at', 0);
        if (time() - $at < self::TOUCH_EVERY) {
            return;
        }
        $request->session()->put('mx_dev_at', time());
        try {
            $this->touch($account, $request);
        } catch (\Throwable $e) {
            report($e);   // ne jamais bloquer une page pour une statistique
        }
    }

    /** Efface les adresses IP de plus de RETENTION_DAYS jours. */
    public function purgeIps(): int
    {
        if (! self::ready()) {
            return 0;
        }

        return AccountDevice::whereNotNull('last_ip')->where('last_seen_at', '<', now()->subDays(self::RETENTION_DAYS))->update(['last_ip' => null]);
    }
}
