<?php

namespace App\Services\Circle;

use App\Enums\CircleEventType;
use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PositionAction;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Recycle boards: recycle_no 0 is the first board, 1, 2, 3 … are its recycles.
 * What each recycle position does is decided only by CircleRecycleRuleService.
 */
class CircleRecycleService
{
    public function __construct(
        private readonly CircleBoardService $boards,
        private readonly CircleHistoryService $history,
        private readonly CircleRecycleRuleService $rules,
    ) {
    }

    public function startRecycle(CircleMembership $board, CirclePosition $position): CircleMembership
    {
        $next = $this->boards->initializeCircle($board->user, $board->circle, $this->rules->getNextRecycleNumber($board->recycle_no), MembershipSource::Recycle, $board);

        $this->history->recordCircleEvent($next, $position, CircleEventType::RecycleStarted,
            "Circle {$board->circle->level} · Recycle {$next->recycle_no} started");

        return $next;
    }

    public function completeRecycle(CircleMembership $board): void
    {
        $board->update(['status' => MembershipStatus::Completed, 'completed_at' => now()]);

        $this->history->recordCircleEvent($board, null, CircleEventType::BoardCompleted,
            "Circle {$board->circle->level} · {$board->boardLabel()} completed");
    }

    /**
     * Newest board of the member in this circle.
     */
    public function getCurrentRecycle(User $user, int $level): ?CircleMembership
    {
        return $this->getRecycleHistory($user, $level)->first();
    }

    /**
     * Every board of the member in this circle, newest first.
     *
     * @return Collection<int, CircleMembership>
     */
    public function getRecycleHistory(User $user, int $level): Collection
    {
        return $user->circleMemberships()
            ->whereHas('circle', fn ($q) => $q->where('level', $level))
            ->with(['circle', 'positions.filledBy:id,name,join_sequence', 'positions.ledgerEntries.toAccount.user:id,name'])
            ->orderByDesc('recycle_no')->get();
    }

    /**
     * Has position 3 opened (or is it due to open) the next recycle? Null when it has not been reached.
     */
    public function checkNextRecycle(CircleMembership $board): ?int
    {
        $opened = $board->positions()->where('action', PositionAction::NextRecycle->value)->whereNotNull('filled_at')->exists();

        return $opened ? $board->recycle_no + 1 : null;
    }
}
