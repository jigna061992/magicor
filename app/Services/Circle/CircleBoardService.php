<?php

namespace App\Services\Circle;

use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PositionStatus;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Boards and their three positions. Knows nothing about what a position pays or triggers.
 */
class CircleBoardService
{
    public function getCircleAmount(int $level): string
    {
        return Circle::where('level', $level)->firstOrFail()->amount;
    }

    /**
     * Open a board with its three empty positions.
     */
    public function initializeCircle(User $user, Circle $circle, int $recycleNo, MembershipSource $source, ?CircleMembership $parent = null): CircleMembership
    {
        $board = CircleMembership::create([
            'user_id' => $user->id,
            'circle_id' => $circle->id,
            'recycle_no' => $recycleNo,
            'status' => MembershipStatus::Active,
            'started_via' => $source,
            'parent_membership_id' => $parent?->id,
            'started_at' => now(),
        ]);

        $board->positions()->createMany(
            collect(range(1, Circle::POSITIONS))->map(fn (int $no) => ['position_no' => $no])->all()
        );

        return $board->setRelation('circle', $circle)->setRelation('user', $user);
    }

    /**
     * @return Collection<int, CirclePosition>
     */
    public function getCirclePositions(CircleMembership $board): Collection
    {
        return $board->positions()->with('filledBy:id,name')->get();
    }

    /**
     * Lowest empty position, or null when the board is full. Lock it when it is about to be filled.
     */
    public function getAvailablePosition(CircleMembership $board, bool $lock = false): ?CirclePosition
    {
        return $board->positions()->where('status', PositionStatus::Available->value)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();
    }

    public function checkCircleCompletion(CircleMembership $board): bool
    {
        return $this->getAvailablePosition($board) === null;
    }
}
