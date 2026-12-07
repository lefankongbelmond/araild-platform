<?php

namespace App\Console\Commands;

use App\Payments\CamPay\CamPayService;
use Illuminate\Console\Command;

/** Relit auprès de CamPay les paiements en attente et applique ceux qui ont réussi (idempotent). */
class SyncCamPay extends Command
{
    protected $signature = 'payments:campay-sync {--limit=50}';
    protected $description = 'Relit les transactions CamPay en attente et applique les paiements réussis';

    public function handle(CamPayService $svc): int
    {
        $this->info('Transactions relues : ' . $svc->syncPending((int) $this->option('limit')));

        return self::SUCCESS;
    }
}
