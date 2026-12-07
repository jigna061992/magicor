<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only a Super Admin can open the user management list.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    // No updateStatus or delete: the admin only looks at members, it does not change them (client 2026-12-06).
}
