<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\CircleEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardStatsService
{
    /**
     * The latest circle events of all members.
     *
     * @return Collection<int, CircleEvent>
     */
    public function recentEvents(int $limit = 5): Collection
    {
        return CircleEvent::with('user')->latest('id')->limit($limit)->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function recentUsers(int $limit = 5): Collection
    {
        return User::query()->listed()
            ->role(UserRole::User)
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'name', 'email', 'is_active', 'created_at']);
    }
}
