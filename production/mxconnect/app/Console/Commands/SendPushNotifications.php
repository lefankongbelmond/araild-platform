<?php

namespace App\Console\Commands;

use App\Services\Social\PushService;
use Illuminate\Console\Command;

/** Lot N1 : envoie les notifications « push » restées en attente (les autres partent à la fin de la requête). */
class SendPushNotifications extends Command
{
    protected $signature = 'social:push {--limit=300}';
    protected $description = 'Envoie aux appareils des membres les notifications push en attente';

    public function handle(PushService $svc): int
    {
        $this->info('Appareils prévenus : ' . $svc->flush((int) $this->option('limit')));

        return self::SUCCESS;
    }
}
