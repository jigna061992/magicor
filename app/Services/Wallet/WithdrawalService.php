<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\DemoAccount;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalItem;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Demo withdrawals from a member's main wallet (client 2026-12-07). All income waits in the wallet. Of the amount withdrawn,
 * 50% goes to the Club Fund; the other half is split 5% Company Account, 10% the member's own Activation Fund, 85% the member.
 * Circle N income can only be taken while the member has N activated directs (see WithdrawableIncomeService).
 * SIMULATION ONLY: nothing is sent to any wallet or chain.
 */
class WithdrawalService
{
    public const CLUB_PERCENT = '50';

    public const COMPANY_PERCENT = '5';

    public const ACTIVATION_PERCENT = '10';

    public function __construct(private readonly DemoWalletService $wallets, private readonly WithdrawableIncomeService $income)
    {
    }

    /**
     * How an amount divides. $clubPercent goes to the Club Fund; of the rest 5% Company, 10% Activation Fund, 85% the member.
     * The member's part is rounded down to the cent, so an odd cent goes to the Club Fund. Company and activation are each
     * rounded half up; the member gets the remainder, so the parts always add up exactly.
     *
     * @return array{amount: string, club_share: string, company_fee: string, activation_share: string, net_amount: string}
     */
    public function split(string $amount, string $clubPercent = self::CLUB_PERCENT): array
    {
        $amount = bcadd($amount, '0', 2);
        $rest = bcdiv(bcmul($amount, bcsub('100', $clubPercent, 4), 4), '100', 2);
        $club = bcsub($amount, $rest, 2);
        $share = fn (string $percent) => bcdiv(bcadd(bcmul($rest, $percent, 4), '0.5', 4), '100', 2);
        $company = $share(self::COMPANY_PERCENT);
        $activation = $share(self::ACTIVATION_PERCENT);

        return ['amount' => $amount, 'club_share' => $club, 'company_fee' => $company, 'activation_share' => $activation, 'net_amount' => bcsub(bcsub($rest, $company, 2), $activation, 2)];
    }

    /**
     * Split of what is taken from several sources: circle and Magic Table income give 50% to the Club Fund, bonuses the
     * configured share (default none). $taken is source => amount.
     *
     * @param  array<string, string>  $taken
     * @return array{amount: string, club_share: string, company_fee: string, activation_share: string, net_amount: string}
     */
    public function splitTaken(array $taken): array
    {
        $income = '0.00';
        $bonus = '0.00';
        foreach ($taken as $source => $part) {
            str_contains($source, ':') ? $income = bcadd($income, $part, 2) : $bonus = bcadd($bonus, $part, 2);
        }

        $one = $this->split($income, self::CLUB_PERCENT);
        $two = $this->split($bonus, $this->bonusClubPercent());

        $sum = [];
        foreach ($one as $key => $value) {
            $sum[$key] = bcadd($value, $two[$key], 2);
        }

        return $sum;
    }

    /**
     * What the member can ask for now: the withdrawable income without the Club Fund share.
     * The "*_gross" values are before that share, the "*_available" values after it.
     *
     * @param  array<string, mixed>  $summary  WithdrawableIncomeService::summary()
     * @return array{income_gross: string, bonus_gross: string, income_available: string, bonus_available: string, available: string, gross: string, fixed: string, can_withdraw: bool}
     */
    public function quote(array $summary): array
    {
        // $summary['withdrawable'] is already limited to the wallet balance.
        $left = $summary['withdrawable'];
        $gross = ['income' => '0.00', 'bonus' => '0.00'];
        foreach ($summary['sources'] as $source) {
            $part = $this->smaller($source['withdrawable'], $left);
            $pool = str_contains($source['source'], ':') ? 'income' : 'bonus';
            $gross[$pool] = bcadd($gross[$pool], $part, 2);
            $left = bcsub($left, $part, 2);
        }

        $income = $this->split($gross['income'], self::CLUB_PERCENT);
        $bonus = $this->split($gross['bonus'], $this->bonusClubPercent());
        $incomeAvailable = bcsub($income['amount'], $income['club_share'], 2);
        $bonusAvailable = bcsub($bonus['amount'], $bonus['club_share'], 2);

        return [
            'income_gross' => $gross['income'], 'bonus_gross' => $gross['bonus'],
            'income_available' => $incomeAvailable, 'bonus_available' => $bonusAvailable,
            'available' => bcadd($incomeAvailable, $bonusAvailable, 2),
            // Client 2026-12-14: a withdrawal is exactly self::fixedAmount() (before the Club Fund share)
            'gross' => bcadd($gross['income'], $gross['bonus'], 2),
            'fixed' => self::fixedAmount(),
            'can_withdraw' => bccomp(bcadd($gross['income'], $gross['bonus'], 2), self::fixedAmount(), 2) >= 0,
        ];
    }

