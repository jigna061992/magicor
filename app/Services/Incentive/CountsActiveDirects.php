<?php

namespace App\Services\Incentive;

use App\Enums\ActivationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Direct referrals that count: activated with 5 demo USDT, active and not deleted.
 */
trait CountsActiveDirects
{
    /**
     * @return Builder<User>
     */
    protected function activeDirects(?Carbon $before = null): Builder
    {
        return User::query()->listed()->whereNotNull('sponsor_id')->where('is_active', true)
            ->where('activation_status', ActivationStatus::Active)
            ->when($before, fn (Builder $q) => $q->where('activated_at', '<', $before));
    }

    /**
     * Their number per sponsor, in one query.
     *
     * @return array<int, int>
     */
    protected function activeDirectCounts(?Carbon $before = null, ?int $sponsorId = null): array
    {
        return $this->activeDirects($before)->when($sponsorId, fn (Builder $q) => $q->where('sponsor_id', $sponsorId))
            ->toBase()->selectRaw('sponsor_id, COUNT(*) as total')->groupBy('sponsor_id')->pluck('total', 'sponsor_id')
            ->map(fn ($total) => (int) $total)->all();
    }
}
