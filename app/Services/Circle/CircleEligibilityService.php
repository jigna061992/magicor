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
 * Circle income rules. SIMULATION ONLY.
 *
 * Client 2026-12-07: all income waits in the member's Main Wallet and is split only when it is withdrawn (50% Club Fund, the
 * rest 5% / 10% / 85%, see WithdrawalService). Circle N income can be withdrawn only while the owner has N activated
 * direct referrals (checked at withdrawal time, WithdrawableIncomeService). So a paid circle income is no longer held or split here.
 *
 * - Circle 15, Recycle 1, positions 1 and 2 (no upgrade after Circle 15): half to the Club Fund, half to the
 *   board owner's own Activation Fund; nothing to the member (answers 3.3 a and 3.4 a). This special rule is unchanged.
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

    /** Activated, active direct referrals that activated after the given moment (used for the "new direct" withdrawal rule). */
    public function directCountSince(User $member, Carbon $since): int
    {
        return $this->activeDirects()->where('sponsor_id', $member->id)->where('activated_at', '>', $since)->count();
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
        $this->payOut($this->wallets->system(Account::Circulation), $board, $position, (string) $board->circle->amount, "position:{$position->id}", $at);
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
     * The whole amount to the member's wallet, where it waits until it is withdrawn. Circle 15 seats 1 and 2: half to the
     * Club Fund, half to the owner's Activation Fund. The Club Fund gets the cent that an odd amount leaves over.
     */
    private function payOut(DemoAccount $from, CircleMembership $board, CirclePosition $position, string $amount, string $key, ?Carbon $at, ?bool $circleFifteen = null): void
    {
        $owner = $board->user;
        $where = "{$board->circle->name} · {$board->boardLabel()} · Position {$position->position_no}";
        $byId = $position->filledBy ? " (ID of {$position->filledBy->name})" : '';
        $circleFifteen ??= $this->isCircleFifteenRule($board, $position);

        if (! $circleFifteen) {
            $this->wallets->transfer("{$key}:member", $from, $this->wallets->wallet($owner), Category::CircleIncome,
                $amount, $board, $position, $position->filledBy, "{$where}: your income {$amount}, on hold until withdrawn{$byId}", $at);

            return;
        }

        $other = bcdiv($amount, '2', 2);
        $club = bcsub($amount, $other, 2);

        $this->wallets->transfer("{$key}:club", $from, $this->wallets->system(Account::ClubFund), Category::CircleClubShare,
            $club, $board, $position, $position->filledBy, "{$where}: half of the circle income of {$owner->name} to the Club Fund{$byId}", $at);
        $this->wallets->transfer("{$key}:activation", $from, $this->wallets->activationWallet($owner), Category::CircleFifteenActivation,
            $other, $board, $position, $position->filledBy, "{$where}: half to the Activation Fund of {$owner->name}{$byId}", $at);
    }
}
