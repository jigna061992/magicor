<?php

namespace App\Console\Commands;

use App\Services\MagicTable\MagicTableService;
use App\Services\Wallet\FundFlowService;
use DomainException;
use Illuminate\Console\Command;

/**
 * One-time correction (client 2026-12-07): the Root takes no Magic Table seat. Gives back the Root's old seats and
 * moves the next members up, see MagicTableService::removeRootSeats(). Running it again does nothing. SIMULATION ONLY.
 */
class RemoveRootTableSeats extends Command
{
    protected $signature = 'magicor:remove-root-seats';

    protected $description = 'Give back the Magic Table seats the Root took and move the next members up. Demo credits only';

    public function handle(MagicTableService $tables, FundFlowService $funds): int
    {
        try {
            $done = $tables->removeRootSeats();
        } catch (DomainException $e) {
            $this->error($e->getMessage().' Nothing was changed.');

            return self::FAILURE;
        }

        foreach ($done as $line) {
            $this->line($line);
        }
        $this->info(count($done).' seat(s) corrected. '.($funds->platformSummary()['balanced'] ? 'The ledger balances.' : 'WARNING: the ledger does not balance.'));

        return self::SUCCESS;
    }
}
