<?php

namespace App\Enums;

enum CircleEventType: string
{
    case Joined = 'joined';
    case PositionFilled = 'position_filled';
    case RulePending = 'rule_pending';
    case MagicTableTriggered = 'magic_table_triggered';
    case MagicTableFilled = 'magic_table_filled';
    case MagicTableCompleted = 'magic_table_completed';
    case RecycleStarted = 'recycle_started';
    case AutoUpgrade = 'auto_upgrade';
    case BoardCompleted = 'board_completed';
    case PlacementPending = 'placement_pending';
    case IdPlaced = 'id_placed';
    case PlatformCredit = 'platform_credit';

    public function label(): string
    {
        return match ($this) {
            self::IdPlaced => 'ID placed',
            self::PlatformCredit => 'Platform account',
            self::Joined => 'Joined',
            self::PositionFilled => 'Position filled',
            self::RulePending => 'Rule Pending',
            self::MagicTableTriggered => 'Magic Table opened',
            self::MagicTableFilled => 'Magic Table position',
            self::MagicTableCompleted => 'Magic Table completed',
            self::RecycleStarted => 'Recycle started',
            self::AutoUpgrade => 'Auto upgrade',
            self::BoardCompleted => 'Board completed',
            self::PlacementPending => 'Placement pending',
        };
    }

    /**
     * Name and tone for components/glow-icon.blade.php.
     *
     * @return array{string, string}
     */
    public function icon(): array
    {
        return match ($this) {
            self::Joined => ['user-plus', 'green'],
            self::IdPlaced => ['user', 'green'],
            self::RecycleStarted => ['repeat', 'green'],
            self::PositionFilled => ['circle', 'violet'],
            self::MagicTableTriggered, self::MagicTableFilled, self::MagicTableCompleted => ['table', 'gold'],
            self::AutoUpgrade => ['rocket', 'pink'],
            self::BoardCompleted => ['badge', 'gold'],
            self::PlatformCredit => ['bank', 'gold'],
            self::PlacementPending, self::RulePending => ['clock', 'pink'],
        };
    }
}
