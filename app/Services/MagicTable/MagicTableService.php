<?php

namespace App\Services\MagicTable;

use App\Enums\CircleEventType;
use App\Enums\MembershipStatus;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\MagicTable;
use App\Models\MagicTablePosition;
use App\Models\User;
use App\Services\Circle\CircleDistributionService;
use App\Services\Circle\CircleHistoryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Global Magic Tables. SIMULATION ONLY.
 *
 * Confirmed: Circle N's first position starts Magic Table N (Flow p.3). Tables are global and ignore the
 * sponsor. Seat 1 → Club Fund, seat 2 → Activation Fund, seat 3 → the owner's income, then the table closes
 * (Flow p.3, Poster p.25).
 *
 * Order (Brief §11 "global automatic placement sequence"): first come, first served. The ID that starts its
 * own table takes the next seat of the oldest open table of that level, then joins the end of the line.
 */
class MagicTableService
{
    public function __construct(
        private readonly CircleDistributionService $distribution,
        private readonly CircleHistoryService $history,
    ) {
    }

    /**
     * Called when position 1 of a member's first board in a circle is filled.
     */
    public function start(CircleMembership $board, CirclePosition $trigger): MagicTable
    {
        return DB::transaction(function () use ($board, $trigger) {
            // Joins already queue behind this row; it also protects any other caller.
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->first();

            if ($existing = MagicTable::where('circle_position_id', $trigger->id)->first()) {
                return $existing;
            }

            $circle = $board->circle;
            $oldest = MagicTable::where('circle_id', $circle->id)->where('status', MembershipStatus::Active->value)->orderBy('id')->first();

            $own = MagicTable::create([
                'user_id' => $board->user_id,
                'circle_id' => $circle->id,
                'circle_position_id' => $trigger->id,
                'status' => MembershipStatus::Active,
                'opened_at' => now(),
            ]);
            $this->history->recordCircleEvent($board, $trigger, CircleEventType::MagicTableTriggered, "Magic Table {$circle->level} opened", $circle->amount);

            $oldest
                ? $this->takeSeat($oldest, $board)
                : $this->distribution->holdFirstTableEntry($board, $trigger);

            return $own;
        });
    }

    private function takeSeat(MagicTable $table, CircleMembership $from): void
    {
        $seat = $table->positions()->create([
            'position_no' => $table->positions()->count() + 1,
            'filled_by_user_id' => $from->user_id,
            'filled_at' => now(),
        ]);
        $this->distribution->distributeTableSeat($table, $seat, $from);

        $ownerBoard = $table->trigger->membership;
        $this->history->recordCircleEvent($ownerBoard, null, CircleEventType::MagicTableFilled,
            "Magic Table {$table->circle->level} · Position {$seat->position_no} filled by {$from->user->name}", $table->circle->amount);

        if ($seat->position_no === MagicTable::POSITIONS) {
            $table->update(['status' => MembershipStatus::Completed, 'completed_at' => now()]);
            $this->history->recordCircleEvent($ownerBoard, null, CircleEventType::MagicTableCompleted, "Magic Table {$table->circle->level} completed");
        }
    }

    /**
     * All 15 levels with the member's own table, if started, and how many tables are before it in line.
     *
     * @return Collection<int, array{circle: Circle, table: ?MagicTable, ahead: int}>
     */
    public function forUser(User $user): Collection
    {
        $tables = MagicTable::where('user_id', $user->id)->with('positions.filledBy:id,name')->get()->keyBy('circle_id');

        return Circle::orderBy('level')->get()->map(function (Circle $circle) use ($tables) {
            $table = $tables->get($circle->id);

            return [
                'circle' => $circle,
                'table' => $table,
                'ahead' => $table?->isActive()
                    ? MagicTable::where('circle_id', $circle->id)->where('status', MembershipStatus::Active->value)->where('id', '<', $table->id)->count()
                    : 0,
            ];
        });
    }

    /**
     * The global line of one level, oldest first.
     */
    public function line(int $level): LengthAwarePaginator
    {
        return MagicTable::whereHas('circle', fn ($q) => $q->where('level', $level))
            ->with(['user:id,name,referral_code', 'circle', 'positions.filledBy:id,name'])
            ->orderBy('id')->paginate(20)->withQueryString();
    }

    /**
     * @return array{open: int, completed: int, seats: int}
     */
    public function totals(): array
    {
        return [
            'open' => MagicTable::where('status', MembershipStatus::Active->value)->count(),
            'completed' => MagicTable::where('status', MembershipStatus::Completed->value)->count(),
            'seats' => MagicTablePosition::count(),
        ];
    }
}
