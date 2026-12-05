<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member may receive the income of this circle: they have as many activated direct referrals as its level (client 2026-12-05).
 * Written only by CircleEligibilityService. SIMULATION ONLY.
 */
class CircleReferralEligibility extends Model
{
    protected $fillable = ['user_id', 'circle_id', 'directs_required', 'direct_referral_user_id', 'qualified_at'];

    protected function casts(): array
    {
        return ['qualified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    public function directReferral(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direct_referral_user_id');
    }
}
