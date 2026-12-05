<?php

namespace App\Services\Circle;

use App\Enums\MembershipStatus;
use App\Enums\PositionStatus;
use App\Models\Circle;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use App\Services\Wallet\CompanyAccountService;
use Illuminate\Support\Collection;

/**
 * Read-only data for the circle pages (shared by the admin and user views).
 */
class CircleOverviewService
{
    public function __construct(private readonly CompanyAccountService $company)
    {
    }

    /**
     * One entry per circle (1–15) with the member's current board.
     *
     * @return Collection<int, array{circle: Circle, current: ?CircleMembership, boards: int, status: string}>
     */
    public function forUser(User $user): Collection
    {
        $memberships = $user->circleMemberships()
            ->with(['positions.filledBy:id,name'])
            ->orderBy('recycle_no')
            ->get()
            ->groupBy('circle_id');

        return Circle::orderBy('level')->get()->map(function (Circle $circle) use ($memberships) {
            $boards = $memberships->get($circle->id, collect());
            /** @var CircleMembership|null $current */
            $current = $boards->last();

            return [
                'circle' => $circle,
                'current' => $current,
                'boards' => $boards->count(),
                'status' => $this->statusOf($current),
            ];
        });
    }

    /**
     * Headline numbers for the top of the circle page.
     *
     * @return array{highest: int, recycle: ?int, boards: int, filled: int}
     */
    public function summary(Collection $overview): array
    {
        $started = $overview->whereNotNull('current');

        return [
            'highest' => (int) $started->max(fn (array $item) => $item['circle']->level),
            'recycle' => ($overview->first()['current'] ?? null)?->recycle_no,
            'boards' => $started->sum('boards'),
            'filled' => $started->sum(fn (array $item) => $item['current']->positions->whereNotNull('filled_at')->count()),
        ];
    }

    /**
     * @return Collection<int, CircleEvent>
     */
    public function recentEvents(User $user, int $limit = 15): Collection
    {
        return $user->circleEvents()->latest('id')->limit($limit)->get();
    }

    /**
     * @return array{members: int, boards: int, filled: int, pending: int, platform: float}
     */
    public function totals(): array
    {
        return [
            'members' => CircleMembership::distinct('user_id')->count('user_id'),
            'boards' => CircleMembership::count(),
            'filled' => CirclePosition::where('status', PositionStatus::Filled->value)->count(),
            'pending' => CirclePosition::where('status', PositionStatus::RulePending->value)->count(),
            // Amounts with no sponsor at that level go to the Company Account (client 2026-12-01). SIMULATION ONLY.
            'platform' => $this->company->balance(),
        ];
    }

    /**
     * not_started | active | rule_pending | completed
     */
    private function statusOf(?CircleMembership $current): string
    {
        if (! $current) {
            return 'not_started';
        }

        if ($current->hasPendingRules()) {
            return 'rule_pending';
        }

        return $current->status === MembershipStatus::Active ? 'active' : 'completed';
    }
}
