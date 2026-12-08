<?php

namespace App\Services\Circle;

use App\Enums\PlacementSource;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;

/**
 * Put this member's ID into the board of a Sponsor N or Downline N, in circle level L.
 *
 * member = the ID that moves: the member who filled the position that sent it on (Position 2 / 3 of a board).
 * anchor = whose line Sponsor N / Downline N is counted from: the board owner. The owner's own ID never moves;
 *          for a join or an upgrade entry the owner and the moving ID are the same member (anchor defaults to member).
 * Produced by a filled position, carried out by CirclePlacementService.
 */
final class PendingPlacement
{
    public readonly User $anchor;

    public function __construct(
        public readonly User $member,
        public readonly int $level,
        public readonly int $targetN,                   // Sponsor N (1 = direct sponsor, client answer Q3) or Downline N
        public readonly PlacementSource $source,
        public readonly CircleMembership $origin,       // the member's board that triggered this
        public readonly ?CirclePosition $trigger = null, // the filled position, or null when the member just entered this circle
        ?User $anchor = null,                            // board owner whose Sponsor N / Downline N counts; default: the member
    ) {
        $this->anchor = $anchor ?? $member;
    }
}