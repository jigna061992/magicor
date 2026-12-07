<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\IncentiveRunStatus;
use App\Enums\LedgerCategory;
use App\Models\DemoLedgerEntry;
use App\Models\SalaryPayout as Payout;
use App\Models\SalaryQualification;
use App\Models\SalaryRun as Run;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Incentive\SalaryService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class SalaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2027-01-01 06:00:00');   // 11:30 in India; December ended 2026-12-31 18:30 UTC
    }

    /** Small numbers, so that a test needs few members. The real ones have a test of their own. */
    private function smallGoals(): void
    {
        config(['magicor.salary' => [
            1 => ['name' => 'Diamond', 'directs' => 2, 'legs' => 1, 'leg_directs' => 2, 'percent' => 10, 'cap' => 7500],
            2 => ['name' => 'Crown', 'requires' => 1, 'legs' => 2, 'leg_salary' => 1, 'percent' => 10, 'cap' => 10000],
        ]]);
    }

    private function service(): SalaryService
    {
        return app(SalaryService::class);
    }

    private function member(?User $sponsor = null, string $activated = '2026-12-01 10:00:00'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['sponsor_id' => $sponsor?->id, 'activation_status' => 'active', 'activated_at' => $activated])->save();

        return $user;
    }

    /** A member with $directs referrals, the first $legs of whom have $each referrals themselves. */
    private function leader(int $directs, int $legs, int $each): User
    {
        $leader = $this->member();
        for ($i = 0; $i < $directs; $i++) {
            $direct = $this->member($leader);
            for ($j = 0; $i < $legs && $j < $each; $j++) {
                $this->member($direct);
            }
        }

        return $leader;
    }

    private function fund(string $amount, string $at = '2026-12-10 08:00:00'): void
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

    /** With smallGoals(): a direct of $sponsor who is Diamond (2 directs, one of them with 2 directs). */
    private function diamondUnder(User $sponsor): User
    {
        $diamond = $this->member($sponsor);
        $leg = $this->member($diamond);
        $this->member($diamond);
        $this->member($leg);
        $this->member($leg);

        return $diamond;
    }

    /** With smallGoals(): a member with 2 Diamond directs, so Diamond and Crown. */
    private function crown(): User
    {
        $crown = $this->member();
        $this->diamondUnder($crown);
        $this->diamondUnder($crown);

        return $crown;
    }

    public function test_the_numbers_of_the_poster(): void
    {
        // Client's "MAGICOR WORLD – Salary" poster (2026-12-06): Diamond up to 10,000, Crown up to 25,000, 10% each
        $this->assertSame([
            1 => ['name' => 'Diamond', 'directs' => 25, 'legs' => 10, 'leg_directs' => 15, 'percent' => 10, 'cap' => 10000],
            2 => ['name' => 'Crown', 'requires' => 1, 'legs' => 10, 'leg_salary' => 1, 'percent' => 10, 'cap' => 25000],
        ], config('magicor.salary'));
        $this->assertSame(35000, array_sum(array_column(config('magicor.salary'), 'cap')));
        $this->assertSame(config('magicor.club_fund_shares')['Salary'], array_sum(array_column(config('magicor.salary'), 'percent')));

        $yes = $this->leader(25, 10, 15);
        $nineLegs = $this->leader(25, 9, 15);
        $fourteenEach = $this->leader(25, 10, 14);
        $twentyFour = $this->leader(24, 10, 15);
        $this->fund('1000.00');
        $run = $this->service()->distribute();

        $this->assertSame(['2026-12-31', 'December 2026', 1, 0], [$run->run_date, $run->dateLabel(), $run->eligible1, $run->eligible2]);
        $this->assertSame(['100.00', '0.00', '0.00', '0.00'], array_map($this->balance(...), [$yes, $nineLegs, $fourteenEach, $twentyFour]));
        $this->assertSame('100.00', $run->unpaid_total);                         // no Crown yet: its pool waits
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_a_calendar_month_in_india_and_the_day_of_the_last_needed_referral(): void
    {
        $this->smallGoals();
        $leader = $this->member();
        $leg = $this->member($leader, '2026-12-05 10:00:00');
        $this->member($leader, '2026-12-02 10:00:00');
        $this->member($leg, '2026-12-06 10:00:00');
        $last = $this->member($leg, '2026-12-31 18:30:00');                       // 1 January in India
        $this->fund('100.00', '2026-12-31 18:29:59');
        $this->fund('40.00', '2026-12-31 18:30:00');

        $run = $this->service()->distribute('2026-12-15');                        // any day means its month
        $this->assertSame(['100.00', 0, '20.00'], [$run->inflow_amount, $run->eligible1, $run->unpaid_total]);

        $this->artisan('salary:distribute --date=2027-01-01')->expectsOutputToContain('month is not over yet')->assertFailed();
        Carbon::setTestNow('2027-01-31 18:50:00');                                // 1 February 00:20
        $this->artisan('salary:distribute')->expectsOutputToContain('month to 2027-01-31')->assertSuccessful();
        $this->assertTrue(SalaryQualification::sole()->qualified_at->equalTo($last->activated_at));
        $this->assertSame('14.00', $this->balance($leader));                      // 10 carried + 4 new
    }

    public function test_a_salary_once_reached_is_kept_but_an_inactive_member_is_not_paid(): void
    {
        $this->smallGoals();
        $users = app(UserManagementService::class);
        $one = $this->leader(2, 1, 2);
        $users->toggleStatus(User::where('sponsor_id', $one->referrals()->orderBy('id')->first()->id)->first());   // the leg's referral leaves
        $two = $this->leader(2, 1, 2);
        $users->toggleStatus($two->referrals()->orderBy('id')->first());                                              // the leg itself leaves
        $never = $this->leader(2, 0, 0);
        $this->assertSame([$one->id, $two->id], SalaryQualification::orderBy('user_id')->pluck('user_id')->all());

        $users->toggleStatus($two);
        $this->fund('100.00');
        $this->service()->distribute();
        $this->assertSame(['10.00', '0.00', '0.00'], array_map($this->balance(...), [$one, $two, $never]));
        $this->assertSame(['qualified', 'locked'], [$this->service()->memberOverview($one)['goals'][1]['status'], $this->service()->memberOverview($never)['goals'][1]['status']]);
    }

    public function test_crown_needs_own_diamond_and_diamond_directs(): void
    {
        $this->smallGoals();
        $crown = $this->crown();
        $oneLeg = $this->member();                                                // Diamond, but only one Diamond direct
        $this->diamondUnder($oneLeg);
        $plain = $this->member($oneLeg);
        $this->member($plain);
        $this->member($plain);
        $this->service()->recordQualifications();

        $ranks = fn (User $member) => SalaryQualification::where('user_id', $member->id)->orderBy('salary_no')->pluck('salary_no')->all();
        $this->assertSame([[1, 2], [1]], [$ranks($crown), $ranks($oneLeg)]);
        $this->assertSame(['qualified', 'locked'], [$this->service()->memberOverview($crown)['goals'][2]['status'], $this->service()->memberOverview($oneLeg)['goals'][2]['status']]);
        $this->assertSame(1, $this->service()->memberOverview($oneLeg)['goals'][2]['strong']);

        // Diamond: 10 among 5 achievers (crown, its 2 directs, oneLeg, its Diamond direct); Crown: 10 to crown alone
        $this->fund('100.00');
        $run = $this->service()->distribute();
        $this->assertSame([5, 1], [$run->eligible1, $run->eligible2]);
        $this->assertSame(['12.00', '2.00'], array_map($this->balance(...), [$crown, $oneLeg]));
        $this->assertTrue(\App\Models\DemoLedgerEntry::where('description', 'Salary - Crown Rank (month to 2026-12-31)')->exists());
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_caps_are_lifetime_and_per_salary(): void
    {
        $this->smallGoals();
        $leader = $this->crown();                                                 // 3 Diamonds, 1 Crown
        $this->fund('74000.00');
        $this->service()->distribute();
        Carbon::setTestNow('2027-02-01 06:00:00');
        $this->fund('200000.00', '2027-01-10 08:00:00');
        $run = $this->service()->distribute();
        $this->assertSame(['15100.02', '2600.00'], [$run->paid1, $run->paid2]);
        $this->assertSame('17500.00', $this->balance($leader));
        Carbon::setTestNow('2027-03-01 06:00:00');
        $this->assertSame('0.00', $this->service()->distribute()->paid_total);
    }

    public function test_the_same_month_is_never_paid_twice_and_a_failed_run_can_be_repeated(): void
    {
        $this->smallGoals();
        $this->leader(2, 1, 2);
        $this->fund('100.00');
        $broken = true;
        Payout::creating(function () use (&$broken) {
            if ($broken) {
                throw new RuntimeException('broken');
            }
        });
        try {
            $this->service()->distribute();
            $this->fail('Expected the run to fail');
        } catch (RuntimeException) {
            $this->assertSame([IncentiveRunStatus::Failed, 0, '100.00'], [Run::sole()->status, SalaryQualification::count(), $this->balance(DemoAccountType::ClubFund)]);
        }

        $broken = false;
        $this->assertSame('10.00', $this->service()->distribute()->paid_total);
        $entries = DemoLedgerEntry::count();
        $this->artisan('salary:distribute --date=2026-12-01')->expectsOutputToContain('already been distributed')->assertFailed();
        $this->artisan('salary:distribute --date=2026-11-30')->assertFailed();
        $this->artisan('salary:distribute --force')->expectsOutputToContain('Nothing was paid')->assertSuccessful();
        $this->artisan('salary:distribute --date=x')->assertExitCode(2);
        $this->assertSame([$entries, 1], [DemoLedgerEntry::count(), Run::count()]);
    }

    public function test_pages_wallet_access_and_schedule(): void
    {
        $this->smallGoals();
        $leader = $this->leader(2, 1, 2);
        $this->fund('100.00');
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/salary')->assertOk()->assertSee('No month has been distributed yet');
        $this->post('/admin/salary', ['date' => '2027-01-01'])->assertSessionHas('error');
        $this->post('/admin/salary', ['date' => '2026-12-31'])->assertRedirect(route('admin.salary.show', Run::sole()));
        $this->get(route('admin.salary.show', Run::sole()))->assertOk()->assertSee($leader->name)->assertSee('December 2026');
        $this->get('/admin/salary')->assertOk()->assertSee('December 2026');
        $this->get('/admin/salary/999')->assertNotFound();
        $this->get('/admin/funds/club')->assertOk()->assertSee('paid 10.00 +');

        $this->actingAs($leader)->get('/salary')->assertOk()->assertSee('+10.00')->assertSee('Diamond Rank')->assertSee('Crown Rank')->assertSee('0 / 2')->assertSee('Qualified')->assertSee('Locked')->assertSee('Not guaranteed');
        $this->get('/wallet')->assertOk()->assertSee('Salary');
        $this->get('/dashboard')->assertOk();
        $summary = app(DemoWalletService::class)->summary($leader);
        $this->assertEquals([10, 0, 10], [$summary['salary'], $summary['other'], $summary['balance']]);
        $this->get('/admin/salary')->assertForbidden();
        $this->post('/admin/salary', ['date' => '2026-12-31'])->assertForbidden();

        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'salary:distribute'));
        $this->assertSame(['20 0 1 * *', 'Asia/Kolkata', true], [$event->expression, $event->timezone, $event->withoutOverlapping]);
    }
}
