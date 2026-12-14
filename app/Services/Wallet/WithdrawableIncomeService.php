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
 * Everything else can be withdrawn at any time.
 * Terms & Conditions 1 (client 2026-12-11): the FIRST withdrawal needs at least 1 eligible (activated, active) direct sponsor;
 * until then every income is on hold. SIMULATION ONLY.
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
        // First withdrawal: 1 direct. Every later withdrawal: 1 NEW direct since the previous one (client 2026-12-14).
        $blocked = $this->firstWithdrawalBlocked($member, $directs) || $this->newDirectBlocked($member);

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
            $needed = max($type === 'circle' ? $level : 0, $blocked ? 1 : 0);
            $eligible = ! $blocked && $directs >= ($type === 'circle' ? $level : 0);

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

    /** Terms & Conditions 1: no withdrawal yet and no eligible direct sponsor, so nothing can be withdrawn. */
    public function firstWithdrawalBlocked(User $member, ?int $directs = null): bool
    {
        return ($directs ?? $this->eligibility->directCount($member)) < 1
            && ! \App\Models\Withdrawal::where('user_id', $member->id)->where('status', 'completed')->exists();
    }

    /**
     * Client 2026-12-14: after a withdrawal the next one needs a NEW eligible direct, one that activated after the previous
     * withdrawal. Not for the first withdrawal (that is firstWithdrawalBlocked).
     */
    public function newDirectBlocked(User $member): bool
    {
        $last = \App\Models\Withdrawal::where('user_id', $member->id)->where('status', 'completed')->latest('id')->first();

        return $last !== null && $this->eligibility->directCountSince($member, $last->created_at) < 1;
    }

    public const NO_INCOME = 'No income yet';

    public const ON_HOLD = 'On hold';

    public const WITHDRAWABLE = 'Withdrawable';

    public const WITHDRAWN = 'Withdrawn';

    /**
     * The 15 circles for the Circle Eligibility page (client 2026-12-11): what each circle earned, what is on hold until the
     * member has N activated directs, what can be withdrawn now, and how a withdrawal divides (50% Club Fund, 50% the member's).
     * "club_so_far" = the Club Fund half of what was already withdrawn, plus Club Fund halves from before 2026-12-07.
     *
     * @return list<array{level: int, amount: float, entered: bool, directs: int, eligible: bool, status: string, earned: string, withdrawn: string, pending: string, withdrawable: string, club_on_withdrawal: string, yours_on_withdrawal: string, club_so_far: string}>
     */
    public function circles(User $member): array
    {
        $directs = $this->eligibility->directCount($member);
        $sources = collect($this->sources($member))->where('type', 'circle')->keyBy('level');
        $entered = \App\Models\CircleMembership::where('user_id', $member->id)->distinct()->pluck('circle_id')->flip();
        $before = DB::table('demo_ledger_entries as e')->join('circle_memberships as m', 'm.id', '=', 'e.circle_membership_id')
            ->where('m.user_id', $member->id)->where('e.category', Category::CircleClubShare->value)
            ->groupBy('e.circle_id')->selectRaw('e.circle_id, SUM(e.amount) as total')->pluck('total', 'circle_id');

        return \App\Models\Circle::orderBy('level')->get()->map(function (\App\Models\Circle $circle) use ($directs, $sources, $entered, $before) {
            $source = $sources->get($circle->level);
            $earned = $source['earned'] ?? '0.00';
            $withdrawn = $source['withdrawn'] ?? '0.00';
            $pending = $source['pending'] ?? '0.00';
            $eligible = $directs >= $circle->level;
            $club = bcsub($pending, bcdiv(bcmul($pending, '50', 4), '100', 2), 2);   // the odd cent goes to the Club Fund, as in WithdrawalService

            return [
                'level' => $circle->level,
                'amount' => (float) $circle->amount,
                'entered' => $entered->has($circle->id),
                'directs' => $directs,
                'eligible' => $eligible,
                'status' => match (true) {
                    bccomp($pending, '0', 2) > 0 => $eligible ? self::WITHDRAWABLE : self::ON_HOLD,
                    bccomp($earned, '0', 2) > 0 => self::WITHDRAWN,
                    default => self::NO_INCOME,
                },
                'earned' => $earned,
                'withdrawn' => $withdrawn,
                'pending' => $pending,
                'withdrawable' => $eligible ? $pending : '0.00',
                'club_on_withdrawal' => $club,
                'yours_on_withdrawal' => bcsub($pending, $club, 2),
                'club_so_far' => bcadd(bcsub($withdrawn, bcdiv(bcmul($withdrawn, '50', 4), '100', 2), 2), (string) ($before[$circle->id] ?? '0'), 2),
            ];
        })->all();
    }

    /**
     * @return array{pending: string, on_hold: string, withdrawable: string, directs: int, first_withdrawal_blocked: bool, new_direct_blocked: bool, sources: list<array<string, mixed>>}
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
            'first_withdrawal_blocked' => $this->firstWithdrawalBlocked($member),
            'new_direct_blocked' => $this->newDirectBlocked($member),
            'sources' => $sources,
        ];
    }
}
