<?php

namespace App\Services\Circle;

use App\Models\CirclePosition;

/**
 * A filled position plus the placements it triggers (recycled IDs, Sponsor N seats).
 */
final class FillResult
{
    /**
     * @param  list<PendingPlacement>  $followUps
     */
    public function __construct(
        public readonly CirclePosition $position,
        public readonly array $followUps = [],
    ) {
    }
}
