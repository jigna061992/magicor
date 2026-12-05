<?php

namespace App\Services\Circle;

use App\Enums\PositionAction as A;
use App\Models\Circle;
use InvalidArgumentException;

/**
 * Maps (circle level, recycle number, position) to the documented outcome.
 * The rules themselves, with their sources, are in config/magicor_recycle.php.
 */
class CircleRecycleRuleService
{
    /**
     * The three actions of a recycle (0 = the first board), as written in the config.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function getRecycleRule(int $recycleNo): array
    {
        if ($recycleNo < 0) {
            throw new InvalidArgumentException("Invalid recycle {$recycleNo}.");
        }

        return config('magicor_recycle.boards')[$recycleNo] ?? config('magicor_recycle.forever');
    }

    public function getPositionOneAction(int $recycleNo): A
    {
        return $this->action($recycleNo, 1)[0];
    }

    public function getPositionTwoAction(int $recycleNo): A
    {
        return $this->action($recycleNo, 2)[0];
    }

    public function getPositionThreeAction(int $recycleNo): A
    {
        return $this->action($recycleNo, 3)[0];
    }

    /** N of "Sponsor N" on position 2, or null when this recycle sends no ID to a sponsor there. */
    public function getSponsorDestination(int $recycleNo): ?int
    {
        [$action, $n] = $this->action($recycleNo, 2);

        return $action === A::SponsorPlacement ? $n : null;
    }

    /** N of "Downline N" on position 2, or null. */
    public function getDownlineDestination(int $recycleNo): ?int
    {
        [$action, $n] = $this->action($recycleNo, 2);

        return $action === A::DownlinePlacement ? $n : null;
    }

    public function getNextRecycleNumber(int $recycleNo): int
    {
        return $recycleNo + 1;
    }

    /** From Recycle 22 one rule repeats without end. */
    public function isUnlimitedRecycle(int $recycleNo): bool
    {
        return ! isset(config('magicor_recycle.boards')[$recycleNo]);
    }

    /**
     * @return array{0: A, 1: ?int} action and the N of Sponsor N or Downline N
     */
    private function action(int $recycleNo, int $positionNo): array
    {
        [$name, $n] = array_pad(explode(':', $this->getRecycleRule($recycleNo)[$positionNo - 1]), 2, null);

        return [A::from($name), $n === null ? null : (int) $n];
    }

    public function resolve(int $level, string $amount, int $recycleNo, int $positionNo): PositionOutcome
    {
        if ($level < Circle::FIRST_LEVEL || $level > Circle::LAST_LEVEL || $recycleNo < 0 || $positionNo < 1 || $positionNo > 3) {
            throw new InvalidArgumentException("Invalid circle position: level {$level}, recycle {$recycleNo}, position {$positionNo}.");
        }

        [$action, $n] = $this->action($recycleNo, $positionNo);

        if ($level === Circle::LAST_LEVEL && in_array($action, [A::HeldForUpgrade, A::StartNextCircle], true)) {
            // Upgrades end here: there is no Circle 16, so both amounts are the owner's income (client 2026-12-04).
            return PositionOutcome::confirmed(A::MemberIncome, $this->describe(A::MemberIncome, $level, (float) $amount, $recycleNo, null), $amount, 'Client 2026-12-04');
        }

        $sources = config('magicor_recycle.sources');
        $source = $sources[$recycleNo] ?? $sources[$this->isUnlimitedRecycle($recycleNo) ? 'forever' : 'table'];
        $sendsIdOn = in_array($action, [A::NextRecycle, A::SponsorPlacement, A::DownlinePlacement], true);

        return PositionOutcome::confirmed(
            $action,
            $this->describe($action, $level, (float) $amount, $recycleNo, $n),
            $sendsIdOn ? null : $amount,   // the amount travels with the ID to its new seat
            $level === Circle::FIRST_LEVEL ? $source : $source.' + Client Q1',
            $n,
        );
    }

    private function describe(A $action, int $level, float $amount, int $recycleNo, ?int $n): string
    {
        $usdt = number_format($amount).' USDT';
        $double = number_format($amount * 2).' USDT';
        $next = $level + 1;

        return match ($action) {
            A::MagicTableStart => "Magic Table {$level} starts",
            A::ReturnedAmount => "Returned amount: {$usdt}",
            A::NextRecycle => 'Recycle '.$this->getNextRecycleNumber($recycleNo).' starts',
            A::HeldForUpgrade => "Held for Circle {$next}",
            A::StartNextCircle => "Circle {$next} starts with {$double} ({$usdt} held + {$usdt})",
            A::ClubFund => 'Club Fund',
            A::MemberIncome => "Your income: {$usdt}",
            A::SponsorPlacement => "ID goes to Sponsor {$n}'s board ".$this->sponsorLabel($n),
            A::DownlinePlacement => "ID goes to Downline {$n}'s board ".($n === 1 ? '(first member under you)' : "({$n} levels down)"),
            A::RulePending => 'Rule pending',
        };
    }

    /**
     * Client answer Q3: Sponsor 1 = direct sponsor (the referrer), Sponsor 2 = sponsor's sponsor, Sponsor N = N levels up.
     */
    private function sponsorLabel(int $n): string
    {
        return match ($n) {
            1 => '(direct sponsor)',
            2 => "(sponsor's sponsor)",
            default => "({$n} levels up)",
        };
    }
}
