<?php

namespace Database\Seeders;

use App\Services\Referral\MemberJoinService;
use App\Services\Referral\RootUserService;
use App\Services\Wallet\DemoCreditService;
use App\Enums\ActivationStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * Creates the one Root Member (no sponsor) with its own Circle 1 board.
 * Safe to run repeatedly: an existing root and its board are never changed.
 */
class RootUserSeeder extends Seeder
{
    public function run(
        RootUserService $roots,
        MemberJoinService $joins,
        DemoCreditService $credits,
    ): void
    {
        $configured = config('magicor.root.password') ?: config('magicor.seed.demo_user_password');
        $password = $configured ?: Str::password(16, symbols: false);
        $root = $roots->createRootUser(config('magicor.root.email'), $password, config('magicor.root.referral_code'));

        $this->command?->info($root->wasRecentlyCreated
            ? "Root user created (ID {$root->id}, {$root->email}). Referral code: {$root->referral_code}"
            : "Root user already exists (ID {$root->id}, code {$root->referral_code}).");

        if ($root->wasRecentlyCreated && ! $configured) {
            $this->command?->warn("Generated root password (shown once, save it now): {$password}");
        }

        // Members join under the root, so the root needs a board first.
        $this->callSilent([CircleSeeder::class, CompanyAccountSeeder::class]);

        // Only on the first seed, when the root was just created: running the seeder again must never touch the
        // existing members (their activation, join order and status stay as they are).
        if ($root->wasRecentlyCreated) DB::transaction(function (): void {
            // Only the root is active for the initial demo state. Other normal accounts stay pending and inactive.
            User::where('role', 'user')->update([
                'activation_status' => ActivationStatus::Pending->value,
                'activated_at' => null,
                'join_sequence' => null,
                'is_active' => false,
            ]);

            User::where('role', 'root')->update([
                'activation_status' => ActivationStatus::Pending->value,
                'activated_at' => null,
                'join_sequence' => null,
                'is_active' => true,
            ]);
        });

        $root->refresh();
        $credits->welcome($root);

        if (! $root->circleMemberships()->exists()) {
            $joins->activate($root);
            $this->command?->info('Root user activated with 10 demo credits; 5 USDT used for Circle 1 (5 demo USDT remain).');
        } else {
            $this->command?->info('Root user is already active in Circle 1.');
        }
    }
}
