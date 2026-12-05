<?php

namespace App\Models;

use App\Enums\PlacementSource;
use App\Enums\PlacementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * An ID on its way from one board to another. Written only by CirclePlacementService. SIMULATION ONLY.
 * Placement and money are separate: the amount itself is in demo_ledger_entries.
 */
class CirclePlacementEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'event_key', 'kind', 'status', 'circle_id', 'target_n', 'amount', 'owner_id', 'incoming_user_id', 'source_membership_id',
        'source_position_id', 'destination_owner_id', 'destination_position_id', 'reason', 'processed_at',
    ];

    protected static function booted(): void
    {
        // A waiting ID may still be placed; everything else is history.
        static::updating(fn (self $event) => $event->getOriginal('status') === PlacementStatus::Waiting
            ?: throw new LogicException('A finished placement cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Placements cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'kind' => PlacementSource::class,
            'status' => PlacementStatus::class,
            'target_n' => 'integer',
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function incomingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'incoming_user_id');
    }

    public function destinationOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destination_owner_id');
    }

    public function sourceBoard(): BelongsTo
    {
        return $this->belongsTo(CircleMembership::class, 'source_membership_id');
    }

    public function sourcePosition(): BelongsTo
    {
        return $this->belongsTo(CirclePosition::class, 'source_position_id');
    }

    public function destinationPosition(): BelongsTo
    {
        return $this->belongsTo(CirclePosition::class, 'destination_position_id');
    }

    /** What the amount did on the destination position. Empty when it moved on with the next ID. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(DemoLedgerEntry::class, 'circle_position_id', 'destination_position_id')->orderBy('id');
    }

    public function reference(): string
    {
        return 'EVT-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /** "Sponsor 3", "Downline 1", or "Direct sponsor" for joins, upgrades and position 3. */
    public function targetLabel(): string
    {
        return match ($this->kind) {
            PlacementSource::SponsorLevel => "Sponsor {$this->target_n}",
            PlacementSource::DownlineLevel => "Downline {$this->target_n}",
            default => 'Direct sponsor',
        };
    }
}
