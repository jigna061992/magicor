<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\IncentiveRunStatus;
use App\Enums\LedgerCategory;
use App\Enums\MembershipSource;
use App\Models\Circle;
use App\Models\DemoLedgerEntry;
use App\Models\RoyaltyPayout as Payout;
use App\Models\RoyaltyRun as Run;
use App\Models\User;
use App\Services\Circle\CircleBoardService;
use App\Services\Incentive\RoyaltyService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class RoyaltyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2026-12-07 06:00:00');   // Monday 11:30 in India; the week ended 2026-12-06 18:30 UTC
    }

    private function service(): RoyaltyService
    {
        return app(RoyaltyService::class);
    }

    /** An active member who entered circles: level => at. */
    private function member(array $circles = [], array $with = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($with + ['activation_status' => 'active', 'activated_at' => '2026-11-01 10:00:00'])->save();

        foreach ($circles as $level => $at) {
            app(CircleBoardService::class)->initializeCircle($user, Circle::where('level', $level)->sole(), 0, MembershipSource::AutoUpgrade)->update(['started_at' => $at]);
        }

        return $user;
    }

    private function fund(string $amount, string $at = '2026-12-03 08:00:00'): void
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

    public function test_entered_circles_decide_who_is_paid(): void
    {
        $old = '2026-12-01 10:00:00';
        $five = $this->member([4 => $old, 5 => $old]);
        $ten = $this->member([5 => $old, 10 => $old]);
        $four = $this->member([4 => $old, 6 => $old]);          // Circle 6 is not the goal
        $none = $this->member();
        $this->member([5 => $old], ['is_active' => false]);
        $this->member([5 => $old], ['is_active' => false, 'deleted_at' => now()]);
        $this->fund('1000.00');

        $run = $this->service()->distribute();
        $this->assertSame(['2026-12-06', '30 Nov – 06 Dec 2026'], [$run->run_date, $run->dateLabel()]);
        $this->assertSame(['100.00', '100.00', 2, 1, '200.00'], [$run->pool1, $run->pool2, $run->eligible1, $run->eligible2, $run->paid_total]);
        $this->assertSame(['50.00', '150.00', '0.00', '0.00'], array_map($this->balance(...), [$five, $ten, $four, $none]));
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_a_week_is_monday_to_sunday_in_india(): void
    {
        $in = $this->member([5 => '2026-12-06 18:29:59']);
        $late = $this->member([5 => '2026-12-06 18:30:00']);     // Monday 00:00 in India
        $this->fund('100.00', '2026-12-06 18:29:59');
        $this->fund('40.00', '2026-12-06 18:30:00');
        $run = $this->service()->distribute('2026-12-02');       // a Wednesday means its whole week
        $this->assertSame(['2026-12-06', '100.00', 1], [$run->run_date, $run->inflow_amount, $run->eligible1]);
        $this->assertSame(['10.00', '0.00'], [$this->balance($in), $this->balance($late)]);

        Carbon::setTestNow('2026-12-13 18:29:59');               // last second of Sunday
        $this->artisan('royalty:distribute --date=2026-12-09')->expectsOutputToContain('not over yet')->assertFailed();
        Carbon::setTestNow('2026-12-13 18:45:00');               // Monday 00:15
        $this->artisan('royalty:distribute')->expectsOutputToContain('Distributed the week to 2026-12-13')->assertSuccessful();
        $next = Run::latest('id')->first();
        $this->assertSame(['40.00', '10.00', '14.00'], [$next->inflow_amount, $next->carried2, $next->pool2]);
        $this->assertSame(['12.00', '2.00'], [$this->balance($in), $this->balance($late)]);
    }

    public function test_caps_are_lifetime_and_per_royalty(): void
    {
        $member = $this->member([5 => '2026-12-01', 10 => '2026-12-01']);
        $this->fund('24000.00');
        $this->service()->distribute();                          // 2,400 + 2,400
        Carbon::setTestNow('2026-12-14 06:00:00');
        $this->fund('50000.00', '2026-12-10 08:00:00');
        $run = $this->service()->distribute();
        $this->assertSame(['100.00', '2600.00', '4900.00'], [$run->paid1, $run->paid2, $run->unpaid(1)]);
        $this->assertSame('7500.00', $this->balance($member));

        Carbon::setTestNow('2026-12-21 06:00:00');
        $this->assertSame([0, 0, '0.00'], [$this->service()->distribute()->eligible1, Run::latest('id')->first()->eligible2, Run::latest('id')->first()->paid_total]);
        $this->assertSame(['cap_reached', 'cap_reached'], array_column($this->service()->memberOverview($member)['goals'], 'status'));
        $this->assertSame([1, 1], array_column($this->service()->totals(), 'capped'));
    }

    public function test_the_same_week_is_never_paid_twice(): void
    {
        $this->member([5 => '2026-12-01']);
        $this->fund('100.00');
        $this->artisan('royalty:distribute')->assertSuccessful();
        $entries = DemoLedgerEntry::count();
        foreach (['2026-11-30', '2026-12-06'] as $day) {
            $this->artisan("royalty:distribute --date={$day}")->expectsOutputToContain('already been distributed')->assertFailed();
        }
        $this->artisan('royalty:distribute --date=2026-11-29')->assertFailed();    // an earlier week
        $this->artisan('royalty:distribute --force')->expectsOutputToContain('Nothing was paid')->assertSuccessful();
        $this->artisan('royalty:distribute --date=x')->assertExitCode(2);
        $this->assertSame([$entries, 1], [DemoLedgerEntry::count(), Run::count()]);
    }

    public function test_a_failed_run_pays_nothing_and_can_be_repeated(): void
    {
        $this->member([5 => '2026-12-01']);
        $this->member([5 => '2026-12-01']);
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
            $this->assertSame([IncentiveRunStatus::Failed, 0, '100.00'], [Run::sole()->status, Payout::count(), $this->balance(DemoAccountType::ClubFund)]);
        }
        $this->assertSame('10.00', $this->service()->distribute()->paid_total);
    }

    public function test_pages_wallet_and_access(): void
    {
        $member = $this->member([5 => '2026-12-01']);
        $this->fund('100.00');
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/royalty')->assertOk()->assertSee('No week has been distributed yet');
        $this->post('/admin/royalty', ['date' => '2026-12-07'])->assertSessionHas('error');
        $this->post('/admin/royalty', ['date' => '2026-12-06'])->assertRedirect(route('admin.royalty.show', Run::sole()));
        $this->get(route('admin.royalty.show', Run::sole()))->assertOk()->assertSee($member->name);
        $this->get('/admin/royalty')->assertOk()->assertSee('30 Nov – 06 Dec 2026');
        $this->get('/admin/funds/club')->assertOk()->assertSee('paid 10.00 +');

        $this->actingAs($member)->get('/royalty')->assertOk()->assertSee('+10.00')->assertSee('5 / 10')->assertSee('Qualified')->assertSee('Locked')->assertSee('Not guaranteed');
        $this->get('/wallet')->assertOk()->assertSee('Royalty');
        $this->get('/dashboard')->assertOk();
        $summary = app(DemoWalletService::class)->summary($member);
        // 10 received: 5% (0.50) to the Company Account, 10% (1.00) to the Activation Fund, 8.50 stays
        $this->assertEquals([10, 0, 0.5, 1, 8.5], [$summary['royalty'], $summary['other'], $summary['company_fee'], $summary['activation_share'], $summary['balance']]);
        $this->get('/admin/royalty')->assertForbidden();
        $this->post('/admin/royalty', ['date' => '2026-12-06'])->assertForbidden();
    }

    public function test_configuration_and_schedule(): void
    {
        $this->assertSame(config('magicor.club_fund_shares')['Royalty'], array_sum(array_column(config('magicor.royalty'), 'percent')));
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'royalty:distribute'));
        $this->assertSame(['15 0 * * 1', 'Asia/Kolkata', true], [$event->expression, $event->timezone, $event->withoutOverlapping]);
    }
}
