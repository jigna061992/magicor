<?php

namespace App\Enums;

enum PositionStatus: string
{
    case Available = 'available';
    case Filled = 'filled';
    case RulePending = 'rule_pending';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Filled => 'Filled',
            self::RulePending => 'Rule Pending',
        };
    }

    /** Tailwind classes for the status chip. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Available => 'bg-white/10 text-mist-200 ring-white/10',
            self::Filled => 'bg-night-950/45 text-emerald-300 ring-emerald-400/40',
            self::RulePending => 'bg-night-950/45 text-amber-300 ring-amber-400/40',
        };
    }
}
