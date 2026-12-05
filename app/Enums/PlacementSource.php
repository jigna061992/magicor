<?php

namespace App\Enums;

/**
 * Why an ID landed in someone's circle position.
 */
enum PlacementSource: string
{
    case DirectReferral = 'direct_referral';     // a new member joined with this sponsor's code
    case SponsorRecycle = 'sponsor_recycle';     // position 3 of the member's board → direct sponsor (Q7: every board)
    case SponsorLevel = 'sponsor_level';         // recycle position 2 → Sponsor N (Report §5, Q3)

    case DownlineLevel = 'downline_level';       // recycle position 2 → Downline N (see SponsorResolver)
    case UpgradeEntry = 'upgrade_entry';         // a new circle started → direct sponsor's board in that circle (Brief §4)

    public function label(): string
    {
        return match ($this) {
            self::DirectReferral => 'Direct referral',
            self::SponsorRecycle => 'Recycled ID',
            self::SponsorLevel => 'Sponsor placement',
            self::DownlineLevel => 'Downline placement',
            self::UpgradeEntry => 'Circle upgrade',
        };
    }
}
