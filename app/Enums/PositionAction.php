<?php

namespace App\Enums;

/**
 * What happens when a circle position is filled (source: Simple Report §3/§5, Flowcharts p.1–3).
 */
enum PositionAction: string
{
    case MagicTableStart = 'magic_table_start';     // a Magic Table starts
    case ReturnedAmount = 'returned_amount';        // "You get your 5 USDT back"
    case NextRecycle = 'next_recycle';              // next recycle board starts
    case HeldForUpgrade = 'held_for_upgrade';       // Recycle 1, position 1
    case StartNextCircle = 'start_next_circle';     // Recycle 1, position 2 (auto upgrade)
    case ClubFund = 'club_fund';
    case MemberIncome = 'member_income';
    case SponsorPlacement = 'sponsor_placement';    // ID goes to Sponsor N's board
    case DownlinePlacement = 'downline_placement';  // ID goes to Downline N's board
    case RulePending = 'rule_pending';              // not defined in the source documents

    /** Colour of the badge, see components/fund-badge.blade.php. */
    public function tone(): string
    {
        return match ($this) {
            self::ReturnedAmount, self::MemberIncome => 'income',
            self::ClubFund => 'club',
            self::HeldForUpgrade, self::StartNextCircle => 'hold',
            self::MagicTableStart => 'table',
            self::RulePending => 'pending',
            self::SponsorPlacement, self::DownlinePlacement, self::NextRecycle => 'move',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::MagicTableStart => 'Magic Table starts',
            self::ReturnedAmount => 'Returned amount',
            self::NextRecycle => 'Next recycle',
            self::HeldForUpgrade => 'Held for upgrade',
            self::StartNextCircle => 'Next circle starts',
            self::ClubFund => 'Club Fund',
            self::MemberIncome => 'Member income',
            self::SponsorPlacement => 'Sponsor board',
            self::DownlinePlacement => 'Downline board',
            self::RulePending => 'Rule Pending',
        };
    }
}
