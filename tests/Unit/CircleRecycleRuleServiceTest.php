<?php

namespace Tests\Unit;

use App\Enums\PositionAction as A;
use App\Enums\PositionStatus;
use App\Services\Circle\CircleRecycleRuleService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every row here comes from Magicor_Simple_Report.pdf §3/§5 or Magicor_Flowcharts.pdf p.1–3.
 */
class CircleRecycleRuleServiceTest extends TestCase
{
    private function resolve(int $level, int $recycle, int $position, string $amount = '5.00')
    {
        return (new CircleRecycleRuleService)->resolve($level, $amount, $recycle, $position);
    }

    /**
     * @return array<string, array{int, int, A, ?string, ?int}>
     */
    public static function circleOneRules(): array
    {
        return [
            // First board (Flow p.1, Report §3)
            'board 0 pos 1: Magic Table 1 starts' => [0, 1, A::MagicTableStart, '5.00', null],
            'board 0 pos 2: returned 5 USDT' => [0, 2, A::ReturnedAmount, '5.00', null],
            'board 0 pos 3: Recycle 1 starts' => [0, 3, A::NextRecycle, null, null],
            // Recycle 1 (Report §5)
            'R1 pos 1: held for Circle 2' => [1, 1, A::HeldForUpgrade, '5.00', null],
            'R1 pos 2: Circle 2 starts' => [1, 2, A::StartNextCircle, '5.00', null],
            'R1 pos 3: Recycle 2 starts' => [1, 3, A::NextRecycle, null, null],
            // Recycles 2–5 (Report §5)
            'R2 pos 1: Club Fund' => [2, 1, A::ClubFund, '5.00', null],
            'R2 pos 2: Sponsor 1' => [2, 2, A::SponsorPlacement, null, 1],
            'R3 pos 1: income' => [3, 1, A::MemberIncome, '5.00', null],
            'R3 pos 2: Downline 1' => [3, 2, A::DownlinePlacement, null, 1],
            'R4 pos 1: Club Fund' => [4, 1, A::ClubFund, '5.00', null],
            'R4 pos 2: Sponsor 2' => [4, 2, A::SponsorPlacement, null, 2],
            'R5 pos 1: income' => [5, 1, A::MemberIncome, '5.00', null],
            'R5 pos 2: Downline 2' => [5, 2, A::DownlinePlacement, null, 2],
            'R5 pos 3: Recycle 6 starts' => [5, 3, A::NextRecycle, null, null],
            // Recycles 6–21 position 1 (Report §5)
            'R6 pos 1 (even): Club Fund' => [6, 1, A::ClubFund, '5.00', null],
            'R7 pos 1 (odd): income' => [7, 1, A::MemberIncome, '5.00', null],
            'R20 pos 1 (even): Club Fund' => [20, 1, A::ClubFund, '5.00', null],
            'R21 pos 1 (odd): income' => [21, 1, A::MemberIncome, '5.00', null],
            'R21 pos 3: next recycle' => [21, 3, A::NextRecycle, null, null],
            // Recycle 22 onwards (Report §5)
            'R22 pos 1: Club Fund' => [22, 1, A::ClubFund, '5.00', null],
            'R22 pos 2: income' => [22, 2, A::MemberIncome, '5.00', null],
            'R99 pos 2: income' => [99, 2, A::MemberIncome, '5.00', null],
            'R99 pos 3: next recycle' => [99, 3, A::NextRecycle, null, null],
        ];
    }

    #[DataProvider('circleOneRules')]
    public function test_circle_one_follows_the_documented_rules(int $recycle, int $position, A $action, ?string $amount, ?int $targetN): void
    {
        $outcome = $this->resolve(1, $recycle, $position);

        $this->assertSame(PositionStatus::Filled, $outcome->status);
        $this->assertSame($action, $outcome->action);
        $this->assertSame($amount, $outcome->amount);
        $this->assertSame($targetN, $outcome->targetN);
        $this->assertNotEmpty($outcome->ruleRef);
    }

