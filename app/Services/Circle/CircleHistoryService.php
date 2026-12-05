<?php

namespace App\Services\Circle;

use App\Enums\CircleEventType;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * The audit trail of every circle action. SIMULATION ONLY: amounts are demo records.
 */
class CircleHistoryService
{
    public const PER_PAGE = 20;

    public function recordCircleEvent(CircleMembership $board, ?CirclePosition $position, CircleEventType $type, string $description, mixed $amount = null, array $meta = []): CircleEvent
    {
        return CircleEvent::create([
            'user_id' => $board->user_id,
            'circle_membership_id' => $board->id,
            'circle_position_id' => $position?->id,
            'type' => $type,
            // Column is VARCHAR(255); MySQL strict mode rejects longer text, which would abort the whole step.
            'description' => Str::limit($description, CircleEvent::DESCRIPTION_MAX - 1, '…'),
            'amount' => $amount,
            'meta' => $meta ?: null,
        ]);
    }

    /**
     * One member's own history.
     */
    public function getUserCircleHistory(User $user, ?CircleEventType $type = null): LengthAwarePaginator
    {
        return $user->circleEvents()
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Everyone's history, for the admin.
     */
    public function getCircleActivityLog(?CircleEventType $type = null, ?string $search = null): LengthAwarePaginator
    {
        return CircleEvent::query()->with('user:id,name')
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->when($search, fn ($q) => $q->whereHas('user', fn ($u) => $u->search($search)))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();
    }
}
