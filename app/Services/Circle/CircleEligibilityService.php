<?php

namespace App\Services\Circle;

use App\Enums\DemoAccountType as Account;
use App\Enums\LedgerCategory as Category;
use App\Models\Circle;
use App\Models\CircleHeldIncome;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\CircleReferralEligibility;
use App\Models\DemoAccount;
use App\Models\User;
use App\Services\Incentive\CountsActiveDirects;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Circle income rules of the client, 2026-12-05. SIMULATION ONLY.
 *
 * - Circle N pays its income only when the board owner has N activated direct referrals: Circle 3 needs 3, Circle 15
 *   needs 15 (client 2026-12-05). Until then the whole income waits ("on hold"). A circle once qualified stays qualified.
 * - Paid circle income: half to the member, half to the Club Fund.
 * - Circle 15, Recycle 1, positions 1 and 2 (no upgrade after Circle 15): half to the Club Fund, half to the
 *   board owner's own Activation Fund; nothing to the member (answers 3.3 a and 3.4 a).
 * Only "Your income" positions follow these rules; the returned amount and placements do not change (answer 3.2 a).
 */
class CircleEligibilityService
{
    use CountsActiveDirects;

    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /** Activated, active direct referrals of the member, in the order they activated. */
    public function directs(User $member, ?int $limit = null): \Illuminate\Support\Collection
    {
        return $this->activeDirects()->where('sponsor_id', $member->id)->orderBy('activated_at')->orderBy('id')
            ->when($limit, fn ($q) => $q->limit($limit))->get(['id', 'name', 'sponsor_id', 'activated_at']);
    }

    public function directCount(User $member): int
    {
        return $this->activeDirects()->where('sponsor_id', $member->id)->count();
    }

    /**
     * The member's qualification for one circle. Written the first time it is needed, then kept.
     */
    public function qualify(User $member, Circle $circle): ?CircleReferralEligibility
    {
        $existing = CircleReferralEligibility::where('user_id', $member->id)->where('circle_id', $circle->id)->first();
        $directs = $existing ? null : $this->directs($member, $circle->level);

        if ($existing || $directs->count() < $circle->level) {
            return $existing;
        }

        return CircleReferralEligibility::firstOrCreate(
            ['user_id' => $member->id, 'circle_id' => $circle->id],
            ['directs_required' => $circle->level, 'direct_referral_user_id' => $directs->last()->id, 'qualified_at' => now()],
        );
    }

    /** Circle 15 has no next circle: these two seats follow the special rule. */
    public function isCircleFifteenRule(CircleMembership $board, CirclePosition $position): bool
    {
        return $board->circle->isLast() && $board->recycle_no === 1 && in_array($position->position_no, [1, 2], true);
    }

    /**
     * A "Your income" seat was filled. The amount is in circulation and leaves it here, once per seat.
     */
    public function distributeIncome(CircleMembership $board, CirclePosition $position, ?Carbon $at = null): void
    {
        $owner = $board->user;
        $circulation = $this->wallets->system(Account::Circulation);

        if ($this->qualify($owner, $board->circle)) {
            $this->payOut($circulation, $board, $position, (string) $board->circle->amount, "position:{$position->id}", $at);

            return;
        }

        $entry = $this->wallets->transfer(
            "position:{$position->id}:held", $circulation, $this->wallets->system(Account::HeldIncome), Category::CircleIncomeHeld,
            $board->circle->amount, $board, $position, $position->filledBy,
            "{$board->circle->name} · {$board->boardLabel()} · Position {$position->position_no}: income of {$owner->name} on hold until {$board->circle->level} activated direct referrals", $at,
        );

        CircleHeldIncome::firstOrCreate(['ledger_entry_id' => $entry->id], [
            'user_id' => $owner->id,
            'circle_id' => $board->circle_id,
            'circle_membership_id' => $board->id,
            'circle_position_id' => $position->id,
            'recycle_no' => $board->recycle_no,
            'position_no' => $position->position_no,
            'amount' => $entry->amount,
            'circle_fifteen_rule' => $this->isCircleFifteenRule($board, $position),
            'status' => CircleHeldIncome::HOLD,
        ]);
    }

    /**
     * Release everything the member has on hold in circles they now qualify for. Each held income exactly once.
     *
     * @return int how many were released
     */
    public function releaseFor(User $member): int
    {
        return DB::transaction(function () use ($member) {
            $held = CircleHeldIncome::onHold()->where('user_id', $member->id)->orderBy('id')->lockForUpdate()
                ->with(['circle', 'membership.circle', 'membership.user', 'position.filledBy'])->get();
            $released = 0;

            foreach ($held as $income) {
                if (! $this->qualify($member, $income->circle)) {
                    continue;
                }

                $this->payOut($this->wallets->system(Account::HeldIncome), $income->membership, $income->position, (string) $income->amount, "release:held:{$income->id}", null, $income->circle_fifteen_rule);
                $income->update(['status' => CircleHeldIncome::RELEASED, 'released_at' => now()]);
                $released++;
            }

            return $released;
        });
    }

    /**
     * Half to the Club Fund; the other half to the member, or for the Circle 15 seats to their Activation Fund.
     * The Club Fund gets the cent that an odd amount leaves over.
     */
    private function payOut(DemoAccount $from, CircleMembership $board, CirclePosition $position, string $amount, string $key, ?Carbon $at, ?bool $circleFifteen = null): void
    {
        $owner = $board->user;
        $other = bcdiv($amount, '2', 2);
        $club = bcsub($amount, $other, 2);
        $where = "{$board->circle->name} · {$board->boardLabel()} · Position {$position->position_no}";
        $byId = $position->filledBy ? " (ID of {$position->filledBy->name})" : '';
        $circleFifteen ??= $this->isCircleFifteenRule($board, $position);

        $this->wallets->transfer("{$key}:club", $from, $this->wallets->system(Account::ClubFund), Category::CircleClubShare,
            $club, $board, $position, $position->filledBy, "{$where}: half of the circle income of {$owner->name} to the Club Fund{$byId}", $at);

        $circleFifteen
            ? $this->wallets->transfer("{$key}:activation", $from, $this->wallets->activationWallet($owner), Category::CircleFifteenActivation,
                $other, $board, $position, $position->filledBy, "{$where}: half to the Activation Fund of {$owner->name}{$byId}", $at)
            : $this->wallets->transfer("{$key}:member", $from, $this->wallets->wallet($owner), Category::CircleIncome,
                $other, $board, $position, $position->filledBy, "{$where}: your income, half of {$amount}{$byId}", $at);
    }
}
