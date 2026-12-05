<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RoyaltyPayout extends Model
{
    protected $fillable = ['run_id', 'user_id', 'ledger_entry_id', 'royalty_no', 'share_amount', 'paid_amount', 'cap_remaining_after'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Payouts cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Payouts cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['share_amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'cap_remaining_after' => 'decimal:2'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(RoyaltyRun::class, 'run_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