    /** Poster p.10, every row. */
    public function test_recycles_6_to_21_alternate_sponsor_and_downline_3_to_10(): void
    {
        foreach ([6 => 3, 8 => 4, 10 => 5, 12 => 6, 14 => 7, 16 => 8, 18 => 9, 20 => 10] as $recycle => $n) {
            $sponsor = $this->resolve(1, $recycle, 2);
            $downline = $this->resolve(1, $recycle + 1, 2);

            $this->assertSame([A::SponsorPlacement, $n, null], [$sponsor->action, $sponsor->targetN, $sponsor->amount], "Recycle {$recycle}");
            $this->assertSame([A::DownlinePlacement, $n, null], [$downline->action, $downline->targetN, $downline->amount], 'Recycle '.($recycle + 1));
        }
    }

    /**
     * Client answer Q1 (2026-12-01): every circle follows the Circle 1 rules, with its own amount.
     */
    public function test_every_circle_follows_circle_one_rules_with_its_own_amount(): void
    {
        $amounts = [5, 10, 20, 40, 80, 160, 320, 640, 1280, 2560, 5120, 10240, 20480, 40960, 81920];

        foreach (range(1, 15) as $level) {
            $amount = number_format($amounts[$level - 1], 2, '.', '');
            $label = number_format($amounts[$level - 1]).' USDT';

            foreach ([
                [0, 1, A::MagicTableStart, $amount],
                [0, 2, A::ReturnedAmount, $amount],
                [0, 3, A::NextRecycle, null],
                [1, 3, A::NextRecycle, null],
                [2, 1, A::ClubFund, $amount],
                [2, 2, A::SponsorPlacement, null],
                [3, 1, A::MemberIncome, $amount],
                [3, 2, A::DownlinePlacement, null],
                [7, 1, A::MemberIncome, $amount],
                [22, 1, A::ClubFund, $amount],
                [22, 2, A::MemberIncome, $amount],
            ] as [$recycle, $position, $action, $expected]) {
                $outcome = $this->resolve($level, $recycle, $position, $amount);
                $this->assertSame($action, $outcome->action, "Circle {$level} R{$recycle} pos {$position}");
                $this->assertSame($expected, $outcome->amount, "Circle {$level} R{$recycle} pos {$position} amount");
            }

            $this->assertSame("Magic Table {$level} starts", $this->resolve($level, 0, 1, $amount)->description);
            $this->assertSame("Returned amount: {$label}", $this->resolve($level, 0, 2, $amount)->description);
            $this->assertSame(5, $this->resolve($level, 10, 2, $amount)->targetN, "Circle {$level} R10 pos 2");
        }
    }

    public function test_recycle_one_upgrades_each_circle_to_the_next_one(): void
    {
        $this->assertSame('Circle 3 starts with 20 USDT (10 USDT held + 10 USDT)', $this->resolve(2, 1, 2, '10.00')->description);
        $this->assertSame('Held for Circle 3', $this->resolve(2, 1, 1, '10.00')->description);
        $this->assertSame('Circle 15 starts with 81,920 USDT (40,960 USDT held + 40,960 USDT)', $this->resolve(14, 1, 2, '40960.00')->description);

        foreach (range(1, 14) as $level) {
            $this->assertSame(A::StartNextCircle, $this->resolve($level, 1, 2)->action, "Circle {$level}");
        }
    }

    public function test_circle_fifteen_cannot_upgrade_and_pays_its_owner(): void
    {
        foreach ([1, 2] as $position) {
            $outcome = $this->resolve(15, 1, $position, '81920.00');
            $this->assertSame([A::MemberIncome, '81920.00', 'Your income: 81,920 USDT', false], [$outcome->action, $outcome->amount, $outcome->description, $outcome->isPending()]);
        }
        $this->assertSame(A::HeldForUpgrade, $this->resolve(14, 1, 1, '40960.00')->action);
        $this->assertSame(A::NextRecycle, $this->resolve(15, 1, 3, '81920.00')->action);

        foreach ([0, 1, 2, 5, 30] as $recycle) {
            foreach ([1, 2, 3] as $position) {
                $this->assertNotSame(A::StartNextCircle, $this->resolve(15, $recycle, $position, '81920.00')->action);
            }
        }
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->resolve(16, 0, 1);
    }

    public function test_invalid_position_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->resolve(1, 0, 4);
    }
}
