<?php

namespace App\Services\Referral;

use App\Enums\PlacementSource;
use App\Models\Circle;
use App\Models\DemoAccount;
use App\Models\User;
use App\Services\Circle\CircleEligibilityService;
use App\Services\Circle\CirclePlacementService;
use App\Services\Circle\CircleSimulationService;
use App\Services\Circle\PendingPlacement;
use App\Services\MagicTable\MagicTableService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\DemoWalletService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A member joins the simulation: sponsor link, Circle 1 board, and automatic placement
 * of the new ID into the sponsor's board. SIMULATION ONLY.
 */
class MemberJoinService
{
    public function __construct(
        private readonly CircleSimulationService $circles,
        private readonly CirclePlacementService $placement,
        private readonly ReferralCodeService $codes,
        private readonly ReferralService $referrals,
        private readonly DemoWalletService $wallets,
        private readonly DemoCreditService $credits,
        private readonly CircleEligibilityService $eligibility,
        private readonly MagicTableService $tables,
    ) {
    }

    /**
     * Why this member cannot activate their ID now, or null when they can.
     */
    public function joinObstacle(User $member, bool $checkBalance = true): ?string
    {
        // Not $member->sponsor: a page may have loaded that with only a few columns.
        $sponsor = $member->sponsor_id ? User::find($member->sponsor_id) : null;

        return match (true) {
            $member->isSuperAdmin() => __('Admin accounts do not take part in the circles.'),
            ! $member->is_active => __('This account is not active.'),
            $member->join_sequence !== null => __('Your ID is already active.'),
            ! $member->isRoot() && ! $sponsor => __('This account has no sponsor, so it cannot join.'),
            $sponsor && ! $sponsor->join_sequence => __('Your sponsor :name has not joined Circle 1 yet. You can activate after they do.', ['name' => $sponsor->name]),
            $member->deleted_at !== null => __('This account was deleted.'),
            default => $checkBalance ? $this->balanceObstacle($member) : null,
        };
    }

    private function balanceObstacle(User $member, ?DemoAccount $payer = null): ?string
    {
        if ($payer) {
            $balance = $this->wallets->balance($payer);
            $needed = $this->credits->activationAmount();

            return $balance >= $needed ? null : __('The :account has :balance demo USDT. Activating an ID needs :needed demo USDT.', [
                'account' => $payer->type->label(), 'balance' => number_format($balance, 2), 'needed' => number_format($needed),
            ]);
        }

        $balance = $this->wallets->balance($this->wallets->wallet($member));
        $needed = $this->credits->activationAmount();

        return $balance >= $needed ? null : __('Your demo balance is :balance USDT. You need :needed demo USDT to activate. Another member can activate your ID from their wallet or Activation Fund.', [
            'balance' => number_format($balance, 2), 'needed' => number_format($needed),
        ]);
    }

    /**
     * Activate the member's ID with 5 demo USDT from their own demo balance, under their saved sponsor.
     */
    public function activate(User $member): void
    {
        if ($obstacle = $this->joinObstacle($member->refresh())) {
            throw new DomainException($obstacle);
        }

        $this->join($member, $member->sponsor, fromWallet: true);
    }

    /**
     * A member pays for activating an ID from their Activation Fund or main wallet: their own new ID, or another member's
     * (client 2026-12-05). The target joins under their own saved sponsor, exactly like a normal activation.
     *
     * @param  'activation'|'wallet'  $source
     */
    public function activateFor(User $payer, User $target, string $source): void
    {
        if ($payer->isSuperAdmin() || ! $payer->isActivated()) {
            throw new DomainException(__('Only an activated member can pay for an activation.'));
        }

        if ($target->isSuperAdmin() || ($obstacle = $this->joinObstacle($target->refresh(), checkBalance: false))) {
            throw new DomainException($obstacle ?? __('Admin accounts do not take part in the circles.'));
        }

        $account = $source === 'activation' ? $this->wallets->activationWallet($payer) : $this->wallets->wallet($payer);
        $this->join($target, $target->sponsor, payer: $account);
    }

    /**
     * @param  User|null  $sponsor  null = root, or the first member of the demo network
     * @param  bool  $fromWallet  take the 5 USDT from the member's demo balance; false only for seeded accounts
     * @param  DemoAccount|null  $payer  another account pays (activateFor)
     */
    public function join(User $member, ?User $sponsor, bool $fromWallet = false, ?DemoAccount $payer = null): void
    {
        if ($sponsor) {
            // A saved sponsor is permanent, even when they became inactive later: the ID then goes to the next active sponsor.
            if ($member->sponsor_id !== $sponsor->id) {
                $this->referrals->validateSponsor($member, $sponsor);
            }

            if (! $sponsor->join_sequence) {
                throw new DomainException('This sponsor has not joined the circles yet.');
            }
        }

        $filled = DB::transaction(function () use ($member, $sponsor, $fromWallet, $payer) {
            // One join at a time. A join can move IDs on many boards, so simultaneous joins would
            // deadlock. This must be the first query: it also makes the reads below see fresh data.
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->firstOrFail();

            // A second click may have waited here while the first one finished.
            if ($member->circleMemberships()->exists()) {
                throw new DomainException("{$member->name} has already joined Circle 1.");
            }

            // Checked again here: only now is no other activation running.
            if (($fromWallet || $payer) && $obstacle = $this->balanceObstacle($member, $payer)) {
                throw new DomainException($obstacle);
            }

            $member->forceFill([
                'sponsor_id' => $sponsor?->id,
                'referral_code' => $member->referral_code ?? $this->codes->generate(),
                'join_sequence' => $member->join_sequence ?? ((int) User::max('join_sequence')) + 1,
            ])->save();

            $board = $this->circles->enroll($member, $payer ?? $fromWallet);

            // Without a sponsor there is no board to place the ID in; the placement service then
            // credits the amount to the Company Account (client 2026-12-01).
            $filled = $this->placement->process(
                new PendingPlacement($member, 1, 1, PlacementSource::DirectReferral, $board)
            );

            // Magic Tables: the new member (and anyone who reached a new circle) takes the next free seats, in activation order
            $this->tables->fillAll();

            // The sponsor has an activated direct now: circle income that waited for it is released.
            if ($sponsor) {
                $this->eligibility->releaseFor($sponsor);
            }

            return $filled;
        });

        Log::info('Circle 1 demo join', ['user_id' => $member->id, 'sponsor_id' => $sponsor?->id, 'positions_filled' => $filled]);
    }
}
