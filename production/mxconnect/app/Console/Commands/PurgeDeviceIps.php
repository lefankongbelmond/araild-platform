<?php

namespace App\Console\Commands;

use App\Services\Social\DeviceActivityService;
use Illuminate\Console\Command;

/** Lot N2 : efface les adresses IP des appareils inactifs depuis plus de 90 jours. */
class PurgeDeviceIps extends Command
{
    protected $signature = 'social:purge-device-ips';
    protected $description = 'Efface les adresses IP des appareils inactifs depuis plus de 90 jours';

    public function handle(DeviceActivityService $svc): int
    {
        $this->info('Adresses effacées : ' . $svc->purgeIps());

        return self::SUCCESS;
    }
}
