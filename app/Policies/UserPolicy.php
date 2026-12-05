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

    /**
     * A Super Admin can activate/deactivate Normal Users.
     * They cannot change their own status or another Super Admin's status,
     * so the system can never be left without an active admin.
     */
    public function updateStatus(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin()
            && ! $target->isSuperAdmin()
            && ! $target->isRoot()
            && $target->deleted_at === null
            && $actor->isNot($target);
    }

    /**
     * Only an account that was deactivated first can be deleted.
     */
    public function delete(User $actor, User $target): bool
    {
        return $this->updateStatus($actor, $target) && ! $target->is_active;
    }
}
