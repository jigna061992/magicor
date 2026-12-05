<?php

namespace App\Models;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * One movement of demo credits. Entries are only ever added, never changed or deleted.
 */
class DemoLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'idempotency_key', 'from_account_id', 'to_account_id', 'category', 'amount', 'source_user_id',
        'circle_id', 'circle_membership_id', 'circle_position_id', 'magic_table_position_id', 'description', 'created_at',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Ledger entries cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'category' => LedgerCategory::class,
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(DemoAccount::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(DemoAccount::class, 'to_account_id');
    }

    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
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

    public function tablePosition(): BelongsTo
    {
        return $this->belongsTo(MagicTablePosition::class, 'magic_table_position_id');
    }

    /** Set when this amount waits for a Sponsor N or Downline N. */
    public function waiting(): HasOne
    {
        return $this->hasOne(WaitingPlacement::class, 'ledger_entry_id');
    }

    /** Circle income that waited for an activated direct referral. */
    public function heldIncome(): HasOne
    {
        return $this->hasOne(CircleHeldIncome::class, 'ledger_entry_id');
    }

    /** The placement that brought this amount to its position. */
    public function placementEvent(): HasOne
    {
        return $this->hasOne(CirclePlacementEvent::class, 'destination_position_id', 'circle_position_id');
    }

    public function reference(): string
    {
        return 'DEMO-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->toAccount->type === DemoAccountType::HeldIncome => $this->heldIncome?->status === CircleHeldIncome::RELEASED ? 'Released' : 'On hold',
            $this->toAccount->type !== DemoAccountType::PendingRules => 'Completed',
            $this->waiting === null => 'Rule pending',
            $this->waiting->resolved_at !== null => 'Placed later',
            default => 'Waiting',
        };
    }

    /** Whose board or Magic Table this happened on. */
    public function ownerName(): string
    {
        return ($this->tablePosition ? $this->tablePosition->magicTable->user : ($this->membership?->user ?? $this->sourceUser))?->name ?? $this->fromAccount->label();
    }

    /** The member whose ID brought the amount, or the account it left. */
    public function senderLabel(): string
    {
        return $this->fromAccount->type->isPersonal() || ! $this->sourceUser || $this->fromAccount->type === DemoAccountType::ClubFund
            ? $this->fromAccount->label()
            : $this->sourceUser->name;
    }
}
