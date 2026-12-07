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
 * Who sits where (client 2026-12-06): no sponsor or referral plays a part. The Root never takes a seat (client 2026-12-07). The oldest open table of a level is filled
 * first, by the members who reached that circle, in the order they ACTIVATED their ID. Each member sits once per level,
 * never on their own table. The seat amount is taken from the member's own demo wallet; when the wallet has less,
 * the missing demo credits are given first ("demo usdt ocha ade to vadhare lai ne").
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

            // Seats are now paid by the members who sit; what the opening amount pays for is not confirmed (PBR-15)
            $this->distribution->holdTableOpening($board, $trigger);
            $this->fillSeats($circle);

            return $own;
        });
    }

    /**
     * Fill the open tables of every level that has one. Called after every join, so new members get their seats.
     *
     * @return int seats filled
     */
    public function fillAll(): int
    {
        return DB::transaction(function () {
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->first();   // same queue as joins

            return Circle::whereHas('memberships')->orderBy('level')->get()->sum(fn (Circle $circle) => $this->fillSeats($circle));
        });
    }

    /**
     * Oldest open table first; for each seat the member who activated earliest and has no seat at this level yet.
     *
     * @return int seats filled
     */
    public function fillSeats(Circle $circle): int
    {
        $filled = 0;

        while (true) {
            $tables = MagicTable::where('circle_id', $circle->id)->where('status', MembershipStatus::Active->value)->orderBy('id')->get();
            $seated = false;

            foreach ($tables as $table) {
                if ($member = $this->nextMember($circle, $table->user_id)) {
                    $this->takeSeat($table, $member);
                    $filled++;
                    $seated = true;
                    break;
                }
            }

            if (! $seated) {
                return $filled;
            }
        }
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

    private function takeSeat(MagicTable $table, User $member): void
    {
        $circle = $table->circle;
        $amount = (string) $circle->amount;
        $board = $member->circleMemberships()->where('circle_id', $circle->id)->orderBy('id')->firstOrFail();
        $wallet = $this->wallets->wallet($member);
        $missing = round((float) $amount - $this->wallets->balance($wallet), 2);

        if ($missing > 0) {
            $this->wallets->giveCredits("credit:table:{$circle->level}:{$member->id}", $member, $missing, "Demo credits for the Magic Table {$circle->level} seat");
        }

        $seat = $table->positions()->create([
            'position_no' => $table->positions()->count() + 1,
            'filled_by_user_id' => $member->id,
            'filled_at' => now(),
        ]);
        $this->wallets->transfer("table-entry:{$seat->id}", $wallet, $this->wallets->system(DemoAccountType::MagicTable), LedgerCategory::MagicTable,
            $amount, $board, null, $member, "Magic Table {$circle->level}: seat {$seat->position_no} on the table of {$table->user->name}, paid from the demo wallet", null, $seat);
        $this->distribution->distributeTableSeat($table, $seat, $board);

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
