<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\ReferralCodeService;
use Illuminate\Database\Seeder;

/**
 * Joins the fictional demo users through each other's referral codes, so the automatic
 * placement engine runs exactly as for real registrations. SIMULATION ONLY.
 *
 * Fictional tree: the first active demo user joins without a sponsor (first member);
 * then 3 direct referrals per member: demo001 → next 3, the 2nd member → next 3, …
 * The platform itself never sponsors anyone (client 2026-12-01).
 * Users who already joined are skipped, so it is safe to run repeatedly.
 */
class DemoNetworkSeeder extends Seeder
{
    public function run(MemberJoinService $joins, ReferralCodeService $codes): void
    {
        $demo = User::where('email', 'like', '%@'.DemoUserSeeder::EMAIL_DOMAIN)->orderBy('email')->get();

        // Everyone gets their own referral code.
        $demo->whereNull('referral_code')->each(fn (User $u) => $u->forceFill(['referral_code' => $codes->generate()])->save());

        $members = User::whereNotNull('join_sequence')->orderBy('join_sequence')->get()->values();
        $joined = 0;

        foreach ($demo->where('is_active', true)->whereNull('join_sequence') as $member) {
            // k-th member (0-based) is sponsored by member intdiv(k - 1, 3); the very first has no sponsor.
            $k = $members->count();
            $sponsor = $k === 0 ? null : $members[intdiv($k - 1, 3)];

            $joins->join($member, $sponsor);
            $members->push($member->refresh());
            $joined++;
        }

        $this->command?->info("Demo network: {$joined} members joined (inactive demo users are skipped).");
    }
}
