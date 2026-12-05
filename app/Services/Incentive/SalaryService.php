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
 * 20% of the Club Fund, shared every month (Poster p.33). DEMO CREDITS ONLY.
 *  - Salary 1, 10%: 15 active direct referrals, 5 of whom have 15 active direct referrals each.
 *  - Salary 2, 10%: 25 active direct referrals, 15 of whom have 15 active direct referrals each.
 *
 * Taken over from the Direct Referral Incentive, see PBR-16: a salary once reached is kept, only new money is shared, and
 * what a salary cannot pay goes to its own next pool. A month is a calendar month in India.
 * The poster's total of 10,750 does not fit its own parts; the maximum of each part is used (config magicor.salary).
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

        foreach ($this->goals() as $no => $goal) {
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
            $strong = $counts->filter(fn ($total) => $total >= $goal['leg_directs'])->count();
            $reached = in_array($no, $kept, true) || (count($directs) >= $goal['directs'] && $strong >= $goal['legs']);
            $goals[$no] = $this->goalState($member, $no, $goal, $reached) + ['strong' => $strong];
        }

        return ['directs' => count($directs), 'goals' => $goals] + $this->sums($goals);
    }
}