    /** Every withdrawal is exactly this amount (config magicor.withdrawal.amount, 50 demo USDT). */
    public static function fixedAmount(): string
    {
        return number_format((float) config('magicor.withdrawal.amount', 50), 2, '.', '');
    }

    private function bonusClubPercent(): string
    {
        return (string) config('magicor.withdrawal.bonus_club_percent', 0);
    }

    private function smaller(string $a, string $b): string
    {
        return bccomp($a, $b, 2) > 0 ? $b : $a;
    }

    /**
     * One withdrawal of exactly fixedAmount() (50 demo USDT, before the Club Fund share). Not less, not more.
     *
     * @throws DomainException
     */
    public function withdraw(User $member): Withdrawal
    {
        if ($member->isSuperAdmin() || ! $member->isActivated()) {
            throw new DomainException(__('Only an activated member can withdraw.'));
        }

        return DB::transaction(function () use ($member) {
            // One withdrawal of this wallet at a time: the second request waits and then sees the new balance.
            $wallet = DemoAccount::whereKey($this->wallets->wallet($member)->id)->lockForUpdate()->firstOrFail();
            $summary = $this->income->summary($member);

            // Terms & Conditions 1 and 2 (client 2026-12-11 / 2026-12-14), checked here so no request can skip them
            if ($summary['first_withdrawal_blocked']) {
                throw new DomainException(__('To receive your first withdrawal, you must have at least 1 eligible Direct Sponsor.'));
            }
            if ($summary['new_direct_blocked']) {
                throw new DomainException(__('To withdraw again, you must have at least 1 new eligible Direct Sponsor since your last withdrawal.'));
            }

            $quote = $this->quote($summary);
            $fixed = self::fixedAmount();

            if (! $quote['can_withdraw']) {
                throw new DomainException(__('A withdrawal is exactly :fixed demo USDT. You can withdraw when :fixed demo USDT of your income is available (now :have). Income of a circle stays on hold until you have as many activated direct referrals as the circle number.', ['fixed' => number_format((float) $fixed, 2), 'have' => number_format((float) $quote['gross'], 2)]));
            }

            // Take the fixed amount (gross, before the Club Fund share) from circle and table income first, then from bonuses.
            $fromIncome = $this->smaller($fixed, $quote['income_gross']);
            $left = ['income' => $fromIncome, 'bonus' => bcsub($fixed, $fromIncome, 2)];

            // Take it from the sources that may be withdrawn, in the order of WithdrawableIncomeService.
            $taken = [];
            foreach ($summary['sources'] as $source) {
                $pool = str_contains($source['source'], ':') ? 'income' : 'bonus';
                $part = $this->smaller($source['withdrawable'], $left[$pool]);
                if (bccomp($part, '0', 2) > 0) {
                    $taken[$source['source']] = $part;
                    $left[$pool] = bcsub($left[$pool], $part, 2);
                }
            }

            $parts = $this->splitTaken($taken);
            $withdrawal = Withdrawal::create($parts + ['user_id' => $member->id, 'status' => 'completed']);
            foreach ($taken as $source => $part) {
                WithdrawalItem::create(['withdrawal_id' => $withdrawal->id, 'source' => $source, 'amount' => $part]);
            }
            $ref = $withdrawal->reference();

            foreach ([
                ['club', $this->wallets->system(DemoAccountType::ClubFund), LedgerCategory::WithdrawalClubShare, $parts['club_share'], "{$ref}: to the Club Fund"],
                ['company', $this->wallets->system(DemoAccountType::Company), LedgerCategory::IncomeCompanyFee, $parts['company_fee'], "{$ref}: 5% to the Company Account"],
                ['activation', $this->wallets->activationWallet($member), LedgerCategory::IncomeActivationShare, $parts['activation_share'], "{$ref}: 10% to your Activation Fund"],
                ['member', $this->wallets->system(DemoAccountType::Withdrawn), LedgerCategory::Withdrawal, $parts['net_amount'], "{$ref}: net amount withdrawn (demo, nothing is sent)"],
            ] as [$part, $to, $category, $value, $description]) {
                if (bccomp($value, '0', 2) > 0) {
                    $this->wallets->transfer("withdrawal:{$withdrawal->id}:{$part}", $wallet, $to, $category, $value, null, null, $member, $description);
                }
            }

            return $withdrawal;
        });
    }
}
