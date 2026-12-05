<?php

namespace App\Services\Circle;

use App\Enums\CircleEventType;
use App\Enums\MembershipSource;
use App\Enums\PositionAction;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;

/**
 * Automatic upgrades. A higher circle can never be bought: it starts only when
 * Recycle 1 positions 1 and 2 of the circle below are filled (Report §5).
 */
class CircleUpgradeService
{
    public function __construct(
        private readonly CircleBoardService $boards,
        private readonly CircleHistoryService $history,
    ) {
    }

    /**
     * Null after Circle 15: there is no Circle 16.
     */
    public function getNextCircleLevel(int $level): ?int
    {
        return $level < Circle::LAST_LEVEL ? $level + 1 : null;
    }

    /**
     * Has the member met the conditions to move from this circle to the next one?
     */
    public function checkUpgradeEligibility(User $user, int $level): bool
    {
        if ($this->getNextCircleLevel($level) === null) {
            return false;
        }

        return CirclePosition::whereNotNull('filled_at')
            ->whereIn('action', [PositionAction::HeldForUpgrade->value, PositionAction::StartNextCircle->value])
            ->whereHas('membership', fn ($q) => $q->where('user_id', $user->id)->where('recycle_no', 1)
                ->whereHas('circle', fn ($c) => $c->where('level', $level)))
            ->count() === 2;
    }

    /**
     * Open the next circle's first board. Returns null when there is none or it is already open.
     */
    public function initializeNextCircle(CircleMembership $board, CirclePosition $position): ?CircleMembership
    {
        $nextLevel = $this->getNextCircleLevel($board->circle->level);

        if ($nextLevel === null) {
            return null;
        }

        $nextCircle = Circle::where('level', $nextLevel)->firstOrFail();

        if (CircleMembership::where('user_id', $board->user_id)->where('circle_id', $nextCircle->id)->where('recycle_no', 0)->exists()) {
            return null;
        }

        $upgraded = $this->boards->initializeCircle($board->user, $nextCircle, 0, MembershipSource::AutoUpgrade, $board);

        $this->history->recordCircleEvent($upgraded, $position, CircleEventType::AutoUpgrade,
            "Automatic upgrade: Circle {$nextLevel} (".number_format((float) $nextCircle->amount).' USDT) started — simulation',
            $nextCircle->amount);

        return $upgraded;
    }
}
