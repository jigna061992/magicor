<?php

namespace App\Models;

use App\Enums\PlacementSource;
use App\Services\Circle\PendingPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An ID waiting for its Sponsor N or Downline N. CirclePlacementService places it when that person has a board.
 */
class WaitingPlacement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'member_id', 'circle_level', 'target_n', 'source', 'origin_membership_id',
        'trigger_position_id', 'ledger_entry_id', 'reason', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'circle_level' => 'integer',
            'target_n' => 'integer',
            'source' => PlacementSource::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(CircleMembership::class, 'origin_membership_id');
    }

    public function trigger(): BelongsTo
    {
        return $this->belongsTo(CirclePosition::class, 'trigger_position_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(DemoLedgerEntry::class);
    }

    public function toPlacement(): PendingPlacement
    {
        return new PendingPlacement($this->member, $this->circle_level, $this->target_n, $this->source, $this->origin, $this->trigger, anchor: $this->origin->user);
    }
}