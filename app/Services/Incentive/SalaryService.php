<?php

namespace App\Services\Incentive;

use App\Enums\LedgerCategory;
use App\Models\DemoAccount;
use App\Models\SalaryPayout;
use App\Models\SalaryQualification;
use App\Models\SalaryRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * 20% of the Club Fund, shared every month. DEMO CREDITS ONLY, not guaranteed.
 * Client's "MAGICOR WORLD – Salary" poster (2026-12-06, decision E11), config magicor.salary:
 *  - Diamond Rank, 10%, up to 10,000: 25 active direct referrals, 10 of whom are Super Star (15 active directs each).
 *  - Crown Rank, 10%, up to 25,000: Diamond first, then 10 active direct referrals who reached Diamond themselves.
 *
 * Taken over from the Direct Referral Incentive, see PBR-16: a rank once reached is kept, only new money is shared, and
 * what a rank cannot pay goes to its own next pool. A month is a calendar month in India.
 */
class SalaryService extends GoalDistribution
{
    use CountsActiveDirects;

    protected const NAME = 'Salary';

    protected const PERIOD = 'month';

    protected const RELATION = 'salaryPayouts';

    protected const NUMBER = 'salary_no';

    protected function runs(): Builder
    {
        return SalaryRun::query();
    }

    protected function payouts(): Builder
    {
        return SalaryPayout::query();
    }

    protected function category(): LedgerCategory
    {
        return LedgerCategory::Salary;
    }

    public function goals(): array
    {
        return config('magicor.salary');
    }

    protected function reached(int $no, array $goal, ?Carbon $end = null): Builder
    {
        return SalaryQualification::where('salary_no', $no)->when($end, fn (Builder $q) => $q->where('qualified_at', '<', $end));
    }

    protected function periodEnd(Carbon $day): Carbon
    {
        return $day->endOfMonth();
    }

    /** The last day of the last month that is over. */
    public function defaultDate(): string
    {
        return now(config('magicor.incentive_timezone'))->startOfMonth()->subDay()->toDateString();
    }

    protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array
    {
        $this->recordQualifications($end);

        return parent::pay($run, $last, $fund, $inflow, $end);
    }

    /**
     * Write down who has newly reached a salary. Called by every run, and before a member is deactivated: that is the only
     * moment the numbers of the sponsor and of the sponsor's sponsor can fall.
     *
     * @param  list<int>|null  $only  look only at these members
     */
    public function recordQualifications(?Carbon $before = null, ?array $only = null): void
    {
        $counts = $this->activeDirectCounts($before);

        // In goal order: a Diamond written here can already count for a Crown below
        foreach ($this->goals() as $no => $goal) {
            if (isset($goal['requires'])) {
                $this->recordHigherRank($no, $goal, $before, $only);

                continue;
            }

            $candidates = array_keys(array_filter($counts, fn (int $count) => $count >= $goal['directs']));
            $candidates = array_diff($only === null ? $candidates : array_intersect($candidates, $only), SalaryQualification::where('salary_no', $no)->pluck('user_id')->all());
            $strong = array_flip(array_keys(array_filter($counts, fn (int $count) => $count >= $goal['leg_directs'])));

            foreach ($candidates as $memberId) {
                $directs = $this->activeDirects($before)->where('sponsor_id', $memberId)->orderBy('activated_at')->get(['id', 'activated_at']);
                $legs = $directs->filter(fn (User $direct) => isset($strong[$direct->id]));

                if ($legs->count() < $goal['legs']) {
                    continue;
                }

                // Reached when the last needed direct, and the last needed strong direct, were complete.
                $legDates = $legs->map(fn (User $leg) => max($leg->activated_at, $this->activeDirects($before)->where('sponsor_id', $leg->id)
                    ->orderBy('activated_at')->skip($goal['leg_directs'] - 1)->first()->activated_at))->sort()->values();

                SalaryQualification::create([
                    'user_id' => $memberId,
                    'salary_no' => $no,
                    'qualified_at' => max($directs[$goal['directs'] - 1]->activated_at, $legDates[$goal['legs'] - 1]),
                ]);
            }
        }
    }

    /**
     * Crown: the member holds the required rank, and enough active directs hold the leg rank (a rank once reached is kept,
     * so a Diamond leg stays a Diamond leg; the leg must still be active).
     */
    private function recordHigherRank(int $no, array $goal, ?Carbon $before, ?array $only): void
    {
        $ranks = fn (int $rank) => SalaryQualification::where('salary_no', $rank)
            ->when($before, fn (Builder $q) => $q->where('qualified_at', '<', $before))->get(['user_id', 'qualified_at'])->pluck('qualified_at', 'user_id');
        $own = $ranks($goal['requires']);
        $legRank = $ranks($goal['leg_salary']);
        $done = SalaryQualification::where('salary_no', $no)->pluck('user_id')->all();

        foreach ($own as $memberId => $ownAt) {
            if (in_array($memberId, $done, true) || ($only !== null && ! in_array($memberId, $only, true))) {
                continue;
            }

            $legs = $this->activeDirects($before)->where('sponsor_id', $memberId)->whereIn('id', $legRank->keys())->get(['id', 'activated_at']);

            if ($legs->count() < $goal['legs']) {
                continue;
            }

            // Reached when the member was Diamond and the last needed direct was Diamond too.
            $legDates = $legs->map(fn (User $leg) => max($leg->activated_at, $legRank[$leg->id]))->sort()->values();

            SalaryQualification::create(['user_id' => $memberId, 'salary_no' => $no, 'qualified_at' => max($ownAt, $legDates[$goal['legs'] - 1])]);
        }
    }
    /**
     * @return array{directs: int, received: string, cap: int, goals: array<int, array<string, mixed>>}
     */
    public function memberOverview(User $member): array
    {
        $directs = $this->activeDirects()->where('sponsor_id', $member->id)->pluck('id')->all();
        $counts = $this->activeDirects()->whereIn('sponsor_id', $directs)->toBase()
            ->selectRaw('sponsor_id, COUNT(*) as total')->groupBy('sponsor_id')->pluck('total', 'sponsor_id');
        $kept = SalaryQualification::where('user_id', $member->id)->pluck('salary_no')->all();
        $goals = [];

        foreach ($this->goals() as $no => $goal) {
            if (isset($goal['requires'])) {
                $has = in_array($goal['requires'], $kept, true) ? 1 : 0;
                $strong = SalaryQualification::where('salary_no', $goal['leg_salary'])->whereIn('user_id', $directs)->count();
                $rows = [
                    [__(':rank Rank reached', ['rank' => $this->goals()[$goal['requires']]['name'] ?? $goal['requires']]), $has, 1],
                    [__('Direct team members who reached :rank', ['rank' => $this->goals()[$goal['leg_salary']]['name'] ?? $goal['leg_salary']]), $strong, $goal['legs']],
                ];
                $met = $has === 1 && $strong >= $goal['legs'];
            } else {
                $strong = $counts->filter(fn ($total) => $total >= $goal['leg_directs'])->count();
                $rows = [
                    [__('Your active directs'), count($directs), $goal['directs']],
                    [__('Super Star directs (:n active directs each)', ['n' => $goal['leg_directs']]), $strong, $goal['legs']],
                ];
                $met = count($directs) >= $goal['directs'] && $strong >= $goal['legs'];
            }

            $reached = in_array($no, $kept, true) || $met;
            $goals[$no] = $this->goalState($member, $no, $goal, $reached) + ['strong' => $strong, 'rows' => $rows, 'label' => $this->goalLabel($no)];
        }

        return ['directs' => count($directs), 'goals' => $goals] + $this->sums($goals);
    }
}
