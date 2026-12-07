<?php

namespace App\Services\Incentive;

use App\Enums\ActivationStatus;
use App\Enums\LedgerCategory;
use App\Enums\UserRole;
use App\Models\DemoAccount;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What Royalty and Salary have in common: a period longer than a day, and numbered goals with a pool of their own.
 * Everyone who reached a goal gets an equal share of its pool, up to its maximum for life. What a goal cannot pay goes
 * to the same goal's next pool. DEMO CREDITS ONLY.
 */
abstract class GoalDistribution extends ClubFundDistribution
{
    /** "Royalty" or "Salary", and "week" or "month". */
    protected const NAME = '';

    protected const PERIOD = '';

    /** The payouts of a User, and the payout column with the number of the goal. */
    protected const RELATION = '';

    protected const NUMBER = '';

    abstract protected function category(): LedgerCategory;

    abstract protected function payouts(): Builder;

    /**
     * @return array<int, array{percent: int, cap: int}> number => goal, with what is needed to reach it
     */
    abstract public function goals(): array;

    /** Rows with the `user_id` of everyone who has reached the goal (before $end). */
    abstract protected function reached(int $no, array $goal, ?Carbon $end = null): Builder;

    /** The last day of the period that contains this day. */
    abstract protected function periodEnd(Carbon $day): Carbon;

    /**
     * @param  string|null  $date  any day of the period, Y-m-d; null = the last complete period
     */
    public function distribute(?string $date = null, bool $force = false, ?string $limit = null): Model
    {
        $last = $date === null ? $this->defaultDate() : $this->periodEnd(Carbon::createFromFormat('!Y-m-d', $date))->toDateString();

        if ($last > $this->defaultDate()) {
            throw new DomainException(__('This :period is not over yet.', ['period' => static::PERIOD]));
        }

        return parent::distribute($last, $force, $limit);
    }

    protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array
    {
        $goals = $this->goals();
        $achievers = [];

        // Who takes part is read for all goals before anything is paid.
        foreach ($goals as $no => $goal) {
            $achievers[$no] = $this->achievers($no, $goal, $end);
        }

        $figures = [];
        $pools = $payments = '0.00';

        foreach ($goals as $no => $goal) {
            $carried = $last?->unpaid($no) ?? '0.00';
            $pool = bcadd($this->percentOf($inflow, (string) $goal['percent']), $carried, 2);
            $paid = $this->payGoal($run, $fund, $no, $pool, $achievers[$no], $this->money((string) $goal['cap']));

            $figures += ["carried{$no}" => $carried, "pool{$no}" => $pool, "eligible{$no}" => $achievers[$no]->count(), "paid{$no}" => $paid];
            $pools = bcadd($pools, $pool, 2);
            $payments = bcadd($payments, $paid, 2);
        }

        return $figures + ['distributable_amount' => $pools, 'paid_total' => $payments, 'unpaid_total' => bcsub($pools, $payments, 2)];
    }

    /**
     * @param  Collection<int, User>  $achievers
     * @return string amount paid
     */
    private function payGoal(Model $run, DemoAccount $fund, int $no, string $pool, Collection $achievers, string $cap): string
    {
        $share = $achievers->isEmpty() ? '0.00' : bcdiv($pool, (string) $achievers->count(), 2);
        $total = '0.00';

        if (bccomp($share, '0', 2) <= 0) {
            return $total;
        }

        foreach ($achievers as $member) {
            $room = bcsub($cap, $this->money($member->already_received ?? '0'), 2);
            $paid = bccomp($share, $room, 2) > 0 ? $room : $share;

            $entry = $this->wallets->transfer($this->category()->value.":{$run->run_date}:{$no}:{$member->id}", $fund, $this->wallets->wallet($member),
                $this->category(), $paid, null, null, $member, $this->goalLabel($no)." (".static::PERIOD." to {$run->run_date})");

            $this->payouts()->create([
                'run_id' => $run->id,
                'user_id' => $member->id,
                'ledger_entry_id' => $entry->id,
                static::NUMBER => $no,
                'share_amount' => $share,
                'paid_amount' => $paid,
                'cap_remaining_after' => bcsub($room, $paid, 2),
            ]);
            $total = bcadd($total, $paid, 2);
        }

        return $total;
    }

    /**
     * Active members who reached the goal before the period ended and have not received its maximum.
     *
     * @return Collection<int, User>
     */
    private function achievers(int $no, array $goal, Carbon $end): Collection
    {
        return User::query()->listed()->whereIn('role', UserRole::sponsorValues())
            ->where('is_active', true)->where('activation_status', ActivationStatus::Active)
            ->whereIn('id', $this->reached($no, $goal, $end)->select('user_id'))
            ->withSum([static::RELATION.' as already_received' => fn ($q) => $q->where(static::NUMBER, $no)], 'paid_amount')
            ->orderBy('id')->get()
            ->filter(fn (User $member) => bccomp($this->money($member->already_received ?? '0'), (string) $goal['cap'], 2) < 0)->values();
    }

    // ---- Screens

    /** "Salary - Diamond Rank" when the goal has a name, else "Royalty 1". */
    public function goalLabel(int $no): string
    {
        $name = $this->goals()[$no]['name'] ?? null;

        return $name ? static::NAME." - {$name} Rank" : static::NAME." {$no}";
    }

    /** The state of one goal for one member. */
    protected function goalState(User $member, int $no, array $goal, bool $reached): array
    {
        $received = $this->money($member->{static::RELATION}()->where(static::NUMBER, $no)->sum('paid_amount'));

        return $goal + [
            'received' => $received,
            'status' => match (true) {
                ! $reached => 'locked',
                bccomp($received, (string) $goal['cap'], 2) >= 0 => 'cap_reached',
                default => 'qualified',
            },
        ];
    }

    /**
     * @param  array<int, array{received: string, cap: int}>  $goals
     * @return array{received: string, cap: int}
     */
    protected function sums(array $goals): array
    {
        return [
            'received' => array_reduce($goals, fn (string $sum, array $goal) => bcadd($sum, $goal['received'], 2), '0.00'),
            'cap' => array_sum(array_column($goals, 'cap')),
        ];
    }

    public function memberPayouts(User $member): LengthAwarePaginator
    {
        return $member->{static::RELATION}()->with('run')->latest('id')->paginate(self::PER_PAGE);
    }

    public function runList(): LengthAwarePaginator
    {
        return $this->runs()->orderByDesc('run_date')->paginate(self::PER_PAGE);
    }

    public function findRun(int $id): Model
    {
        return $this->runs()->findOrFail($id);
    }

    public function runPayouts(Model $run, ?string $search): LengthAwarePaginator
    {
        return $run->payouts()->with('user:id,name')
            ->when($search, fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->search($term)))
            ->orderBy(static::NUMBER)->orderBy('user_id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Per goal: how many members have reached it, how many have the maximum, and what was paid.
     *
     * @return array<int, array{percent: int, cap: int, reached: int, capped: int, paid: string}>
     */
    public function totals(): array
    {
        $totals = [];

        foreach ($this->goals() as $no => $goal) {
            $payouts = fn () => $this->payouts()->where(static::NUMBER, $no);
            $totals[$no] = $goal + [
                'reached' => $this->reached($no, $goal)->distinct('user_id')->count('user_id'),
                'capped' => $payouts()->where('cap_remaining_after', '<=', 0)->distinct('user_id')->count('user_id'),
                'paid' => $this->money($payouts()->sum('paid_amount')),
            ];
        }

        return $totals;
    }
}
