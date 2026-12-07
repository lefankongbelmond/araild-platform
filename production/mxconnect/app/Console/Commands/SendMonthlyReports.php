<?php

namespace App\Console\Commands;

use App\Services\MonthlyReportService;
use Illuminate\Console\Command;

/** Rapports mensuels par e-mail (lot A3) : idempotent, sans effet si l'e-mail n'est pas configuré. */
class SendMonthlyReports extends Command
{
    protected $signature = 'reports:monthly';
    protected $description = 'Envoie le rapport du mois écoulé aux personnes abonnées (une fois par mois et par abonnement).';

    public function handle(MonthlyReportService $svc): int
    {
        $r = $svc->runDue();
        $this->line($r['configured']
            ? "envoyés={$r['sent']} échecs={$r['failed']} arrêtés={$r['revoked']}"
            : 'e-mail non configuré : aucun envoi');

        return self::SUCCESS;
    }
}
