<?php

namespace App\Enums;

/**
 * A run is one database transaction, so nobody can ever see a half finished one.
 */
enum IncentiveRunStatus: string
{
    case Completed = 'completed';
    case Failed = 'failed';   // nothing was paid; the date can be run again

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Colour of the badge, see components/fund-badge.blade.php. */
    public function tone(): string
    {
        return $this === self::Completed ? 'income' : 'pending';
    }
}
