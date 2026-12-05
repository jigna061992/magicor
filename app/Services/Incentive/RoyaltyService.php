<?php

namespace App\Services\Incentive;

use App\Enums\LedgerCategory;
use App\Models\CircleMembership;
use App\Models\RoyaltyPayout;
use App\Models\RoyaltyRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * 20% of the Club Fund, shared every week: 10% among the members who have entered Circle 5 and 10% among those who have
 * entered Circle 10 (Poster p.30). DEMO CREDITS ONLY.
 *
 * Client decisions:
 *  - Entering the circle is enough; its positions may still be empty (2026-12-04, answer "1 a" after a check of the poster).
 *  - A week is Monday to Sunday in India; it is shared in the night to Monday (2026-12-04, answer "2 a").
 *  - As for the Direct Referral Incentive: only new money, and what a royalty cannot pay goes to its own next pool.
 *    A started circle never disappears, so a goal once reached is kept. The figures are in config magicor.royalty.
 */
class RoyaltyService extends GoalDistribution
{
    protected const NAME = 'Royalty';

    protected const PERIOD = 'week';

    protected const RELATION = 'royaltyPayouts';

    protected const NUMBER = 'royalty_no';

    protected function runs(): Builder
    {
        return RoyaltyRun::query();
    }

    protected function payouts(): Builder
    {
        return RoyaltyPayout::query();
    }

    protected function category(): LedgerCategory
    {
        return LedgerCategory::Royalty;
    }

    public function goals(): array
    {
        return config('magicor.royalty');
    }

    protected function reached(int $no, array $goal, ?Carbon $end = null): Builder
    {
        // The first board starts when the member enters; recycles come later.
        return CircleMembership::where('recycle_no', 0)->whereHas('circle', fn ($q) => $q->where('level', $goal['circle']))
            ->when($end, fn (Builder $q) => $q->where('started_at', '<', $end));
    }

    /** Sunday. */
    protected function periodEnd(Carbon $day): Carbon
    {
        return $day->endOfWeek(Carbon::SUNDAY);
    }

    /** The last Sunday that is over. */
    public function defaultDate(): string
    {
        return now(config('magicor.incentive_timezone'))->startOfWeek(Carbon::MONDAY)->subDay()->toDateString();
    }

    /**
     * @return array{circle: int, received: string, cap: int, goals: array<int, array<string, mixed>>}
     */
    public function memberOverview(User $member): array
    {
        $entered = CircleMembership::where('user_id', $member->id)->where('recycle_no', 0)->with('circle')->get()->pluck('circle.level')->all();
        $highest = $entered ? max($entered) : 0;
        $goals = [];

        foreach ($this->goals() as $no => $goal) {
            $reached = in_array($goal['circle'], $entered, true);
            $goals[$no] = $this->goalState($member, $no, $goal, $reached) + [
                'amount' => config('magicor.circle_amounts')[$goal['circle'] - 1],
                'progress' => $reached ? 100 : min(99, intdiv($highest * 100, $goal['circle'])),
            ];
        }

        return ['circle' => $highest, 'goals' => $goals] + $this->sums($goals);
    }
}
