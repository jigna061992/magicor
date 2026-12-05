<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
