<?php

namespace App\Console\Commands;

use App\Services\Social\EditorialService;
use Illuminate\Console\Command;

/** Lot N3 : publie les publications programmées arrivées à leur heure (validées). */
class PublishScheduledPosts extends Command
{
    protected $signature = 'social:scheduled-posts {--limit=20}';
    protected $description = 'Publie les publications programmées du planning éditorial des pages';

    public function handle(EditorialService $svc): int
    {
        $this->info('Publications mises en ligne : ' . $svc->publishDue((int) $this->option('limit')));

        return self::SUCCESS;
    }
}
