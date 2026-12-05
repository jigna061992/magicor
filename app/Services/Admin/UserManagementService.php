<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\Circle;
use App\Models\User;
use App\Services\Circle\CirclePlacementService;
use App\Services\Incentive\DirectReferralIncentiveService;
use App\Services\Incentive\SalaryService;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserManagementService
{
    public const PER_PAGE = 15;

    public function __construct(
        private readonly CirclePlacementService $placements,
        private readonly DirectReferralIncentiveService $incentive,
        private readonly SalaryService $salary,
    ) {
    }

    /**
     * Paginated, filtered user list for the admin panel.
     *
     * @param  array{search?: ?string, status?: ?string, role?: ?string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return User::query()->listed()->with('sponsor:id,name')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->search($search))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->role(UserRole::from($role)))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Flip a user's active status. When deactivating, the user's open sessions
     * are removed so they are signed out immediately. When activating, IDs that waited for this member are placed.
     */
    public function toggleStatus(User $user): User
    {
        return DB::transaction(function () use ($user) {
            // Same queue as joins. Must be the first query, see MemberJoinService::join().
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->first();
            $user = User::query()->listed()->lockForUpdate()->findOrFail($user->id);

            if ($user->is_active && $user->sponsor_id) {
                // The uplines keep what they have reached. A salary also counts the team of the direct referrals.
                $this->incentive->recordQualifications(sponsorId: $user->sponsor_id);
                $this->salary->recordQualifications(only: array_filter([$user->sponsor_id, $user->sponsor->sponsor_id]));
            }

            $user->is_active = ! $user->is_active;
            $user->save();

            if (! $user->is_active && config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            if ($user->is_active) {
                $this->placements->placeWaiting();

                // An active direct again: circle income of the sponsor that waited for it may be released (client 2026-12-05)
                if ($user->sponsor_id && $user->isActivated()) {
                    app(\App\Services\Circle\CircleEligibilityService::class)->releaseFor($user->sponsor);
                }
            }

            return $user;
        });
    }

    /**
     * Remove an inactive account from the lists. It can never log in or receive an ID again;
     * its boards, sponsor links and ledger entries stay as history.
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user = User::query()->listed()->lockForUpdate()->findOrFail($user->id);

            if ($user->is_active) {
                throw new DomainException(__('Deactivate :name first.', ['name' => $user->name]));
            }

            $user->forceFill(['deleted_at' => now(), 'remember_token' => null])->save();
        });
    }
}
