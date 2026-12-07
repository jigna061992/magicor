<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The part of one withdrawal that was taken from one income source. Written only by WithdrawalService.
 */
class WithdrawalItem extends Model
{
    protected $fillable = ['withdrawal_id', 'source', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }
}
