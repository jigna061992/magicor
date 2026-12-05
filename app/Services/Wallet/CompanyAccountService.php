<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType;
use App\Models\DemoAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The Company Account: the platform's own ledger. It is not a member and never sponsors anyone.
 * It receives an allocation when a rule needs a sponsor who does not exist (client answer Q3).
 */
class CompanyAccountService
{
    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    public function account(): DemoAccount
    {
        return $this->wallets->system(DemoAccountType::Company);
    }

    public function balance(): float
    {
        return $this->wallets->balance($this->account());
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function ledger(array $filters = []): LengthAwarePaginator
    {
        return $this->wallets->accountHistory($this->account(), $filters);
    }

    /**
     * The other system accounts, and the circulation check that must always be zero.
     *
     * @return array{club_fund: float, activation_fund: float, magic_table: float, pending_rules: float, circulation: float}
     */
    public function systemBalances(): array
    {
        return collect([DemoAccountType::ClubFund, DemoAccountType::ActivationFund, DemoAccountType::MagicTable, DemoAccountType::PendingRules, DemoAccountType::Circulation])
            ->mapWithKeys(fn (DemoAccountType $type) => [$type->value => $this->wallets->balance($this->wallets->system($type))])
            ->all();
    }
}
