<?php

namespace App\Enums;

/** How a circle board was started. Higher circles are never bought: only AutoUpgrade. */
enum MembershipSource: string
{
    case Join = 'join';
    case AutoUpgrade = 'auto_upgrade';
    case Recycle = 'recycle';

    public function label(): string
    {
        return match ($this) {
            self::Join => 'Joined (simulation)',
            self::AutoUpgrade => 'Automatic upgrade',
            self::Recycle => 'Recycle',
        };
    }
}
