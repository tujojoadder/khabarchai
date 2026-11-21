<?php

namespace App\Console\Commands;

use App\Services\PayoutService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GeneratePayouts extends Command
{
    protected $signature = 'payouts:generate {--week= : Je soptahe ei tarikh pore (Y-m-d), tar hishab freeze hobe. Default = shesh bondho soptah}';

    protected $description = 'Close the last Friday-Thursday week and freeze each restaurant\'s payout amount';

    public function handle(PayoutService $payouts): int
    {
        $start = $this->option('week')
            ? PayoutService::weekStart(Carbon::parse($this->option('week')))
            : PayoutService::weekStart()->subWeek();

        $created = $payouts->generateForWeek($start);

        $this->info("Week {$start->toDateString()} .. {$start->copy()->addDays(6)->toDateString()}: {$created} payout record(s) created.");

        return self::SUCCESS;
    }
}
