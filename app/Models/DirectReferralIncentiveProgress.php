<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tier a member has reached, and what they have received from it.
 */
class DirectReferralIncentiveProgress extends Model
{
    protected $table = 'direct_referral_incentive_progress';

    protected $fillable = ['user_id', 'tier', 'earned_total', 'qualified_at'];

    protected function casts(): array
    {
        return ['earned_total' => 'decimal:2', 'qualified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
