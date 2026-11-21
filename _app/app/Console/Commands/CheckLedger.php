<?php

namespace App\Console\Commands;

use App\Support\StoredStatistics;
use Illuminate\Console\Command;

class CheckLedger extends Command
{
    protected $signature = 'ledger:check';

    protected $description = 'Read-only comparison of frozen payouts with their assigned order snapshots';

    public function handle(): int
    {
        $id = StoredStatistics::ledgerError();
        if ($id !== null) {
            $this->error('Payout ledger mismatch #'.$id);

            return self::FAILURE;
        }$this->info('Frozen payout amounts and assigned order snapshots match. This does not verify bank transfers.');

        return self::SUCCESS;
    }
}
