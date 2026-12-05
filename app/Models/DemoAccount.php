<?php

namespace App\Models;

use App\Enums\DemoAccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An account of demo credits. NOT REAL USDT.
 */
class DemoAccount extends Model
{
    protected $fillable = ['code', 'type', 'user_id'];

    protected function casts(): array
    {
        return ['type' => DemoAccountType::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return match ($this->type) {
            DemoAccountType::Wallet => $this->user->name,
            DemoAccountType::Hold => "{$this->user->name} (held)",
            DemoAccountType::ActivationWallet => "{$this->user->name} (Activation Fund)",
            default => $this->type->label(),
        };
    }
}
