<?php

namespace App\Enums;

/**
 * Has the member activated their ID with 5 demo USDT? Separate from users.is_active, which the admin controls.
 */
enum ActivationStatus: string
{
    case Pending = 'pending';
    case Active = 'active';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Activation',
            self::Active => 'Active',
        };
    }
}
