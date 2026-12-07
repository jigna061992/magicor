<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A filled seat of a Magic Table. Empty seats have no row.
 */
class MagicTablePosition extends Model
{
    protected $fillable = ['position_no', 'filled_by_user_id', 'filled_at'];

    protected function casts(): array
    {
        return ['position_no' => 'integer', 'filled_at' => 'datetime'];
    }

    public function magicTable(): BelongsTo
    {
        return $this->belongsTo(MagicTable::class, 'magic_table_id');
    }

    public function filledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filled_by_user_id');
    }

    /** Ledger entries of this seat: what the member paid in, and where the table sent it. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(DemoLedgerEntry::class, 'magic_table_position_id');
    }
}
