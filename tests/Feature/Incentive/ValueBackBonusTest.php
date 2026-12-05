<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\IncentiveRunStatus;
use App\Enums\LedgerCategory;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Models\ValueBackBonusPayout as Payout;
use App\Models\ValueBackBonusRun as Run;
use App\Services\Incentive\DirectReferralIncentiveService;
use App\Services\Incentive\ValueBackBonusService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class ValueBackBonusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2026-12-20 06:00:00');   // 11:30 in India; yesterday ended 2026-12-19 18:30 UTC
    }

    private function service(): ValueBackBonusService
    {
        return app(ValueBackBonusService::class);
    }

    private function member(array $with = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($with + ['activation_status' => 'active', 'activated_at' => '2026-12-01 10:00:00'])->save();

        return $user;
    }

    private function fund(string $amount, string $at = '2026-12-19 08:00:00'): void
    {
        $wallets = app(DemoWalletService::class);
        $wallets->transfer('test:'.uniqid('', true), $wallets->system(DemoAccountType::Issuer), $wallets->system(DemoAccountType::ClubFund),
            LedgerCategory::ClubFund, $amount, null, null, User::firstOrFail(), 'test', Carbon::parse($at));
    }

    private function balance(User|DemoAccountType $of): string
    {
        $wallets = app(DemoWalletService::class);

        // A member: what they received, before 5% Company and 10% Activation Fund (client 2026-12-05)
        return number_format($of instanceof User ? $wallets->summary($of)['received'] : $wallets->balance($wallets->system($of)), 2, '.', '');
    }

    public function test_every_active_member_gets_an_equal_share_without_any_referral(): void
    {
        $members = [$this->member(), $this->member(), $this->member(['role' => 'root'])];
        $this->member(['activation_status' => 'pending', 'activated_at' => null]);
        $this->member(['is_active' => false]);
        $this->member(['is_active' => false, 'deleted_at' => now()]);
        User::factory()->superAdmin()->create()->forceFill(['activation_status' => 'active', 'activated_at' => '2026-12-01'])->save();
        $this->fund('100.00');

        $run = $this->service()->distribute();
        $this->assertSame(['100.00', '5.00', 3, '4.98', '0.02'], [$run->inflow_amount, $run->pool, $run->eligible, $run->paid_total, $run->unpaid_total]);
        $this->assertSame(['1.66', '1.66', '1.66'], array_map($this->balance(...), $members));
        $this->assertSame('95.02', $this->balance(DemoAccountType::ClubFund));
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_it_starts_when_ten_full_days_are_over(): void
    {
        $early = $this->member(['activated_at' => '2026-12-09 18:29:59']);   // ten days are over one second before the day ends
        $late = $this->member(['activated_at' => '2026-12-09 18:30:00']);
        $this->fund('100.00');
        $this->service()->distribute();
        $this->assertSame([$early->id], Payout::pluck('user_id')->all());

        Carbon::setTestNow('2026-12-21 06:00:00');
        $this->fund('100.00', '2026-12-20 08:00:00');
        $this->service()->distribute();
        $this->assertSame('2.50', $this->balance($late));
    }

    public function test_money_waits_while_nobody_is_entitled(): void
    {
        $member = $this->member(['activated_at' => '2026-12-10 10:00:00']);
        $this->fund('30.00');
        $first = $this->service()->distribute();
        $this->assertSame([0, '1.50', '0.00', '1.50'], [$first->eligible, $first->pool, $first->paid_total, $first->unpaid_total]);

        Carbon::setTestNow('2026-12-21 06:00:00');
        $next = $this->service()->distribute();
        $this->assertSame(['0.00', '1.50', '1.50', '1.50'], [$next->inflow_amount, $next->carried, $next->paid_total, $this->balance($member)]);
    }

    public function test_ten_is_the_lifetime_maximum(): void
    {
        $member = $this->member();
        $this->fund('160.00');
        $this->service()->distribute();
        $this->assertSame('8.00', $this->balance($member));

        Carbon::setTestNow('2026-12-21 06:00:00');
        $this->fund('100.00', '2026-12-20 08:00:00');
        $run = $this->service()->distribute();
        $last = Payout::latest('id')->first();
        $this->assertSame(['5.00', '2.00', '0.00', '3.00'], [$last->share_amount, $last->paid_amount, $last->cap_remaining_after, $run->unpaid_total]);

        Carbon::setTestNow('2026-12-22 06:00:00');
        $this->assertSame([0, '3.00'], [$this->service()->distribute()->eligible, Run::latest('id')->first()->unpaid_total]);
        $this->assertSame(['10.00', 'cap_reached', 100], [$this->balance($member), $this->service()->memberOverview($member)['status'], $this->service()->memberOverview($member)['percent']]);
        $this->assertSame(['paid' => '10.00', 'members' => 1, 'capped' => 1], $this->service()->totals());
    }

    public function test_the_same_day_is_never_paid_twice_and_both_incomes_count_the_fund_separately(): void
    {
        $sponsor = $this->member();
        $this->member(['sponsor_id' => $sponsor->id]);
        $this->fund('100.00');
        $this->artisan('value-back:distribute')->expectsOutputToContain('Distributed 2026-12-19')->assertSuccessful();
        $entries = DemoLedgerEntry::count();
        $this->artisan('value-back:distribute')->expectsOutputToContain('already been distributed')->assertFailed();
        $this->artisan('value-back:distribute --force')->expectsOutputToContain('Nothing was paid')->assertSuccessful();
        $this->artisan('value-back:distribute --date=2026-12-18')->assertFailed();
        $this->artisan('value-back:distribute --date=2026-12-20')->assertFailed();
        $this->artisan('value-back:distribute --date=x')->assertExitCode(2);
        $this->assertSame($entries, DemoLedgerEntry::count());

        $this->assertSame('100.00', app(DirectReferralIncentiveService::class)->distribute()->inflow_amount);
        $summary = app(DemoWalletService::class)->summary($sponsor);
        // Each income separately: 2.50 gives 0.13 + 0.25, 10.00 gives 0.50 + 1.00 (5% Company, 10% Activation Fund)
        $this->assertEquals([2.5, 10, 0, 12.5, 0.63, 1.25, 10.62], [$summary['value_back'], $summary['referral'], $summary['other'], $summary['received'], $summary['company_fee'], $summary['activation_share'], $summary['balance']]);
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_a_failed_run_pays_nothing_and_can_be_repeated(): void
    {
        $member = $this->member();
        $this->member();
        $this->fund('100.00');
        $count = 0;
        Payout::creating(function () use (&$count) {
            if (++$count === 2) {
                throw new RuntimeException('broken');
            }
        });

        try {
            $this->service()->distribute();
            $this->fail('Expected the run to fail');
        } catch (RuntimeException) {
            $this->assertSame([IncentiveRunStatus::Failed, 0, '0.00'], [Run::sole()->status, Payout::count(), $this->balance($member)]);
        }
        $this->assertSame('5.00', $this->service()->distribute()->paid_total);
    }

    public function test_pages_and_access(): void
    {
        $member = $this->member();
        $waiting = $this->member(['activated_at' => '2026-12-15 10:00:00']);
        $this->fund('100.00');
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/value-back')->assertOk()->assertSee('No day has been distributed yet');
        $this->post('/admin/value-back', ['date' => '2026-12-20'])->assertSessionHas('error');
        $this->post('/admin/value-back', ['date' => '2026-12-19'])->assertRedirect(route('admin.value-back.show', Run::sole()));
        $this->get(route('admin.value-back.show', Run::sole()))->assertOk()->assertSee($member->name)->assertDontSee($waiting->name);
        $this->get('/admin/value-back')->assertOk()->assertSee('19 Dec 2026');
        $this->get('/admin/funds/club')->assertOk()->assertSee('paid 5.00 +');

        $this->actingAs($member)->get('/value-back')->assertOk()->assertSee('+5.00')->assertSee('Running')->assertSee('Not guaranteed');
        $this->get('/dashboard')->assertOk()->assertSee('Value Back Bonus');
        $this->get('/wallet')->assertOk()->assertSee('Value Back Bonus');
        $this->get('/admin/value-back')->assertForbidden();
        $this->post('/admin/value-back', ['date' => '2026-12-19'])->assertForbidden();
        $this->actingAs($waiting)->get('/value-back')->assertOk()->assertSee('25 Dec 2026')->assertSee('Waiting');
    }

    public function test_it_is_scheduled_every_night_in_india(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'value-back:distribute'));
        $this->assertSame(['10 0 * * *', 'Asia/Kolkata', true], [$event->expression, $event->timezone, $event->withoutOverlapping]);
    }
}
