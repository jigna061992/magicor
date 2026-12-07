<?php

namespace Tests\Unit;

use App\Services\Wallet\WithdrawalService;
use PHPUnit\Framework\TestCase;

class WithdrawalSplitTest extends TestCase
{
    private function split(string $amount, string $club = '50'): array
    {
        $service = (new \ReflectionClass(WithdrawalService::class))->newInstanceWithoutConstructor();

        return $service->split($amount, $club);
    }

    public function test_one_thousand_goes_50_percent_to_club_and_then_5_10_85_of_the_rest(): void
    {
        $this->assertSame(
            ['amount' => '1000.00', 'club_share' => '500.00', 'company_fee' => '25.00', 'activation_share' => '50.00', 'net_amount' => '425.00'],
            $this->split('1000'),
        );
    }

    public function test_fifteen_usdt_of_circle_and_table_income(): void
    {
        $this->assertSame(
            ['amount' => '15.00', 'club_share' => '7.50', 'company_fee' => '0.38', 'activation_share' => '0.75', 'net_amount' => '6.37'],
            $this->split('15'),
        );
    }

    public function test_a_bonus_with_no_club_share_only_pays_5_10_85(): void
    {
        $this->assertSame(
            ['amount' => '100.00', 'club_share' => '0.00', 'company_fee' => '5.00', 'activation_share' => '10.00', 'net_amount' => '85.00'],
            $this->split('100', '0'),
        );
    }

    public function test_parts_always_add_up_to_the_amount(): void
    {
        foreach (['0.01', '0.03', '7.77', '123.45', '999.99'] as $amount) {
            $p = $this->split($amount);

            $this->assertSame($p['amount'], bcadd(bcadd($p['club_share'], $p['company_fee'], 2), bcadd($p['activation_share'], $p['net_amount'], 2), 2), $amount);
        }
    }
}
