<?php

namespace App\Console\Commands;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Enums\PlacementSource;
use App\Models\Circle;
use App\Models\DemoLedgerEntry;
use App\Services\Circle\CircleDistributionService;
use App\Services\Circle\CirclePlacementService;
use App\Services\Circle\PendingPlacement;
use App\Services\Wallet\CompanyAccountService;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Upgrades from before the rule was applied left their amount in the pending account.
 * This places them as the engine does now. Running it again does nothing.
 */
class ReleaseConfirmedUpgrades extends Command
{
    protected $signature = 'magicor:release-upgrades';

    protected $description = 'Place circle upgrades that were waiting for their rule';

    public function handle(CircleDistributionService $distribution, CirclePlacementService $placements, DemoWalletService $wallets, CompanyAccountService $company): int
    {
        $released = DB::transaction(function () use ($distribution, $placements, $wallets, $company) {
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->firstOrFail();   // same queue as joins

            $waiting = DemoLedgerEntry::where('to_account_id', $wallets->system(DemoAccountType::PendingRules)->id)
                ->where('category', LedgerCategory::CircleUpgrade->value)->orderBy('id')->get()
                ->reject(fn (DemoLedgerEntry $entry) => DemoLedgerEntry::where('idempotency_key', "release:{$entry->id}")->exists());

            foreach ($waiting as $entry) {
                $member = $entry->membership->user;
                $board = $member->circleMemberships()->with('circle', 'user')->where('recycle_no', 0)
                    ->whereHas('circle', fn ($q) => $q->where('level', $entry->circle->level + 1))->firstOrFail();

                $distribution->releaseUpgrade($entry);
                $placements->process(new PendingPlacement($member, $board->circle->level, 1, PlacementSource::UpgradeEntry, $board));
            }

            if ($company->systemBalances()['circulation'] !== 0.0) {
                throw new RuntimeException('The ledger would not balance. Nothing was saved.');
            }

            return $waiting->count();
        });

        $this->info("{$released} waiting upgrade(s) placed. The ledger balances.");

        return self::SUCCESS;
    }
}
