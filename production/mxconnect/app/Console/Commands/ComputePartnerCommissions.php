<?php

namespace App\Console\Commands;

use App\Services\Partner\PartnerCommissionService;
use Illuminate\Console\Command;

/** Calcule les commissions des partenaires sur les factures payées (idempotent) et répercute les factures annulées. */
class ComputePartnerCommissions extends Command
{
    protected $signature = 'partners:commissions';
    protected $description = 'Calcule les commissions des partenaires sur les factures d’abonnement payées';

    public function handle(PartnerCommissionService $svc): int
    {
        if (! PartnerCommissionService::ready()) {
            return self::SUCCESS;
        }
        $r = $svc->computeDue();
        $this->info("Commissions créées : {$r['created']} ; factures annulées répercutées : {$r['voided']}");

        return self::SUCCESS;
    }
}
