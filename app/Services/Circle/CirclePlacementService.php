<?php

namespace App\Services\Circle;

use App\Enums\CircleEventType;
use App\Enums\MembershipStatus;
use App\Enums\PlacementSource;
use App\Enums\PlacementStatus;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePlacementEvent;
use App\Models\CirclePosition;
use App\Models\User;
use App\Models\WaitingPlacement;
use App\Services\Referral\SponsorResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Automatic placement of IDs into other members' boards. SIMULATION ONLY.
 *
 * Confirmed rules used here:
 *  - A new member's ID takes the first empty position of the direct sponsor's current board (Brief §1A, Flow p.1).
 *  - After every board (position 3) the ID goes to the direct sponsor's board (Flow p.1, client answer Q7).
 *  - Recycle position 2 "Sponsor N" puts the ID in Sponsor N's board (Report §5, client answers Q2, Q3).
 *  - Recycle position 2 "Downline N" puts the ID in the board of the member N places down
 *    the first line under the member: first member, the first one under them, … (client's picture 2026-12-02).
 *  - A new circle puts the ID in the direct sponsor's board of that circle (client's logic brief §4).
 *  - Downline N has not joined yet → the ID waits and is placed later, oldest first (client 2026-12-02).
 *  - Sponsor N or Downline N is not active → the next active one further along the same line (client answer "a", 2026-12-03).
 *  - That person has not reached this circle → the next one along the same line who has: up for a sponsor, down for a
 *    downline (client answers "2 a" and "1 a", 2026-12-03). Nobody down the line has it → the ID waits.
 *  - No such sponsor at all → the circle amount goes to the platform account; the ID is not placed
 *    (client answers Q3 + 2026-12-01: the platform is not a member and never sponsors anyone).
 *
 * Because a full board is immediately replaced by a new empty one, a sponsor's current board
 * always has a free position, so spillover is never needed here (see Q5).
 */
class CirclePlacementService
{
    /**
     * Safety stop (config magicor.max_placement_steps). A chain always ends by itself: position 1 of every board
     * keeps the amount, so each member can pass an ID on at most twice in a row. If the limit is ever reached,
     * the rest waits and goes on with the next activation.
     */
    public const LIMIT_REASON = 'Placement chain stopped at the safety limit';

    public function __construct(
        private readonly CircleSimulationService $circles,
        private readonly SponsorResolver $sponsors,
        private readonly CircleHistoryService $history,
        private readonly CircleDistributionService $distribution,
    ) {
    }

    /**
     * Carry out a placement and every placement it triggers, in one transaction.
     * Then place the IDs that were waiting for someone who now has a board.
     *
     * @return int number of positions filled
     */
    public function process(PendingPlacement $first): int
    {
        return $this->run([$first], [[$first->member, Circle::FIRST_LEVEL]]);
    }

    /**
     * Place every waiting ID whose Sponsor N or Downline N now has a board (after an account is activated again).
     */
    public function placeWaiting(): int
    {
        return $this->run([]);
    }

    /**
     * @param  list<PendingPlacement>  $queue
     * @param  list<array{User, int}>|null  $arrivals  members who just got their first board of a circle level: afterwards only
     *                                                  IDs that wait for them are looked at. null = look at all waiting IDs
     */
    private function run(array $queue, ?array $arrivals = null): int
    {
        return DB::transaction(function () use ($queue, $arrivals) {
            $filled = 0;
            $limit = config('magicor.max_placement_steps');

            while ($queue || ($filled < $limit && $queue = $this->releaseNextWaiting($arrivals))) {
                $placement = array_shift($queue);

                if ($arrivals !== null && $placement->source === PlacementSource::UpgradeEntry) {
                    $arrivals[] = [$placement->anchor, $placement->level];
                }

                if ($filled >= $limit) {
                    foreach ([$placement, ...$queue] as $unplaced) {
                        $this->wait($unplaced, self::LIMIT_REASON);
                    }
                    break;
                }

                $result = $this->placeOne($placement);

                if ($result) {
                    $filled++;
                    array_push($queue, ...$result->followUps);
                }
            }

            return $filled;
        });
    }

    private function placeOne(PendingPlacement $p): ?FillResult
    {
        // Never carry out the same event twice, whoever asks for it.
        if (CirclePlacementEvent::where('event_key', $this->eventKey($p))->where('status', '!=', PlacementStatus::Waiting)->exists()) {
            return null;
        }

        $target = $this->target($p);
        $role = ($p->source === PlacementSource::DownlineLevel ? 'Downline ' : 'Sponsor ').$p->targetN;

        if (! $target && $p->source !== PlacementSource::DownlineLevel) {
            $amount = Circle::where('level', $p->level)->value('amount');
            $why = $this->sponsors->sponsorAt($p->anchor, $p->targetN)
                ? "No active sponsor of {$p->anchor->name} from {$role} upwards has Circle {$p->level}"
                : "No {$role} above {$p->anchor->name}";

            $this->history->recordCircleEvent($p->origin, null, CircleEventType::PlatformCredit,
                "{$why}: "
                .number_format((float) $amount)." USDT to the platform account (simulation)",
                $amount, ['level' => $p->level, 'sponsor_level' => $p->targetN, 'source' => $p->source->value]);
            $this->distribution->creditCompany($p, $why);
            $this->record($p, PlacementStatus::Company, reason: $why);

            return null;
        }

        if (! $board = $this->openBoard($target, $p->level)) {
            $this->wait($p, $this->sponsors->downlineAt($p->anchor, $p->targetN)
                ? "Nobody active from {$role} of {$p->anchor->name} downwards has Circle {$p->level} yet"
                : "{$role} of {$p->anchor->name} has not joined yet");

            return null;
        }

        $result = $this->circles->fill($board, $p->member, $p->source, $p->trigger);
        $this->record($p, PlacementStatus::Placed, $target, $result->position);

        $this->history->recordCircleEvent($p->origin, $result->position, CircleEventType::IdPlaced,
            "ID placed in {$target->name}'s Circle {$p->level} · {$board->boardLabel()} · Position {$result->position->position_no} ({$p->source->label()})");

        return $result;
    }

