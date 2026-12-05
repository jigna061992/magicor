<?php

namespace App\Models;

use App\Enums\PlacementSource;
use App\Enums\PositionAction;
use App\Enums\PositionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CirclePosition extends Model
{
    protected $fillable = [
        'circle_membership_id', 'position_no', 'status', 'action', 'outcome',
        'amount', 'rule_ref', 'filled_by_user_id', 'from_position_id', 'source', 'filled_at',
    ];

    protected $attributes = [
        'status' => 'available',
    ];

    protected function casts(): array
    {
        return [
            'position_no' => 'integer',
            'status' => PositionStatus::class,
            'action' => PositionAction::class,
            'source' => PlacementSource::class,
            'amount' => 'decimal:2',
            'filled_at' => 'datetime',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CircleMembership::class, 'circle_membership_id');
    }

    public function filledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filled_by_user_id');
    }

    /** The seat this position's ID moved on to (next recycle, Sponsor N, Downline N). */
    public function landedAt(): HasOne
    {
        return $this->hasOne(self::class, 'from_position_id');
    }

    /** Set when this position's ID had to wait for a Sponsor N or Downline N. */
    public function waiting(): HasOne
    {
        return $this->hasOne(WaitingPlacement::class, 'trigger_position_id');
    }

    /** Where this position's demo amount went. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(DemoLedgerEntry::class)->orderBy('id');
    }

    public function isAvailable(): bool
    {
        return $this->status === PositionStatus::Available;
    }
}
