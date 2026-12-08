<?php

namespace App\Console\Commands;

use App\Enums\CircleEventType;
use App\Models\Circle;
use App\Models\CircleEvent;
use App\Models\MagicTable;
use App\Models\MagicTablePosition;
use App\Services\MagicTable\MagicTableService;
use App\Services\Wallet\CompanyAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Opens Magic Tables that were due before the module existed, in their original order; each opening fills the next
 * seat of the oldest open table (client 2026-12-08). Running it again does nothing.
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

            $before = MagicTablePosition::count();

            foreach ($events as $event) {
                $board = $event->membership()->with('circle', 'user')->firstOrFail();
                $tables->start($board, $board->positions()->findOrFail($event->circle_position_id));
            }

            $seated = MagicTablePosition::count() - $before;
            $balances = $company->systemBalances();

            if ($balances['circulation'] !== 0.0 || $balances['magic_table'] !== 0.0) {
                throw new RuntimeException('The ledger would not balance. Nothing was saved.');
            }

            return [$events->count(), $seated];
        });

        $this->info("{$opened[0]} Magic Table(s) opened, {$opened[1]} seat(s) filled. The ledger balances.");

        return self::SUCCESS;
    }
}