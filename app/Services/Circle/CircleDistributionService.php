<?php

namespace App\Services\Circle;

use App\Enums\DemoAccountType as Account;
use App\Enums\LedgerCategory as Category;
use App\Enums\PositionAction;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use App\Models\MagicTable;
use App\Models\MagicTablePosition;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Support\Carbon;

/**
 * Turns what happened on a board into demo ledger entries. The rules themselves come from
 * CircleRecycleRuleService; this class only writes down where each amount went.
 *
 * An amount enters circulation with a joining ID and travels with it from seat to seat until a rule
 * gives it to someone. So after every join the circulation account is back to zero.
 */
class CircleDistributionService
{
    public function __construct(
        private readonly DemoWalletService $wallets,
        private readonly CircleEligibilityService $eligibility,
    )
    {
    }

    /**
     * @param  DemoAccount|bool  $payer  true = the member's own demo balance; an account = who pays (an Activation Fund or a main wallet);
     *                                false = seeded demo members
     */
    public function recordJoin(CircleMembership $board, DemoAccount|bool $payer = false, ?Carbon $at = null): void
    {
        $from = match (true) {
            $payer instanceof DemoAccount => $payer,
            $payer => $this->wallets->wallet($board->user),
            default => $this->wallets->system(Account::Issuer),
        };
        $paidBy = $from->user_id && $from->user_id !== $board->user_id ? ', paid by '.$from->label() : ($from->type === Account::ActivationWallet ? ', paid from the Activation Fund' : '');

        $this->wallets->transfer(
            "join:{$board->id}", $from, $this->wallets->system(Account::Circulation),
            Category::JoinEntry, $board->circle->amount, $board, null, $board->user,
            "ID activated: {$board->circle->name} joined with demo credits{$paidBy}", $at,
        );
    }

    /**
     * A seat was filled. Seats that send an ID onward (position 3, Sponsor N, Downline N) pay nobody here:
     * the amount travels with the ID and is recorded at the seat where it lands.
     */
    public function distributePosition(CircleMembership $board, CirclePosition $position, ?Carbon $at = null): void
    {
        if ($position->action === PositionAction::MemberIncome) {
            // Hold until an activated direct, then half to the member and half to the Club Fund (client 2026-12-05)
            $this->eligibility->distributeIncome($board, $position, $at);

            return;
        }

        $target = match ($position->action) {
            PositionAction::ReturnedAmount => [$this->wallets->wallet($board->user), Category::ReturnedAmount],
            PositionAction::HeldForUpgrade, PositionAction::StartNextCircle => [$this->wallets->hold($board->user), Category::HeldForUpgrade],
            PositionAction::ClubFund => [$this->wallets->system(Account::ClubFund), Category::ClubFund],
            PositionAction::MagicTableStart => [$this->wallets->system(Account::MagicTable), Category::MagicTable],
            PositionAction::RulePending => [$this->wallets->system(Account::PendingRules), Category::RulePending],
            PositionAction::MemberIncome, PositionAction::NextRecycle, PositionAction::SponsorPlacement, PositionAction::DownlinePlacement => null,
        };

        if ($target) {
            $this->wallets->transfer(
                "position:{$position->id}", $this->wallets->system(Account::Circulation), $target[0], $target[1],
                $board->circle->amount, $board, $position, $position->filledBy,
                "{$board->circle->name} · {$board->boardLabel()} · Position {$position->position_no}: {$position->outcome}", $at,
            );
        }
    }

