<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\DemoLedgerEntry;
use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Models\User;
use App\Models\ValueBackBonusPayout;
use App\Services\Incentive\ClubFundService;
use App\Services\Incentive\DirectReferralIncentiveService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

/**
 * The five shares together.
 */
class ClubFundTest extends TestCase
{
    use RefreshDatabase;

    private User $sponsor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2026-12-20 06:00:00');
        $this->sponsor = $this->member();
        $this->member($this->sponsor);
    }

    private function member(?User $sponsor = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['sponsor_id' => $sponsor?->id, 'activation_status' => 'active', 'activated_at' => '2026-12-01 10:00:00'])->save();

        return $user;
    }

    private function fund(string $amount, string $at = '2026-12-10 08:00:00'): void
    {
        $wallets = app(DemoWalletService::class);
        $wallets->transfer('test:'.uniqid('', true), $wallets->system(DemoAccountType::Issuer), $wallets->system(DemoAccountType::ClubFund),
            LedgerCategory::ClubFund, $amount, null, null, $this->sponsor, 'test', Carbon::parse($at));
    }

    private function overview(): array
    {
        return app(ClubFundService::class)->overview();
    }

    private function assertAddsUp(): void
    {
        $club = $this->overview();
        $kept = array_sum(array_column($club['rows'], 'kept'));
        $this->assertEqualsWithDelta((float) $club['collected'], (float) $club['paid'] + $kept + (float) $club['free'], 0.001);
        $this->assertEqualsWithDelta((float) $club['paid'], array_sum(array_column($club['rows'], 'paid')), 0.001);
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_the_five_shares_are_the_whole_fund(): void
    {
        $this->fund('200.00');
        $club = $this->overview();
        $this->assertEquals(100, array_sum(array_column($club['rows'], 'percent')));
        $this->assertSame(['value_back' => '10.00', 'referral' => '100.00', 'royalty' => '40.00', 'salary' => '40.00', 'company' => '10.00'], array_map(fn ($row) => $row['kept'], $club['rows']));
        $this->assertSame(['200.00', '0.00', '0.00'], [$club['collected'], $club['paid'], $club['free']]);
    }

    public function test_one_click_distributes_everything_that_is_due_and_nothing_twice(): void
    {
        $this->fund('200.00');
        $service = app(ClubFundService::class);
        $result = $service->distributeDue();
        // 10 Value Back, 20 of the referral pool (tier 1 only), 10 company. Royalty and Salary: nobody yet.
        $this->assertSame(['40.00', 5, [], []], [$result['paid'], count($result['done']), $result['skipped'], $result['failed']]);
        $this->assertSame(['value_back' => '0.00', 'referral' => '80.00', 'royalty' => '40.00', 'salary' => '40.00', 'company' => '0.00'], array_map(fn ($row) => $row['kept'], $this->overview()['rows']));
        $this->assertAddsUp();

        $entries = DemoLedgerEntry::count();
        $again = $service->distributeDue();
        $this->assertSame(['0.00', [], 5, $entries], [$again['paid'], $again['done'], count($again['skipped']), DemoLedgerEntry::count()]);

        Carbon::setTestNow('2026-12-21 06:00:00');
        $this->fund('33.33', '2026-12-20 08:00:00');
        $service->distributeDue();
        $this->assertAddsUp();
    }

    /** Client 2026-12-07: 500 came in, the admin distributes 400; the other 100 waits for the next run. */
    public function test_the_admin_can_distribute_less_than_the_new_money(): void
    {
        $this->fund('500.00');
        $result = app(ClubFundService::class)->distributeDue('400.00');

        // On 400: Value Back 5% = 20, referral tier 1 10% of 200 = 40 but at most 25, company 5% = 20
        $this->assertSame(['65.00', 5], [$result['paid'], count($result['done'])]);
        $run = \App\Models\ValueBackBonusRun::sole();
        $this->assertSame(['400.00', '500.00'], [$run->inflow_amount, $run->available_amount]);
        $this->assertSame(['5.00', '5.00'], [$this->overview()['rows']['value_back']['kept'], $this->overview()['rows']['company']['kept']]);
        $this->assertAddsUp();

        // The next run without an amount counts the 100 that waited
        Carbon::setTestNow('2026-12-21 06:00:00');
        app(ClubFundService::class)->distributeDue();
        $next = \App\Models\CompanyShareRun::orderByDesc('id')->first();
        $this->assertSame(['100.00', null], [$next->inflow_amount, $next->available_amount]);
        $this->assertEqualsWithDelta(25.0, (float) DemoLedgerEntry::where('category', LedgerCategory::CompanyShare)->sum('amount'), 0.001);   // 20 + 5
        $this->assertAddsUp();
    }

    public function test_an_amount_larger_than_the_new_money_distributes_all_of_it(): void
    {
        $this->fund('200.00');
        app(ClubFundService::class)->distributeDue('900.00');
        $run = \App\Models\CompanyShareRun::sole();
        $this->assertSame(['200.00', '200.00'], [$run->inflow_amount, $run->available_amount]);
        $this->assertAddsUp();
    }

    public function test_the_amount_form(): void
    {
        $this->fund('500.00');
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/funds/club')->assertOk()
            ->assertSee('Amount to distribute (demo USDT)')->assertSee('Next run counts')->assertSee('500.00');

        foreach (['abc', '0', '-5', '10.123'] as $wrong) {
            $this->from('/admin/funds/club')->post('/admin/funds/club/distribute', ['amount' => $wrong])->assertSessionHasErrors('amount');
        }
        $this->assertSame(0, \App\Models\CompanyShareRun::count());

        $this->post('/admin/funds/club/distribute', ['amount' => '400'])->assertSessionHas('success');
        $run = \App\Models\DirectReferralIncentiveRun::sole();
        $this->assertSame('400.00', $run->inflow_amount);
        $this->get(route('admin.referral-incentive.show', $run))->assertOk()
            ->assertSee('Amount set by the admin: 400.00 of 500.00 demo USDT new Club Fund money was counted. The other 100.00 stays in the Club Fund for the next run.');
        $this->get(route('admin.value-back.show', \App\Models\ValueBackBonusRun::sole()))->assertOk()->assertSee('Amount set by the admin');
        $this->get(route('admin.royalty.show', \App\Models\RoyaltyRun::sole()))->assertOk()->assertSee('Amount set by the admin');
    }

    public function test_one_share_that_fails_does_not_stop_the_others(): void
    {
        $this->fund('200.00');
        ValueBackBonusPayout::creating(fn () => throw new RuntimeException('broken'));
        $result = app(ClubFundService::class)->distributeDue();
        $this->assertSame([['Value Back Bonus'], 4, '30.00'], [$result['failed'], count($result['done']), $result['paid']]);
        $this->assertSame('10.00', $this->overview()['rows']['value_back']['kept']);
        $this->assertAddsUp();
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/funds/club')->assertOk()->assertSee('Failed');
    }

    public function test_money_without_a_share_is_shown_as_free(): void
    {
        $settings = new Setting(['carry_forward_unpaid' => false]);
        $settings->save();
        $this->fund('100.00');
        app(DirectReferralIncentiveService::class)->distribute();
        $this->assertSame(['0.00', '40.00'], [$this->overview()['rows']['referral']['kept'], $this->overview()['free']]);
        $this->assertAddsUp();
    }

    public function test_pages(): void
    {
        $this->fund('200.00');
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/admin/funds/club')->assertOk()->assertSee('Never')->assertSee('Distribute everything due');
        $this->post('/admin/funds/club/distribute')->assertRedirect()->assertSessionHas('success');
        $this->followingRedirects()->from('/admin/funds/club')->post('/admin/funds/club/distribute')->assertOk()->assertSee('Nothing is due');
        $this->get('/admin/funds/club')->assertOk()->assertSee('19 Dec 2026');
        $this->get("/admin/users/{$this->sponsor->id}/club-fund")->assertOk()->assertSee('25.00')->assertDontSee(route('royalty.index'));

        $this->actingAs($this->sponsor)->get('/funds/club')->assertOk()->assertSee('25.00')->assertSee(route('royalty.index'))->assertSee('Not guaranteed');
        $this->post('/admin/funds/club/distribute')->assertForbidden();
    }
}
