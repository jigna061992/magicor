<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Demo credits from the admin to a member's Activation Fund: a member's request, or a transfer the admin made directly.
 * Written only by FundTransferService. SIMULATION ONLY.
 */
class FundRequest extends Model
{
    public const SOURCE_REQUEST = 'request';

    public const SOURCE_ADMIN = 'admin';

    protected $fillable = ['user_id', 'source', 'requested_amount', 'amount', 'note', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason'];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reference(): string
    {
        return 'FND-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function isFromAdmin(): bool
    {
        return $this->source === self::SOURCE_ADMIN;
    }
}
