<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\ReferralCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A network in which one fictional member passes Recycle 22, through normal joins only. SIMULATION ONLY.
 *
 * root → Upline 9 → … → Upline 1 → the demo member → Downline 1 → Downline 2 → … → Downline 10.
 * Then more direct referrals join under the demo member until they reach Recycle 24.
 *
 * For an empty database only. `php artisan magicor:recycle-demo` runs it in a separate one.
 */
class RecycleDemoSeeder extends Seeder
{
    public const MEMBER_EMAIL = 'recycle@'.DemoUserSeeder::EMAIL_DOMAIN;

    public const TARGET_RECYCLE = 24;

    private const MAX_REFERRALS = 120;

    public function run(MemberJoinService $joins, ReferralCodeService $codes): void
    {
        $this->callSilent([CompanyAccountSeeder::class, RootUserSeeder::class]);

        if (User::where('join_sequence', '>', 1)->exists()) {
            $this->command?->warn('This database already has members. Nothing was added.');

            return;
        }

        $password = config('magicor.seed.demo_user_password') ?: Str::password(12, symbols: false);
        $hash = Hash::make($password);
        $join = function (string $name, string $email, User $sponsor) use ($joins, $codes, $hash): User {
            $member = User::factory()->create(['name' => $name, 'email' => $email, 'password' => $hash]);
            $member->forceFill(['referral_code' => $codes->generate()])->save();
            $joins->join($member, $sponsor);

            return $member->refresh();
        };

        $sponsor = User::where('join_sequence', 1)->firstOrFail();   // the root
        foreach (range(9, 1) as $n) {
            $sponsor = $join("Upline {$n}", "upline{$n}@".DemoUserSeeder::EMAIL_DOMAIN, $sponsor);
        }

        $member = $join('Recycle Demo Member', self::MEMBER_EMAIL, $sponsor);

        $last = $member;
        foreach (range(1, 10) as $n) {
            $last = $join("Downline {$n}", "downline{$n}@".DemoUserSeeder::EMAIL_DOMAIN, $last);
        }

        for ($i = 1; $i <= self::MAX_REFERRALS && $member->circleMemberships()->max('recycle_no') < self::TARGET_RECYCLE; $i++) {
            $join("Referral {$i}", "referral{$i}@".DemoUserSeeder::EMAIL_DOMAIN, $member);
        }

        $this->command?->info('Recycle demo: '.User::whereNotNull('join_sequence')->count().' members. '
            .self::MEMBER_EMAIL.' is on Recycle '.$member->circleMemberships()->max('recycle_no').'.');

        if (! config('magicor.seed.demo_user_password')) {
            $this->command?->warn("Generated demo user password (shown once): {$password}");
        }
    }
}