    /** Who receives the ID: the named person, or the next one along the line who can. */
    private function target(PendingPlacement $p): ?User
    {
        if ($p->source === PlacementSource::DownlineLevel) {
            $downline = $this->sponsors->downlineAt($p->anchor, $p->targetN);

            // The moving ID never takes a seat on its own board: skip to the next one along the line.
            while ($downline && ($downline->is($p->member) || ! $this->openBoard($downline, $p->level))) {
                $downline = $this->sponsors->downlineAt($downline, 1);
            }

            return $downline;
        }

        $sponsor = $this->sponsors->sponsorAt($p->anchor, $p->targetN);

        while ($sponsor && ($sponsor->is($p->member) || ! $this->openBoard($sponsor, $p->level))) {
            $sponsor = $this->sponsors->sponsorAt($sponsor, 1);
        }

        return $sponsor;
    }

    private function openBoard(?User $target, int $level): ?CircleMembership
    {
        return $target?->is_active ? CircleMembership::query()
            ->where('user_id', $target->id)
            ->where('status', MembershipStatus::Active->value)
            ->whereHas('circle', fn ($q) => $q->where('level', $level))
            ->orderByDesc('recycle_no')
            ->first() : null;
    }

    private function eventKey(PendingPlacement $p): string
    {
        return $p->trigger ? "position:{$p->trigger->id}" : "{$p->source->value}:{$p->origin->id}";
    }

    private function record(PendingPlacement $p, PlacementStatus $status, ?User $destination = null, ?CirclePosition $seat = null, ?string $reason = null): void
    {
        CirclePlacementEvent::updateOrCreate(['event_key' => $this->eventKey($p)], [
            'kind' => $p->source,
            'status' => $status,
            'circle_id' => $p->origin->circle_id,
            'target_n' => $p->targetN,
            'amount' => $p->origin->circle->amount,
            'owner_id' => $p->anchor->id,                 // the board owner whose recycle sent the ID on
            // incoming_user_id below is the member whose ID moves
            'incoming_user_id' => $p->member->id,
            'source_membership_id' => $p->origin->id,
            'source_position_id' => $p->trigger?->id,
            'destination_owner_id' => $destination?->id,
            'destination_position_id' => $seat?->id,
            'reason' => $reason === null ? null : Str::limit($reason, 254, '…'),
            'processed_at' => $status === PlacementStatus::Waiting ? null : now(),
        ]);
    }

    private function wait(PendingPlacement $p, string $reason): void
    {
        $this->record($p, PlacementStatus::Waiting, reason: $reason);
        $this->history->recordCircleEvent($p->origin, null, CircleEventType::PlacementPending, $reason);
        $entry = $this->distribution->holdPending($p, $reason);

        WaitingPlacement::create([
            'member_id' => $p->member->id,
            'circle_level' => $p->level,
            'target_n' => $p->targetN,
            'source' => $p->source,
            'origin_membership_id' => $p->origin->id,
            'trigger_position_id' => $p->trigger?->id,
            'ledger_entry_id' => $entry->id,
            'reason' => Str::limit($reason, 254, '…'),
        ]);
    }

    /**
     * Take the oldest waiting ID that can be placed now.
     *
     * @param  list<array{User, int}>|null  $arrivals  see run()
     * @return list<PendingPlacement> empty or one placement
     */
    private function releaseNextWaiting(?array $arrivals): array
    {
        $waiting = WaitingPlacement::with('member')->whereNull('resolved_at')
            ->when($arrivals !== null, fn ($q) => $q->where(function ($any) use ($arrivals) {
                $any->where('reason', self::LIMIT_REASON);
                foreach ($arrivals as [$member, $level]) {
                    foreach ($this->sponsors->isDownlineOf($member) as $n => $waiterId) {
                        // "<=": who waits for Downline 2 also takes Downline 3, 4 … when Downline 2 cannot receive it.
                        $any->orWhere(fn ($one) => $one->where('source', PlacementSource::DownlineLevel)->where('circle_level', $level)->where('target_n', '<=', $n)
                            ->whereHas('origin', fn ($o) => $o->where('user_id', $waiterId)));   // the board owner waits, whoever's ID moves
                    }
                }
            }))
            ->orderBy('id')->lockForUpdate()->get()
            ->first(function (WaitingPlacement $w) {
                $target = $this->target($w->toPlacement());

                return $w->member->is_active && ($this->openBoard($target, $w->circle_level)
                    // Stopped by the limit, and no sponsor can receive it: the Company Account does.
                    || (! $target && $w->reason === self::LIMIT_REASON && $w->source !== PlacementSource::DownlineLevel));
            });

        if (! $waiting) {
            return [];
        }

        $waiting->update(['resolved_at' => now()]);
        $this->distribution->releaseWaiting($waiting->ledgerEntry);

        return [$waiting->toPlacement()];
    }
}