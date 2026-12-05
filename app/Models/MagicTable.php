<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One member's Magic Table of one level. SIMULATION ONLY.
 */
class MagicTable extends Model
{
    public const POSITIONS = 3;

    protected $fillable = ['user_id', 'circle_id', 'circle_position_id', 'status', 'opened_at', 'completed_at'];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'opened_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Level and amount: Table N equals Circle N. */
    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    /** The circle position whose filling started this table. */
    public function trigger(): BelongsTo
    {
        return $this->belongsTo(CirclePosition::class, 'circle_position_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(MagicTablePosition::class)->orderBy('position_no');
    }

    public function isActive(): bool
    {
        return $this->status === MembershipStatus::Active;
    }
}
