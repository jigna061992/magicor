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
use App\Services\Wallet\DemoWalletService;
use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Global Magic Tables. SIMULATION ONLY.
 *
 * Confirmed: Circle N's first position starts the owner's Magic Table N (Flow p.3). Seat 1 → Club Fund, seat 2 →
 * Activation Fund, seat 3 → the owner's income, then the table closes (Flow p.3, Poster p.25).
 *
 * Who sits where (client 2026-12-08): members pay only for circles, never for a Magic Table. Each time position 1 of a
 * circle opens a table, that circle amount takes the next seat of the OLDEST open table of the level, and the member
 * who filled the position is recorded on the seat. So a table gets its three seats before the next one gets any.
 */
class MagicTableService
{
    public function __construct(
        private readonly CircleDistributionService $distribution,
        private readonly CircleHistoryService $history,
        private readonly DemoWalletService $wallets,
    ) {
    }

    /**
     * Called when position 1 of a member's first board in a circle is filled: the member's own table opens.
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
            $own = MagicTable::create([
                'user_id' => $board->user_id,
                'circle_id' => $circle->id,
                'circle_position_id' => $trigger->id,
                'status' => MembershipStatus::Active,
                'opened_at' => now(),
            ]);
            $this->history->recordCircleEvent($board, $trigger, CircleEventType::MagicTableTriggered, "Magic Table {$circle->level} opened", $circle->amount);

            if ($member = $trigger->filledBy) {
                $this->seatOnOldest($circle, $member, $board);
            } else {
                // A position filled without a member (simulation helper only): the amount waits
                $this->distribution->holdTableOpening($board, $trigger);
            }

            return $own;
        });
    }

    /**
     * One-time correction (client 2026-12-07): seats the Root took before the rule are given back. On each such table the
     * members after the Root move up one position and the next member in activation order takes the last one. Where the
     * seat amounts went (position 1 Club Fund, 2 Activation Fund, 3 the owner) does not change, so those entries stay.
     * Every member whose seat changed gets the payment back (MagicTableRefund, not income) and the new member of the
     * seat pays it from the own wallet. Ledger entries are only added, never changed. Running it again does nothing.
     *
     * @return list<string> what was corrected
     */
    public function removeRootSeats(): array
    {
        return DB::transaction(function () {
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->first();   // same queue as joins
            $done = [];

            $rootSeats = MagicTablePosition::whereHas('filledBy', fn ($q) => $q->where('role', \App\Enums\UserRole::Root->value))
                ->with('magicTable')->orderBy('id')->get();

            foreach ($rootSeats as $rootSeat) {
                $table = $rootSeat->magicTable->load(['circle', 'user', 'positions.filledBy']);
                $circle = $table->circle;
                $rows = $table->positions->sortBy('position_no')->values();
                $members = $rows->pluck('filledBy')->reject(fn (User $user) => $user->isRoot())->values();
                $next = $this->nextMember($circle, $table->user_id);

                if ($next === null) {
                    throw new \DomainException("Magic Table {$circle->level} of {$table->user->name}: no member can take the free seat yet.");
                }
                $members->push($next);

                // Seats whose member changes. All payments are given back first, so a member who only moves up pays
                // again with the own refund and no demo credits are needed for them.
                $changes = $rows->map(fn (MagicTablePosition $seat, int $i) => [$seat, $seat->filledBy, $members[$i]])->reject(fn (array $c) => $c[1]->is($c[2]))->values();

                foreach ($changes as [$seat, $old]) {
                    $this->wallets->transfer("table-refund:{$seat->id}:{$old->id}", $this->wallets->system(DemoAccountType::MagicTable), $this->wallets->wallet($old),
                        LedgerCategory::MagicTableRefund, $circle->amount, null, null, $old,
                        "Magic Table {$circle->level} of {$table->user->name}: seat {$seat->position_no} given back (the Root takes no seat; client 2026-12-07)", null, $seat);
                }

                foreach ($changes as [$seat, $old, $new]) {
                    $wallet = $this->wallets->wallet($new);
                    $missing = round((float) $circle->amount - $this->wallets->balance($wallet), 2);
                    if ($missing > 0) {
                        $this->wallets->giveCredits("credit:table-fix:{$seat->id}:{$new->id}", $new, $missing, "Demo credits for the Magic Table {$circle->level} seat");
                    }
                    $board = $new->circleMemberships()->where('circle_id', $circle->id)->orderBy('id')->firstOrFail();
                    $this->wallets->transfer("table-entry:{$seat->id}:{$new->id}", $wallet, $this->wallets->system(DemoAccountType::MagicTable), LedgerCategory::MagicTable,
                        $circle->amount, $board, null, $new, "Magic Table {$circle->level}: seat {$seat->position_no} on the table of {$table->user->name}, paid from the demo wallet (seat correction)", null, $seat);

                    $seat->update(['filled_by_user_id' => $new->id, 'filled_at' => now()]);
                    $done[] = "Table {$circle->level} of {$table->user->name}, position {$seat->position_no}: {$old->name} → {$new->name}";
                }

                $this->history->recordCircleEvent($table->trigger->membership, null, CircleEventType::MagicTableFilled,
                    "Magic Table {$circle->level}: seats corrected, the Root takes no seat. Now: ".$members->pluck('name')->join(', '), $circle->amount);
            }

            return $done;
        });
    }

