<?php

namespace Tests\Feature\Admin;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Livewire\Admin\DashboardCharts;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Admin\DashboardChartService;
use App\Services\Wallet\DemoWalletService;
use App\Support\ChartPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
    }

    private function credit(User $member, LedgerCategory $category, float $amount, string $date): void
    {
        $wallets = app(DemoWalletService::class);
        $entry = new DemoLedgerEntry([
            'from_account_id' => $wallets->system(DemoAccountType::ClubFund)->id, 'to_account_id' => $wallets->wallet($member)->id,
            'category' => $category, 'amount' => $amount, 'description' => 'Test', 'idempotency_key' => uniqid('test-', true),
        ]);
        $entry->created_at = $date;
        $entry->save();
    }

    public function test_growth_counts_members_day_by_day_without_admins_and_deleted_members(): void
    {
        User::factory()->superAdmin()->create();
        User::factory()->count(2)->create(['created_at' => '2026-10-01 08:00:00']);
        User::factory()->count(3)->create(['created_at' => '2026-12-18 08:00:00']);
        User::factory()->create(['created_at' => '2026-12-19 08:00:00'])->forceFill(['deleted_at' => now()])->save();

        $growth = app(DashboardChartService::class)->joiningGrowth(7);

        $this->assertCount(7, $growth);
        $this->assertSame(['2026-12-14', '2026-12-20'], [$growth[0]['date'], $growth[6]['date']]);
        $this->assertSame([2, 2, 2, 2, 5, 5, 5], array_column($growth, 'total'));
        $this->assertSame([0, 0, 0, 0, 3, 0, 0], array_column($growth, 'new'));
    }

    public function test_income_is_divided_into_the_six_incomes_of_the_period(): void
    {
        $member = User::factory()->create();
        $this->credit($member, LedgerCategory::CircleIncome, 30, '2026-11-10 08:00:00');
        $this->credit($member, LedgerCategory::ReturnedAmount, 15, '2026-12-10 08:00:00');
        $this->credit($member, LedgerCategory::Royalty, 5, '2026-12-11 08:00:00');
        $this->credit($member, LedgerCategory::DemoCredit, 100, '2026-12-11 08:00:00');   // given, not income

        $charts = app(DashboardChartService::class);
        $this->assertSame([45.0, 0.0, 0.0, 0.0, 5.0, 0.0], array_column($charts->incomeDistribution(false)['rows'], 'amount'));
        $this->assertSame([75.0, 0.0, 0.0, 0.0, 25.0, 0.0], array_column($charts->incomeDistribution(true)['rows'], 'percent'));
        $this->assertSame(50.0, $charts->cards()['payout']['value']);
        $this->assertSame(0.0, $charts->cards()['payout']['week']);   // the last payment is nine days old
    }

    public function test_dashboard_and_guide_open_without_any_data(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/dashboard')->assertOk()->assertSee('Joining Growth')->assertSee('No demo income in this period yet.')->assertDontSee('Earn Forever');
        $this->get('/guide')->assertOk()->assertSee('163,835')->assertSee('not guaranteed income');
    }

    public function test_periods_can_be_changed_and_unknown_ones_fall_back(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(DashboardCharts::class)
            ->set('days', '7')->assertSet('days', '7')->assertViewHas('growth', fn (array $growth) => count($growth) === 7)
            ->set('days', '99999')->assertSet('days', '30')
            ->set('income', 'month')->set('activity', 'all')->assertOk();
    }

    public function test_members_read_the_guide_but_cannot_use_the_admin_charts(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(DashboardCharts::class)->assertForbidden();
        $this->get('/guide')->assertOk();
        $this->get('/dashboard')->assertOk()->assertSee('Read Project Guide')->assertDontSee('Earn Forever');

        auth()->logout();
        $this->get('/guide')->assertRedirect('/login');
    }

    public function test_axis_ends_on_a_round_number_above_the_highest_value(): void
    {
        foreach ([0 => 4, 4 => 4, 38 => 40, 100 => 100, 101 => 200, 950 => 1000, 12548 => 20000] as $highest => $max) {
            $this->assertSame($max, ChartPath::axisMax($highest));
        }
    }
}
