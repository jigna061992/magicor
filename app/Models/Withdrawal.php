<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A demo withdrawal from a member's main wallet. Written only by WithdrawalService. SIMULATION ONLY: nothing is sent.
 */
class Withdrawal extends Model
{
    protected $fillable = ['user_id', 'amount', 'club_share', 'company_fee', 'activation_share', 'net_amount', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'club_share' => 'decimal:2', 'company_fee' => 'decimal:2', 'activation_share' => 'decimal:2', 'net_amount' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WithdrawalItem::class);
    }

    public function reference(): string
    {
        return 'WD-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
