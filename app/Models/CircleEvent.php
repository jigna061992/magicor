<?php

namespace App\Models;

use App\Enums\CircleEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CircleEvent extends Model
{
    public const UPDATED_AT = null;

    /** Length of the `description` column (VARCHAR 255). */
    public const DESCRIPTION_MAX = 255;

    protected $fillable = [
        'user_id', 'circle_membership_id', 'circle_position_id',
        'type', 'description', 'amount', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => CircleEventType::class,
            'amount' => 'decimal:2',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CircleMembership::class, 'circle_membership_id');
    }
}
