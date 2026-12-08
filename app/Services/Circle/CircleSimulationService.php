<?php

namespace App\Services\Circle;

use App\Enums\ActivationStatus;
use App\Enums\CircleEventType;
use App\Enums\MembershipSource;
use App\Enums\PlacementSource;
use App\Enums\PositionAction;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use App\Services\MagicTable\MagicTableService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Circle board engine. SIMULATION ONLY: no real money moves; amounts are demo records.
 *
 * This class fills ONE position and applies its documented outcome. Placements that the
 * outcome triggers (recycled IDs, Sponsor N seats) are returned as follow-ups and carried
 * out by CirclePlacementService.
 */
class CircleSimulationService
{
    public function __construct(
        private readonly CircleRecycleRuleService $rules,
        private readonly CircleBoardService $boards,
        private readonly CircleRecycleService $recycles,
        private readonly CircleUpgradeService $upgrades,
        private readonly CircleHistoryService $history,
        private readonly CircleDistributionService $distribution,
        private readonly MagicTableService $tables,
    ) {
    }

    /**
     * Activate a member's ID and start Circle 1. Circle 1 is the only entry point (higher circles are auto-upgrade only).
     */
    public function enroll(User $user, \App\Models\DemoAccount|bool $fromWallet = false): CircleMembership
    {
        if ($user->isSuperAdmin()) {
            throw new DomainException('Admin accounts do not take part in the circle simulation.');
        }

        if (! $user->is_active) {
            throw new DomainException('Inactive accounts cannot join the circle simulation.');
        }

        return DB::transaction(function () use ($user, $fromWallet) {
            // Lock the user row so two requests cannot create two first boards.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $circleOne = Circle::where('level', Circle::FIRST_LEVEL)->firstOrFail();

            if ($user->circleMemberships()->where('circle_id', $circleOne->id)->exists()) {
                throw new DomainException("{$user->name} has already joined Circle 1.");
            }

            $board = $this->boards->initializeCircle($user, $circleOne, 0, MembershipSource::Join);
            $user->forceFill(['activation_status' => ActivationStatus::Active, 'activated_at' => now()])->save();

            $this->history->recordCircleEvent($board, null, CircleEventType::Joined,
                'Joined Circle 1 ('.number_format((float) $circleOne->amount).' USDT) — simulation', $circleOne->amount);
            $this->distribution->recordJoin($board, $fromWallet);

            return $board;
        });
    }

    /**
     * Fill the next available position of a board (no follow-up placements are carried out).
     */
    public function fillNextPosition(CircleMembership $membership, ?User $filledBy = null, ?PlacementSource $source = null): CirclePosition
    {
        return $this->fill($membership, $filledBy, $source)->position;
    }

    /**
     * Fill the next available position and return the placements it triggers.
     */
    public function fill(CircleMembership $membership, ?User $filledBy = null, ?PlacementSource $source = null, ?CirclePosition $from = null): FillResult
    {
        return DB::transaction(function () use ($membership, $filledBy, $source, $from) {
            /** @var CircleMembership $board */
            $board = CircleMembership::query()->with('circle')->lockForUpdate()->findOrFail($membership->id);

            if (! $board->isActive()) {
                throw new DomainException('This board is already completed.');
            }

            $position = $this->boards->getAvailablePosition($board, lock: true)
                ?? throw new DomainException('All positions on this board are already filled.');

            if ($filledBy && $filledBy->is($board->user)) {
                throw new DomainException('A member cannot fill a position on their own board.');
            }

            if ($filledBy && ($filledBy->isSuperAdmin() || ! $filledBy->is_active)) {
                throw new DomainException('The filling member must be an active normal user.');
            }

            $outcome = $this->rules->resolve($board->circle->level, (string) $board->circle->amount, $board->recycle_no, $position->position_no);

            $position->fill([
                'status' => $outcome->status,
                'action' => $outcome->action,
                'outcome' => Str::limit($outcome->description, 254, '…'),
                'amount' => $outcome->amount,
                'rule_ref' => $outcome->ruleRef,
                'filled_by_user_id' => $filledBy?->id,
                'from_position_id' => $from?->id,
                'source' => $source,
                'filled_at' => now(),
            ])->save();

            $this->history->recordCircleEvent($board, $position,
                $outcome->isPending() ? CircleEventType::RulePending : CircleEventType::PositionFilled,
                "Circle {$board->circle->level} · {$board->boardLabel()} · Position {$position->position_no}: {$outcome->description}"
                    .($filledBy ? " — by {$filledBy->name}" : ''),
                $outcome->amount,
                ['action' => $outcome->action->value, 'rule_ref' => $outcome->ruleRef, 'filled_by' => $filledBy?->id, 'source' => $source?->value],
            );

            $this->distribution->distributePosition($board, $position);
            $followUps = $this->applySideEffects($board, $position, $outcome);

            if ($this->boards->checkCircleCompletion($board)) {
                $this->recycles->completeRecycle($board);
            }

            return new FillResult($position->refresh(), $followUps);
        });
    }

    /**
     * @return list<PendingPlacement>
     */
    private function applySideEffects(CircleMembership $board, CirclePosition $position, PositionOutcome $outcome): array
    {
        $circle = $board->circle;
        $owner = $board->user;

        switch ($outcome->action) {
            case PositionAction::MagicTableStart:
                $this->tables->start($board, $position);

                return [];

            case PositionAction::NextRecycle:
                $this->recycles->startRecycle($board, $position);

                // Flow p.1 + client answer Q7: after EVERY board the ID also goes to the direct sponsor's board.
                // Client 2026-12-08: the ID that moves is the one that filled this position, never the board owner's.
                return [new PendingPlacement($position->filledBy ?? $owner, $circle->level, 1, PlacementSource::SponsorRecycle, $board, $position, anchor: $owner)];

            case PositionAction::StartNextCircle:
                if (! $upgraded = $this->upgrades->initializeNextCircle($board, $position)) {
                    return [];
                }
                $this->distribution->distributeUpgrade($board, $position, $upgraded->circle);

                // Client's logic brief §4: the ID enters the direct sponsor's board of the new circle.
                return [new PendingPlacement($owner, $upgraded->circle->level, 1, PlacementSource::UpgradeEntry, $upgraded)];

            case PositionAction::SponsorPlacement:
                // Client answers Q2/Q3: the ID sits in Sponsor N's board; no direct amount.
                // Client 2026-12-08: the ID that filled the position moves; Sponsor N is counted from the board owner.
                return [new PendingPlacement($position->filledBy ?? $owner, $circle->level, (int) $outcome->targetN, PlacementSource::SponsorLevel, $board, $position, anchor: $owner)];

            case PositionAction::DownlinePlacement:
                // Client's picture 2026-12-02: N places down the first line under the member.
                // Client 2026-12-08: the ID that filled the position moves; Downline N is counted from the board owner.
                return [new PendingPlacement($position->filledBy ?? $owner, $circle->level, (int) $outcome->targetN, PlacementSource::DownlineLevel, $board, $position, anchor: $owner)];

            default:
                return [];
        }
    }
}