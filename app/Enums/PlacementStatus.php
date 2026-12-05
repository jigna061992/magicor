<?php

namespace App\Enums;

/**
 * Where a sent ID ended up.
 */
enum PlacementStatus: string
{
    case Placed = 'placed';     // sits on a position of the destination board
    case Waiting = 'waiting';   // the destination person or board is not there yet
    case Company = 'company';   // no sponsor can receive it: the amount went to the Company Account

    public function label(): string
    {
        return match ($this) {
            self::Placed => 'Placed',
            self::Waiting => 'Waiting',
            self::Company => 'Company Account',
        };
    }

    /** Colour of the badge, see components/fund-badge.blade.php. */
    public function tone(): string
    {
        return match ($this) {
            self::Placed => 'income',
            self::Waiting => 'pending',
            self::Company => 'company',
        };
    }
}
