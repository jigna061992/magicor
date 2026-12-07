<?php

namespace App\Services\Wallet;

use App\Models\Circle;
use App\Models\User;

/**
 * Starting demo credits of new members. SIMULATION ONLY: credits have no value.
 * The admin cannot give credits any more (client 2026-12-06: members are read only for the admin).
 */
class DemoCreditService
{
    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /** What one activation costs: the Circle 1 amount. */
    public function activationAmount(): float
    {
        return (float) Circle::where('level', Circle::FIRST_LEVEL)->value('amount');
    }

    /** Starting credits of a new account (MAGICOR_DEMO_START_CREDITS). Once per member. */
    public function welcome(User $member): void
    {
        $amount = (float) config('magicor.demo_start_credits');

        if ($amount > 0) {
            $this->wallets->giveCredits("credit:welcome:{$member->id}", $member, $amount, 'Starting demo credits');
        }
    }
}
