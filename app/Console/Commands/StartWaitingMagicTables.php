<?php

namespace App\Console\Commands;

use App\Enums\CircleEventType;
use App\Models\Circle;
use App\Models\CircleEvent;
use App\Models\MagicTable;
use App\Services\MagicTable\MagicTableService;
use App\Services\Wallet\CompanyAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Opens Magic Tables that were due before the module existed, in their original order.
 * Running it again does nothing.
 */
class StartWaitingMagicTables extends Command
{
    protected $signature = 'magicor:start-magic-tables';

    protected $description = 'Open Magic Tables that were waiting for the module';

    public function handle(MagicTableService $tables, CompanyAccountService $company): int
    {
        $opened = DB::transaction(function () use ($tables, $company) {
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->firstOrFail();   // same queue as joins

            $events = CircleEvent::where('type', CircleEventType::MagicTableTriggered->value)->whereNotNull('circle_position_id')->orderBy('id')->get()
                ->unique('circle_position_id')
                ->reject(fn (CircleEvent $event) => MagicTable::where('circle_position_id', $event->circle_position_id)->exists());

            foreach ($events as $event) {
                $board = $event->membership()->with('circle', 'user')->firstOrFail();
                $tables->start($board, $board->positions()->findOrFail($event->circle_position_id));
            }

            $balances = $company->systemBalances();

            if ($balances['circulation'] !== 0.0 || $balances['magic_table'] !== 0.0) {
                throw new RuntimeException('The ledger would not balance. Nothing was saved.');
            }

            return $events->count();
        });

        $this->info("{$opened} Magic Table(s) opened. The ledger balances.");

        return self::SUCCESS;
    }
}
