<?php

namespace Database\Seeders;

use App\Enums\DemoAccountType;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Database\Seeder;

/**
 * The Company Account and the other system accounts. They are ledger accounts, not members. Safe to run repeatedly.
 */
class CompanyAccountSeeder extends Seeder
{
    public function run(DemoWalletService $wallets): void
    {
        foreach (DemoAccountType::cases() as $type) {
            if (! $type->isPersonal()) {
                $wallets->system($type);
            }
        }

        $this->command?->info('Company Account and system accounts are ready.');
    }
}
