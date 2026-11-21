<?php

namespace App\Console\Commands;

use App\Support\StoredStatistics;
use Illuminate\Console\Command;

class RebuildSummaries extends Command
{
    protected $signature = 'summaries:rebuild';

    protected $description = 'Recompute stored counters from authoritative rows (requires maintenance mode and paused cron/queues)';

    public function handle(): int
    {
        if (! app()->environment('testing') && ! app()->isDownForMaintenance()) {
            $this->error('Enable maintenance mode and pause cron/queues first.');

            return self::FAILURE;
        }
        StoredStatistics::rebuild();
        $this->info('Summary columns and daily rows rebuilt.');

        return self::SUCCESS;
    }
}
