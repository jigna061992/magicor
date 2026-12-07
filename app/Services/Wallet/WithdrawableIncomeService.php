<?php

namespace App\Services\Wallet;

use App\Enums\LedgerCategory as Category;
use App\Models\User;
use App\Services\Circle\CircleEligibilityService;
use Illuminate\Support\Facades\DB;

/**
 * Where a member's pending income comes from, and how much of it can be withdrawn now (client 2026-12-07).
 *
 * All income (circle, Magic Table, bonuses) waits in the Main Wallet. A source is one of:
 *   circle:N, table:N, direct_referral_incentive, value_back_bonus, royalty, salary.
 * Circle N income can be withdrawn only while the member has N activated direct referrals (checked at withdrawal time).
 * Everything else can be withdrawn at any time. SIMULATION ONLY.
 */
class WithdrawableIncomeService
{
    public function __construct(private readonly DemoWalletService $wallets, private readonly CircleEligibilityService $eligibility)
    {
    }

    /**
     * Sources in the order a withdrawal takes from them: circles by level, then Magic Tables by level, then bonuses.
     *
     * @return list<array{source: string, type: string, level: ?int, label: string, earned: string, withdrawn: string, pending: string, eligible: bool, directs_needed: int, withdrawable: string}>
     */
    public function sources(User $member): array
    {
        $wallet = $this->wallets->wallet($member);
        $directs = $this->eligibility->directCount($member);

        $earned = [];
        $rows = DB::table('demo_ledger_entries as e')->leftJoin('circles as c', 'c.id', '=', 'e.circle_id')
            ->where('e.to_account_id', $wallet->id)->whereIn('e.category', array_column(Category::walletIncome(), 'value'))
            ->groupBy('e.category', 'c.level')->selectRaw('e.category, c.level, SUM(e.amount) as total')->get();

        foreach ($rows as $row) {
            $key = match (true) {
                in_array($row->category, [Category::CircleIncome->value, Category::ReturnedAmount->value], true) => 'circle:'.(int) $row->level,
                $row->category === Category::MagicTableIncome->value => 'table:'.(int) $row->level,
                default => $row->category,
            };
            $earned[$key] = bcadd($earned[$key] ?? '0', (string) $row->total, 2);
        }

        // The four bonuses are always listed, also when nothing was earned yet, so the member sees every kind of income.
        foreach ([Category::DirectReferralIncentive, Category::ValueBackBonus, Category::Royalty, Category::Salary] as $bonus) {
            $earned[$bonus->value] ??= '0.00';
        }

        $withdrawn = DB::table('withdrawal_items as i')->join('withdrawals as w', 'w.id', '=', 'i.withdrawal_id')
            ->where('w.user_id', $member->id)->groupBy('i.source')->selectRaw('i.source, SUM(i.amount) as total')->pluck('total', 'source');

        $list = [];
        foreach ($earned as $source => $total) {
            [$type, $level] = str_contains($source, ':') ? [explode(':', $source)[0], (int) explode(':', $source)[1]] : ['bonus', null];
            $done = bcadd((string) ($withdrawn[$source] ?? '0'), '0', 2);
            $pending = bcsub($total, $done, 2);
            $needed = $type === 'circle' ? $level : 0;
            $eligible = $directs >= $needed;

            $list[] = [
                'source' => $source, 'type' => $type, 'level' => $level,
                'label' => match ($type) {
                    'circle' => __('Circle :n income', ['n' => $level]),
                    'table' => __('Magic Table :n income', ['n' => $level]),
                    default => Category::from($source)->label(),
                },
                'earned' => $total, 'withdrawn' => $done, 'pending' => bccomp($pending, '0', 2) > 0 ? $pending : '0.00',
                'eligible' => $eligible, 'directs_needed' => $needed,
                'withdrawable' => $eligible && bccomp($pending, '0', 2) > 0 ? $pending : '0.00',
            ];
        }

        $order = ['circle' => 0, 'table' => 1, 'bonus' => 2];
        usort($list, fn (array $a, array $b) => [$order[$a['type']], $a['level'] ?? 0, $a['source']] <=> [$order[$b['type']], $b['level'] ?? 0, $b['source']]);

        return $list;
    }

    /**
     * @return array{pending: string, on_hold: string, withdrawable: string, directs: int, sources: list<array<string, mixed>>}
     */
    public function summary(User $member): array
    {
        $sources = $this->sources($member);
        $sum = fn (string $key) => array_reduce($sources, fn (string $carry, array $s) => bcadd($carry, $s[$key], 2), '0.00');
        $pending = $sum('pending');
        $withdrawable = $sum('withdrawable');
        // What was spent from the wallet (an ID activation, a Magic Table seat) cannot be withdrawn as well.
        $balance = number_format(max(0, $this->wallets->balance($this->wallets->wallet($member))), 2, '.', '');

        return [
            'pending' => $pending,
            'on_hold' => bcsub($pending, $withdrawable, 2),
            'withdrawable' => bccomp($withdrawable, $balance, 2) > 0 ? $balance : $withdrawable,
            'directs' => $this->eligibility->directCount($member),
            'sources' => $sources,
        ];
    }
}
