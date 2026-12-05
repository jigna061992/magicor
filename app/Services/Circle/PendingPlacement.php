<?php

namespace App\Services\Circle;

use App\Enums\PlacementSource;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;

/**
 * "Put this member's ID into the board of their Sponsor N or Downline N, in circle level L."
 * Produced by a filled position, carried out by CirclePlacementService.
 */
final class PendingPlacement
{
    public function __construct(
        public readonly User $member,
        public readonly int $level,
        public readonly int $targetN,                   // Sponsor N (1 = direct sponsor, client answer Q3) or Downline N
        public readonly PlacementSource $source,
        public readonly CircleMembership $origin,       // the member's board that triggered this
        public readonly ?CirclePosition $trigger = null, // the filled position, or null when the member just entered this circle
    ) {
    }
}
