<?php

namespace App\Services\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\DemoLedgerEntry;
use App\Models\DirectReferralIncentiveSetting;
use App\Models\User;
use App\Services\Wallet\DemoWalletService;
use DomainException;
use Throwable;

/**
 * The Club Fund as a whole: its five shares, what was paid of each, and what is kept for each. DEMO CREDITS ONLY.
 * The rules of every share are in its own service.
 */
class ClubFundService
{
    public function __construct(
        private readonly DemoWalletService $wallets,
        private readonly DirectReferralIncentiveService $referral,
        private readonly ValueBackBonusService $valueBack,
        private readonly RoyaltyService $royalty,
        private readonly SalaryService $salary,
        private readonly CompanyShareService $company,
    ) {
    }

    /**
     * @return array<string, array{name: string, percent: string, service: ClubFundDistribution, category: LedgerCategory, when: string, route: string}>
     */
    private function shares(): array
    {
        $percent = config('magicor.club_fund_shares');

        return [
            'value_back' => ['name' => __('Value Back Bonus'), 'percent' => (string) $percent['Value Back Bonus'], 'service' => $this->valueBack, 'category' => LedgerCategory::ValueBackBonus, 'when' => __('Every night, 00:10'), 'route' => 'admin.value-back.index'],
            'referral' => ['name' => __('Direct Referral Incentive'), 'percent' => DirectReferralIncentiveSetting::current()->incentive_percent, 'service' => $this->referral, 'category' => LedgerCategory::DirectReferralIncentive, 'when' => __('Every night, 00:05'), 'route' => 'admin.referral-incentive.index'],
            'royalty' => ['name' => __('Royalty'), 'percent' => (string) $percent['Royalty'], 'service' => $this->royalty, 'category' => LedgerCategory::Royalty, 'when' => __('Every Monday, 00:15'), 'route' => 'admin.royalty.index'],
            'salary' => ['name' => __('Salary'), 'percent' => (string) $percent['Salary'], 'service' => $this->salary, 'category' => LedgerCategory::Salary, 'when' => __('On the 1st, 00:20'), 'route' => 'admin.salary.index'],
            'company' => ['name' => __('Company Account'), 'percent' => (string) config('magicor.company_account_percent'), 'service' => $this->company, 'category' => LedgerCategory::CompanyShare, 'when' => __('Every night, 00:25'), 'route' => 'admin.company'],
        ];
    }

    /**
     * Collected = paid + kept for the shares + free. "Free" is money that belongs to no share: it appears only when the
     * percentages do not add up to 100, or when carrying forward was switched off.
     *
     * @return array{collected: string, paid: string, balance: string, free: string, rows: array<string, array{name: string, percent: float, paid: string, kept: string, when: string, route: string, last: ?\Illuminate\Database\Eloquent\Model}>}
     */
    public function overview(): array
    {
        $fund = $this->wallets->system(DemoAccountType::ClubFund)->id;
        $sum = fn ($query) => sprintf('%.2F', $query->sum('amount'));
        $collected = $sum(DemoLedgerEntry::where('to_account_id', $fund));
        $paid = $sum(DemoLedgerEntry::where('from_account_id', $fund));
        $free = $balance = bcsub($collected, $paid, 2);
        $rows = [];

        foreach ($this->shares() as $key => $share) {
            $kept = $share['service']->kept($share['percent']);
            $free = bcsub($free, $kept, 2);
            $rows[$key] = [
                'name' => $share['name'],
                'percent' => (float) $share['percent'],
                'paid' => $sum(DemoLedgerEntry::where('category', $share['category'])),
                'kept' => $kept,
                'when' => $share['when'],
                'route' => $share['route'],
                'last' => $share['service']->lastRun(),
                'due' => $share['service']->due(),
            ];
        }

        return ['collected' => $collected, 'paid' => $paid, 'balance' => $balance, 'free' => $free, 'rows' => $rows];
    }

    /**
     * Distribute the last complete day, week and month of every share that has not been distributed yet.
     * Each share is its own transaction: one that fails does not stop the others.
     *
     * @param  string|null  $limit  each share counts at most this much new Club Fund money (client 2026-12-07); the rest
     *                             stays in the Club Fund for the next run. Null = everything.
     *
     * @return array{paid: string, done: list<string>, skipped: list<string>, failed: list<string>}
     */
    public function distributeDue(?string $limit = null): array
    {
        $result = ['paid' => '0.00', 'done' => [], 'skipped' => [], 'failed' => []];

        foreach ($this->shares() as $share) {
            try {
                $run = $share['service']->distribute(null, false, $limit);
                $result['paid'] = bcadd($result['paid'], $run->paid_total, 2);
                $result['done'][] = $share['name'];
            } catch (DomainException) {
                $result['skipped'][] = $share['name'];   // already done, or switched off
            } catch (Throwable) {
                $result['failed'][] = $share['name'];    // already reported; the reason is in the list of its runs
            }
        }

        return $result;
    }

    /**
     * What one member has received from the Club Fund.
     *
     * @return array{total: string, rows: list<array{name: string, received: string, cap: string, when: string, route: string}>}
     */
    public function memberIncome(User $member): array
    {
        $referral = $this->referral->memberOverview($member);
        $rows = [
            [__('Value Back Bonus'), $this->valueBack->memberOverview($member), __('Every night'), 'value-back.index'],
            [__('Direct Referral Incentive'), ['received' => $referral['earned'], 'cap' => $referral['cap']], __('Every night'), 'referral-incentive.index'],
            [__('Royalty'), $this->royalty->memberOverview($member), __('Every week'), 'royalty.index'],
            [__('Salary'), $this->salary->memberOverview($member), __('Every month'), 'salary.index'],
        ];

        return [
            'total' => array_reduce($rows, fn (string $sum, array $row) => bcadd($sum, $row[1]['received'], 2), '0.00'),
            'rows' => array_map(fn (array $row) => ['name' => $row[0], 'received' => $row[1]['received'], 'cap' => (string) $row[1]['cap'], 'when' => $row[2], 'route' => $row[3]], $rows),
        ];
    }
}
