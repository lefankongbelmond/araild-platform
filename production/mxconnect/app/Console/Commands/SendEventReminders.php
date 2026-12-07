<?php

namespace App\Console\Commands;

use App\Services\Social\EventService;
use Illuminate\Console\Command;

/** Rappel aux inscrits des événements qui commencent dans les 24 heures (lot C1, 2026-12-23). */
class SendEventReminders extends Command
{
    protected $signature = 'social:event-reminders';
    protected $description = 'Rappelle aux inscrits les événements des prochaines 24 heures (une fois par inscription).';

    public function handle(EventService $events): int
    {
        $this->info('Rappels envoyés : ' . $events->remindDue());

        return self::SUCCESS;
    }
}
