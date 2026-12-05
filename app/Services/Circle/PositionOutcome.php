<?php

namespace App\Services\Circle;

use App\Enums\PositionAction;
use App\Enums\PositionStatus;

/**
 * Result of resolving what a filled position does. Immutable value object.
 */
final class PositionOutcome
{
    public function __construct(
        public readonly PositionStatus $status,
        public readonly PositionAction $action,
        public readonly string $description,
        public readonly ?string $amount,
        public readonly string $ruleRef,
        public readonly ?int $targetN = null,
    ) {
    }

    public static function confirmed(PositionAction $action, string $description, ?string $amount, string $ruleRef, ?int $targetN = null): self
    {
        return new self(PositionStatus::Filled, $action, $description, $amount, $ruleRef, $targetN);
    }

    public static function pending(string $description, string $ruleRef): self
    {
        return new self(PositionStatus::RulePending, PositionAction::RulePending, $description, null, $ruleRef);
    }

    public function isPending(): bool
    {
        return $this->status === PositionStatus::RulePending;
    }
}
