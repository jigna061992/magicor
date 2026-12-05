<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Circle income that waits until its owner has an activated direct referral. The amount is in demo_ledger_entries
 * (ledger_entry_id); this row only says whose it is and whether it was released. Written only by CircleEligibilityService.
 */
class CircleHeldIncome extends Model
{
    public const HOLD = 'hold';

    public const RELEASED = 'released';

    protected $fillable = [
        'ledger_entry_id', 'user_id', 'circle_id', 'circle_membership_id', 'circle_position_id',
        'recycle_no', 'position_no', 'amount', 'circle_fifteen_rule', 'status', 'released_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'recycle_no' => 'integer',
            'position_no' => 'integer',
            'circle_fifteen_rule' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function scopeOnHold(Builder $query): void
    {
        $query->where('status', self::HOLD);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CircleMembership::class, 'circle_membership_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(CirclePosition::class, 'circle_position_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(DemoLedgerEntry::class, 'ledger_entry_id');
    }
}
