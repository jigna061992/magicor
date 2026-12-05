<?php

namespace App\Services\Admin;

use App\Enums\CircleEventType;
use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Circle;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers behind the cards and charts of the admin dashboard. Reads only, real demo records. SIMULATION ONLY.
 */
class DashboardChartService
{
    private const TREND_DAYS = 14;

    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /**
     * Today's value of each card, what the last seven days added, and the value at the end of each of the last 14 days.
     *
     * @return array<string, array{value: float, week: float, trend: list<float>}>
     */
    public function cards(): array
    {
        $members = fn () => User::query()->listed()->role(UserRole::User);
        $income = fn () => DemoLedgerEntry::query()->whereIn('category', array_merge(...array_values($this->incomeCategories())));

        return [
            'users' => $this->card($members(), 'COUNT(*)'),
            'active' => $this->card($members()->where('is_active', true), 'COUNT(*)'),
            'joinings' => $this->card(DemoLedgerEntry::query()->where('category', LedgerCategory::JoinEntry), 'COUNT(*)'),
            'club_fund' => $this->accountCard(DemoAccountType::ClubFund),
            'company' => $this->accountCard(DemoAccountType::Company),
            'payout' => $this->card($income(), 'SUM(amount)'),
        ];
    }

    /**
     * Registered members at the end of each day.
     *
     * @return list<array{date: string, total: int, new: int}>
     */
    public function joiningGrowth(int $days): array
    {
        $query = User::query()->listed()->role(UserRole::User);
        $perDay = $this->perDay($query, 'COUNT(*)', $days);
        $totals = $this->runningTotals($query->count(), $perDay);

        return array_map(fn (string $date, float $total) => [
            'date' => $date, 'total' => (int) $total, 'new' => (int) $perDay[$date],
        ], array_keys($perDay), $totals);
    }

    /**
     * Demo income paid to members, by the six incomes of the report (§2).
     *
     * @return array{total: float, rows: list<array{name: string, amount: float, percent: float}>}
     */
    public function incomeDistribution(bool $thisMonth): array
    {
        $sums = DemoLedgerEntry::query()
            ->when($thisMonth, fn (Builder $q) => $q->where('created_at', '>=', now()->startOfMonth()))
            ->toBase()->groupBy('category')->selectRaw('category, SUM(amount) as total')->pluck('total', 'category');

        $rows = [];
        foreach ($this->incomeCategories() as $name => $categories) {
            $rows[] = ['name' => $name, 'amount' => (float) array_sum(array_map(fn (LedgerCategory $c) => $sums[$c->value] ?? 0, $categories))];
        }
        $total = array_sum(array_column($rows, 'amount'));

        return [
            'total' => $total,
            'rows' => array_map(fn (array $row) => $row + ['percent' => $total > 0 ? $row['amount'] / $total * 100 : 0.0], $rows),
        ];
    }

    /**
     * Boards started in the period, how many of them are complete, and how far the 15 circles are opened.
     *
     * @return array{started: int, completed: int, percent: int, recycles: int, upgrades: int, opened: int, next: ?Circle}
     */
    public function circleActivity(bool $thisMonth): array
    {
        $from = $thisMonth ? now()->startOfMonth() : null;
        $boards = CircleMembership::query()->when($from, fn (Builder $q) => $q->where('started_at', '>=', $from));
        $events = fn (CircleEventType $type) => CircleEvent::where('type', $type)->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from))->count();
        $started = (clone $boards)->count();
        $completed = (clone $boards)->where('status', MembershipStatus::Completed)->count();

        return [
            'started' => $started,
            'completed' => $completed,
            'percent' => $started ? (int) floor($completed / $started * 100) : 0,
            'recycles' => $events(CircleEventType::RecycleStarted),
            'upgrades' => $events(CircleEventType::AutoUpgrade),
            'opened' => Circle::has('memberships')->count(),
            'next' => Circle::doesntHave('memberships')->orderBy('level')->first(),
        ];
    }

    /**
     * @return array<string, list<LedgerCategory>>
     */
    private function incomeCategories(): array
    {
        return [
            __('Circle Income') => LedgerCategory::circleIncome(),
            __('Magic Table Income') => [LedgerCategory::MagicTableIncome],
            __('Value Back Bonus') => [LedgerCategory::ValueBackBonus],
            __('Referral Incentive') => [LedgerCategory::DirectReferralIncentive],
            __('Royalty') => [LedgerCategory::Royalty],
            __('Salary') => [LedgerCategory::Salary],
        ];
    }

    /**
     * @return array{value: float, week: float, trend: list<float>}
     */
    private function card(Builder $query, string $aggregate): array
    {
        $now = (float) (clone $query)->toBase()->selectRaw("{$aggregate} as total")->value('total');

        return $this->withTrend($now, $this->perDay($query, $aggregate, self::TREND_DAYS));
    }

    /**
     * @return array{value: float, week: float, trend: list<float>}
     */
    private function accountCard(DemoAccountType $type): array
    {
        $account = $this->wallets->system($type);
        $in = $this->perDay(DemoLedgerEntry::where('to_account_id', $account->id), 'SUM(amount)', self::TREND_DAYS);
        $out = $this->perDay(DemoLedgerEntry::where('from_account_id', $account->id), 'SUM(amount)', self::TREND_DAYS);

        return $this->withTrend($this->wallets->balance($account), array_combine(
            array_keys($in), array_map(fn (float $a, float $b) => $a - $b, array_values($in), array_values($out)),
        ));
    }

    /**
     * @param  array<string, float>  $perDay
     * @return array{value: float, week: float, trend: list<float>}
     */
    private function withTrend(float $now, array $perDay): array
    {
        return ['value' => $now, 'week' => round(array_sum(array_slice($perDay, -7)), 2), 'trend' => $this->runningTotals($now, $perDay)];
    }

    /**
     * One entry for every day up to today, also for days on which nothing happened.
     *
     * @return array<string, float>
     */
    private function perDay(Builder $query, string $aggregate, int $days): array
    {
        $start = today()->subDays($days - 1);
        $found = (clone $query)->where('created_at', '>=', $start)->toBase()
            ->groupByRaw('DATE(created_at)')->selectRaw("DATE(created_at) as day, {$aggregate} as total")->pluck('total', 'day');

        $perDay = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $perDay[$day] = (float) ($found[$day] ?? 0);
        }

        return $perDay;
    }

    /**
     * Works backwards from today's value.
     *
     * @param  array<string, float>  $perDay
     * @return list<float>
     */
    private function runningTotals(float $now, array $perDay): array
    {
        $total = $now - array_sum($perDay);

        return array_map(function (float $change) use (&$total) {
            return $total = round($total + $change, 2);
        }, array_values($perDay));
    }
}
