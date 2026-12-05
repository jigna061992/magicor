<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\DemoAccount;
use App\Models\User;
use App\Models\Withdrawal;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Demo withdrawals from a member's main wallet (client 2026-12-05). Of the amount: 5% to the Company Account,
 * 10% to the member's own Activation Fund, 85% to the member. SIMULATION ONLY: nothing is sent to any wallet or chain.
 */
class WithdrawalService
{
    public const COMPANY_PERCENT = '5';

    public const ACTIVATION_PERCENT = '10';

    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /**
     * How an amount divides. Each share rounded to the cent, half up; the member gets the rest, so the parts add up exactly.
     *
     * @return array{amount: string, company_fee: string, activation_share: string, net_amount: string}
     */
    public function split(string $amount): array
    {
        $share = fn (string $percent) => bcdiv(bcadd(bcmul($amount, $percent, 4), '0.5', 4), '100', 2);
        $company = $share(self::COMPANY_PERCENT);
        $activation = $share(self::ACTIVATION_PERCENT);

        return ['amount' => bcadd($amount, '0', 2), 'company_fee' => $company, 'activation_share' => $activation, 'net_amount' => bcsub(bcsub($amount, $company, 2), $activation, 2)];
    }

    /**
     * @throws DomainException
     */
    public function withdraw(User $member, string $amount): Withdrawal
    {
        if ($member->isSuperAdmin() || ! $member->isActivated()) {
            throw new DomainException(__('Only an activated member can withdraw.'));
        }

        return DB::transaction(function () use ($member, $amount) {
            // One withdrawal of this wallet at a time: the second request waits and then sees the new balance.
            $wallet = DemoAccount::whereKey($this->wallets->wallet($member)->id)->lockForUpdate()->firstOrFail();
            $available = $this->wallets->summary($member)['available'];

            if (bccomp($amount, '0', 2) <= 0 || bccomp($amount, number_format($available, 2, '.', ''), 2) > 0) {
                throw new DomainException(__('You can withdraw up to :available demo USDT.', ['available' => number_format($available, 2)]));
            }

            $parts = $this->split($amount);
            $withdrawal = Withdrawal::create($parts + ['user_id' => $member->id, 'status' => 'completed']);
            $ref = $withdrawal->reference();

            foreach ([
                ['company', $this->wallets->system(DemoAccountType::Company), LedgerCategory::IncomeCompanyFee, $parts['company_fee'], "{$ref}: 5% to the Company Account"],
                ['activation', $this->wallets->activationWallet($member), LedgerCategory::IncomeActivationShare, $parts['activation_share'], "{$ref}: 10% to your Activation Fund"],
                ['member', $this->wallets->system(DemoAccountType::Withdrawn), LedgerCategory::Withdrawal, $parts['net_amount'], "{$ref}: 85% withdrawn (demo, nothing is sent)"],
            ] as [$part, $to, $category, $value, $description]) {
                if (bccomp($value, '0', 2) > 0) {
                    $this->wallets->transfer("withdrawal:{$withdrawal->id}:{$part}", $wallet, $to, $category, $value, null, null, $member, $description);
                }
            }

            return $withdrawal;
        });
    }
}