    /**
     * Active, activated members who reached this circle and have no seat at this level yet, in activation order.
     * The Root (the system's first member) never sits on a table; its own tables are filled by the others (client 2026-12-07).
     */
    private function nextMember(Circle $circle, int $owner): ?User
    {
        return User::query()->listed()->where('is_active', true)->whereNotNull('join_sequence')
            ->where('role', '!=', \App\Enums\UserRole::Root->value)
            ->whereKeyNot($owner)
            ->whereHas('circleMemberships', fn ($q) => $q->where('circle_id', $circle->id))
            ->whereNotIn('id', MagicTablePosition::query()->whereHas('magicTable', fn ($t) => $t->where('circle_id', $circle->id))->select('filled_by_user_id'))
            ->orderBy('join_sequence')->first();
    }

    /** The opening amount fills the next seat of the oldest open table. No wallet is debited. */
    private function seatOnOldest(Circle $circle, User $member, CircleMembership $from): void
    {
        $table = MagicTable::where('circle_id', $circle->id)->where('status', MembershipStatus::Active->value)->orderBy('id')->firstOrFail();
        $seat = $table->positions()->create([
            'position_no' => $table->positions()->count() + 1,
            'filled_by_user_id' => $member->id,
            'filled_at' => now(),
        ]);
        $this->distribution->distributeTableSeat($table, $seat, $from);

        $ownerBoard = $table->trigger->membership;
        $this->history->recordCircleEvent($ownerBoard, null, CircleEventType::MagicTableFilled,
            "Magic Table {$circle->level} · Position {$seat->position_no} filled by {$member->name}", $circle->amount);

        if ($seat->position_no === MagicTable::POSITIONS) {
            $table->update(['status' => MembershipStatus::Completed, 'completed_at' => now()]);
            $this->history->recordCircleEvent($ownerBoard, null, CircleEventType::MagicTableCompleted, "Magic Table {$circle->level} completed");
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
     * Who sat on the member's own tables, newest first, with where each seat amount went (client 2026-12-07):
     * seat 1 Club Fund, seat 2 Activation Fund, seat 3 the member's income.
     *
     * @param  array{level?: ?int}  $filters
     */
    public function activityFor(User $owner, array $filters = []): LengthAwarePaginator
    {
        return MagicTablePosition::query()
            ->whereHas('magicTable', fn ($t) => $t->where('user_id', $owner->id)
                ->when($filters['level'] ?? null, fn ($q, $level) => $q->whereHas('circle', fn ($c) => $c->where('level', $level))))
            ->with(['magicTable.circle', 'filledBy:id,name,username',
                'ledgerEntries' => fn ($q) => $q->whereIn('category', [LedgerCategory::ClubFund, LedgerCategory::ActivationFund, LedgerCategory::MagicTableIncome])])
            ->orderByDesc('filled_at')->orderByDesc('id')->paginate(20)->withQueryString();
    }

    /**
     * Seats the member took on other members' tables, newest first: what the member paid from the own wallet.
     */
    public function seatsTakenBy(User $member, int $limit = 15): Collection
    {
        return MagicTablePosition::where('filled_by_user_id', $member->id)
            ->with(['magicTable.circle', 'magicTable.user:id,name,username'])
            ->orderByDesc('filled_at')->orderByDesc('id')->limit($limit)->get();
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