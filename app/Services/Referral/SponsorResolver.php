<?php

namespace App\Services\Referral;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Client answer Q3 (2026-12-01), confirmed by the client's picture of 2026-12-02:
 *  Sponsor 1 = direct sponsor (whose referral code was used), Sponsor 2 = sponsor's sponsor, …
 *  If there is no sponsor at that level, the amount goes to the platform account
 *  (the platform itself — it is not a member and never sponsors anyone; client 2026-12-01).
 */
class SponsorResolver
{
    /** Sponsor 10 and Downline 10 are the last ones (Poster p.10). */
    public const HIGHEST_N = 10;

    /**
     * Sponsor N levels above the member, or null when the chain is shorter.
     */
    public function sponsorAt(User $member, int $level): ?User
    {
        $current = $member;

        for ($i = 0; $i < $level; $i++) {
            if (! $current->sponsor_id) {
                return null;
            }
            $current = User::find($current->sponsor_id);
            if (! $current) {
                return null;
            }
        }

        return $current;
    }

    /**
     * Downline N, the mirror of Sponsor N (client's picture 2026-12-02):
     * Downline 1 = the first member who joined directly under this member,
     * Downline 2 = the first member who joined directly under Downline 1, and so on.
     */
    public function downlineAt(User $member, int $n): ?User
    {
        return $this->downlinesOf($member, $n)->get($n - 1);
    }

    /**
     * The members whose Downline N is this member, by N. Empty when this member was not the first one under their sponsor.
     *
     * @return array<int, int> N => user id
     */
    public function isDownlineOf(User $member): array
    {
        $found = [];
        $current = $member;

        for ($n = 1; $current->sponsor_id; $n++) {
            $sponsor = User::find($current->sponsor_id);
            if (! $sponsor || ! $this->firstUnder($sponsor)?->is($current)) {
                break;
            }
            $found[$n] = $sponsor->id;
            $current = $sponsor;
        }

        return $found;
    }

    /**
     * Sponsor 1, 2, 3 … for display. Shorter when the chain ends.
     *
     * @return Collection<int, User>
     */
    public function sponsorsOf(User $member, int $max): Collection
    {
        $chain = collect();

        for ($current = $this->sponsorAt($member, 1); $current && $chain->count() < $max; $current = $this->sponsorAt($current, 1)) {
            $chain->push($current);
        }

        return $chain;
    }

    /**
     * Downline 1, 2, 3 … Shorter when the line ends.
     *
     * @return Collection<int, User>
     */
    public function downlinesOf(User $member, int $max): Collection
    {
        $line = collect();

        for ($next = $this->firstUnder($member); $next && $line->count() < $max; $next = $this->firstUnder($next)) {
            $line->push($next);
        }

        return $line;
    }

    /** The first member who joined Circle 1 with this member as direct sponsor. */
    private function firstUnder(User $member): ?User
    {
        return User::where('sponsor_id', $member->id)->whereNotNull('join_sequence')->orderBy('join_sequence')->first();
    }
}