    /**
     * An ID took a seat of someone's Magic Table (Flow p.3, Poster p.25).
     */
    public function distributeTableSeat(MagicTable $table, MagicTablePosition $seat, CircleMembership $from): void
    {
        [$account, $category] = match ($seat->position_no) {
            1 => [$this->wallets->system(Account::ClubFund), Category::ClubFund],
            2 => [$this->wallets->system(Account::ActivationFund), Category::ActivationFund],
            3 => [$this->wallets->wallet($table->user), Category::MagicTableIncome],
        };

        $this->wallets->transfer(
            "table-seat:{$seat->id}", $this->wallets->system(Account::MagicTable), $account, $category,
            $table->circle->amount, $from, null, $from->user,
            "Magic Table {$table->circle->level} of {$table->user->name} · Position {$seat->position_no}", null, $seat,
        );
    }

    /**
     * Position 1 opened the owner's Magic Table. Since 2026-12-06 the seats are paid by the members who sit, so what
     * this amount pays for is not confirmed (PBR-15): it waits and belongs to nobody.
     */
    public function holdTableOpening(CircleMembership $board, CirclePosition $trigger): void
    {
        $this->wallets->transfer(
            "table-open:{$trigger->id}", $this->wallets->system(Account::MagicTable), $this->wallets->system(Account::PendingRules), Category::RulePending,
            $board->circle->amount, $board, $trigger, $board->user,
            "Magic Table {$board->circle->level} of {$board->user->name} opened: use of this amount not confirmed (PBR-15)",
        );
    }

    /**
     * The held amount pays for the next circle and travels on with the ID to the sponsor's board there.
     */
    public function distributeUpgrade(CircleMembership $board, CirclePosition $position, Circle $nextCircle, ?Carbon $at = null): void
    {
        $this->wallets->transfer(
            "upgrade:{$board->id}", $this->wallets->hold($board->user), $this->wallets->system(Account::Circulation),
            Category::CircleUpgrade, $nextCircle->amount, $board, $position, $board->user,
            "{$nextCircle->name} started with the held amount", $at,
        );
    }

    /**
     * An upgrade amount that waited for its rule goes back into circulation. Once per entry.
     */
    public function releaseUpgrade(DemoLedgerEntry $waiting): void
    {
        $this->wallets->transfer(
            "release:{$waiting->id}", $this->wallets->system(Account::PendingRules), $this->wallets->system(Account::Circulation),
            Category::CircleUpgrade, $waiting->amount, $waiting->membership, $waiting->position, $waiting->sourceUser,
            "Rule confirmed: {$waiting->reference()} released",
        );
    }

    /**
     * The person an ID was waiting for is there now: its amount goes back into circulation. Once per entry.
     */
    public function releaseWaiting(DemoLedgerEntry $waiting): void
    {
        $this->wallets->transfer(
            "release:{$waiting->id}", $this->wallets->system(Account::PendingRules), $this->wallets->system(Account::Circulation),
            Category::WaitingPlaced, $waiting->amount, $waiting->membership, $waiting->position, $waiting->sourceUser,
            "{$waiting->reference()} no longer waits",
        );
    }

    /**
     * The rule names a sponsor who does not exist: the amount goes to the Company Account (client answer Q3).
     */
    public function creditCompany(PendingPlacement $placement, string $why, ?Carbon $at = null): void
    {
        $this->endPlacement($placement, Account::Company, Category::CompanyAllocation,
            "{$why} ({$placement->source->label()})", $at);
    }

    /**
     * The ID cannot be placed now. Its amount waits and belongs to nobody.
     */
    public function holdPending(PendingPlacement $placement, string $reason): DemoLedgerEntry
    {
        return $this->endPlacement($placement, Account::PendingRules, Category::RulePending, $reason);
    }

    private function endPlacement(PendingPlacement $placement, Account $account, Category $category, string $description, ?Carbon $at = null): DemoLedgerEntry
    {
        $board = $placement->origin;
        $trigger = $placement->trigger;

        return $this->wallets->transfer(
            $trigger ? "placement:position:{$trigger->id}" : "placement:join:{$board->id}",
            $this->wallets->system(Account::Circulation), $this->wallets->system($account), $category,
            $board->circle->amount, $board, $trigger, $placement->member, $description, $at,
        );
    }
}
