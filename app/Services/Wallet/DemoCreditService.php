<?php

namespace App\Services\Wallet;

use App\Enums\LedgerCategory;
use App\Models\Circle;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Gives pending members the demo credits they need to activate. SIMULATION ONLY: credits have no value.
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

    /**
     * The admin fills a pending member's demo balance up to the activation amount.
     *
     * @return float the credits added
     */
    public function topUp(User $member): float
    {
        return DB::transaction(function () use ($member) {
            $member = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $missing = round($this->activationAmount() - $this->wallets->balance($this->wallets->wallet($member)), 2);

            if ($member->isSuperAdmin() || $member->isActivated()) {
                throw new DomainException(__('Only a member who is pending activation can receive demo credits.'));
            }

            if ($missing <= 0) {
                throw new DomainException(__(':name already has enough demo credits to activate.', ['name' => $member->name]));
            }

            $number = DemoLedgerEntry::where('source_user_id', $member->id)->where('category', LedgerCategory::DemoCredit)->count() + 1;
            $this->wallets->giveCredits("credit:admin:{$member->id}:{$number}", $member, $missing, 'Demo credits from the admin');

            return $missing;
        });
    }
}
