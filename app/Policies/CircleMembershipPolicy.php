<?php

namespace App\Policies;

use App\Models\CircleMembership;
use App\Models\User;

class CircleMembershipPolicy
{
    /**
     * Only a Super Admin can browse every member's boards (view only).
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    /**
     * Manual simulation steps (kept for tooling/tests). Boards are normally filled
     * automatically when members join with a referral code.
     */
    public function create(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    /**
     * Only a Super Admin fills positions, and only on an active board.
     */
    public function fill(User $actor, CircleMembership $membership): bool
    {
        return $actor->isSuperAdmin() && $membership->isActive();
    }

    /**
     * Members can see their own boards; the admin can see everyone's.
     */
    public function view(User $actor, CircleMembership $membership): bool
    {
        return $actor->isSuperAdmin() || $membership->user_id === $actor->id;
    }
}
