<?php

namespace App\Services\Referral;

use App\Enums\UserRole;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;

/**
 * The referral tree (who invited whom), stored only in users.sponsor_id.
 * It is separate from circle boards. Sponsor N and Downline N of the plan are in SponsorResolver.
 */
class ReferralService
{
    public function getSponsor(User $member): ?User
    {
        return $member->sponsor;
    }

    /**
     * @return Collection<int, User>
     */
    public function getDirectReferrals(User $member): Collection
    {
        return $member->referrals()->orderBy('id')->get();
    }

    /**
     * Everyone below the member, nearest level first. Each user carries a `referral_level` (1 = direct).
     *
     * @return Collection<int, User>
     */
    public function getAllDownlineUsers(User $member, ?int $maxLevel = null): Collection
    {
        $all = collect();
        $seen = [$member->id => true];
        $parents = [$member->id];

        for ($level = 1; $parents && ($maxLevel === null || $level <= $maxLevel); $level++) {
            $found = collect();

            foreach (array_chunk($parents, 1000) as $ids) {
                $found = $found->concat(User::whereIn('sponsor_id', $ids)->orderBy('id')->get());
            }

            // $seen keeps damaged data (a loop) from running forever.
            $found = $found->reject(fn (User $user) => isset($seen[$user->id]))
                ->each(function (User $user) use (&$seen, $level) {
                    $seen[$user->id] = true;
                    $user->setAttribute('referral_level', $level)->syncOriginalAttribute('referral_level');
                });

            $all = $all->concat($found);
            $parents = $found->pluck('id')->all();
        }

        return $all->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function getDownlineByLevel(User $member, int $level): Collection
    {
        return $this->getAllDownlineUsers($member, $level)->where('referral_level', $level)->values();
    }

    /**
     * Steps up to the top of the member's tree: 0 for the root, 1 for members the root invited.
     */
    public function getReferralLevel(User $member): int
    {
        $level = 0;
        $seen = [$member->id => true];
        $sponsorId = $member->sponsor_id;

        while ($sponsorId !== null && ! isset($seen[$sponsorId])) {
            $seen[$sponsorId] = true;
            $level++;
            $sponsorId = User::whereKey($sponsorId)->value('sponsor_id');
        }

        return $level;
    }

    /**
     * @return array{user: User, children: list<array<string, mixed>>}
     */
    public function getReferralTree(User $member, int $depth = 5): array
    {
        return $this->buildTree($member, $this->getAllDownlineUsers($member, $depth));
    }

    /**
     * Nest a downline list that was already loaded.
     *
     * @param  Collection<int, User>  $downline
     * @return array{user: User, children: list<array<string, mixed>>}
     */
    public function buildTree(User $member, Collection $downline): array
    {
        $byParent = $downline->groupBy('sponsor_id');
        $node = function (User $user) use (&$node, $byParent): array {
            return ['user' => $user, 'children' => $byParent->get($user->id, collect())->map($node)->values()->all()];
        };

        return $node($member);
    }

    /**
     * @throws DomainException when this person cannot sponsor the member
     */
    public function validateSponsor(User $member, ?User $sponsor): void
    {
        if (! $sponsor?->exists) {
            throw new DomainException('The sponsor does not exist.');
        }

        if ($member->isRoot() || $member->isSuperAdmin()) {
            throw new DomainException('This account cannot have a sponsor.');
        }

        if ($sponsor->is($member)) {
            throw new DomainException('A member cannot use their own referral code.');
        }

        if (! $sponsor->is_active || ! in_array($sponsor->role->value, UserRole::sponsorValues(), true)) {
            throw new DomainException('This referral code is not active.');
        }

        if ($member->exists && $this->isBelow($sponsor, $member)) {
            throw new DomainException('This sponsor is already below the member in the referral tree.');
        }
    }

    /**
     * Link a member to a sponsor. The link is permanent: the User model refuses any later change.
     */
    public function assignSponsor(User $member, User $sponsor): void
    {
        $this->validateSponsor($member, $sponsor);
        $member->forceFill(['sponsor_id' => $sponsor->id])->save();
    }

    private function isBelow(User $user, User $ancestor): bool
    {
        $seen = [];
        $id = $user->sponsor_id;

        while ($id !== null && ! isset($seen[$id])) {
            if ($id === $ancestor->id) {
                return true;
            }
            $seen[$id] = true;
            $id = User::whereKey($id)->value('sponsor_id');
        }

        return false;
    }
}
