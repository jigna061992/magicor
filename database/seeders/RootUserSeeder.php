<?php

namespace Database\Seeders;

use App\Services\Referral\MemberJoinService;
use App\Services\Referral\RootUserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the one Root Member (no sponsor) with its own Circle 1 board.
 * Safe to run repeatedly: an existing root and its board are never changed.
 */
class RootUserSeeder extends Seeder
{
    public function run(RootUserService $roots, MemberJoinService $joins): void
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

        if ($root->join_sequence === null) {
            $joins->join($root, null);
            $this->command?->info('Root user joined Circle 1 (demo).');
        }
    }
}
