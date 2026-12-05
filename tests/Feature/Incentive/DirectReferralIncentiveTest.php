<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\IncentiveRunStatus;
use App\Enums\LedgerCategory;
use App\Models\DemoLedgerEntry;
use App\Models\DirectReferralIncentivePayout as Payout;
use App\Models\DirectReferralIncentiveProgress as Progress;
use App\Models\DirectReferralIncentiveRun as Run;
use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Incentive\ClubFundService;
use App\Services\Incentive\DirectReferralIncentiveService;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Database\Seeders\RootUserSeeder;
use DomainException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class DirectReferralIncentiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2026-12-04 06:00:00');   // 11:30 in India
    }

    private function service(): DirectReferralIncentiveService
    {
        return app(DirectReferralIncentiveService::class);
    }

    private function member(?User $sponsor = null, array $with = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($with + ['sponsor_id' => $sponsor?->id, 'activation_status' => 'active', 'activated_at' => '2026-12-01 10:00:00'])->save();

        return $user;
    }

    /** A member with $n activated, active direct referrals. */
    private function sponsor(int $n): User
    {
        $sponsor = $this->member();
        for ($i = 0; $i < $n; $i++) {
            $this->member($sponsor);
        }

        return $sponsor;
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

    /** @return array<int, int> tier => times paid */
    private function tiersOf(User $user): array
    {
        return Payout::where('user_id', $user->id)->orderBy('tier')->pluck('tier')->all();
    }

    public function test_tiers_follow_the_number_of_active_directs(): void
    {
        [$none, $one, $four, $five, $fourteen, $fifteen] = array_map($this->sponsor(...), [0, 1, 4, 5, 14, 15]);
        $this->fund('1000.00');
        $run = $this->service()->distribute();

        $this->assertSame('2026-12-03', $run->run_date);
        $this->assertSame([[], [1], [1], [1, 2], [1, 2], [1, 2, 3]], array_map($this->tiersOf(...), [$none, $one, $four, $five, $fourteen, $fifteen]));
        $this->assertSame([5, 3, 1], [$run->eligible1, $run->eligible2, $run->eligible3]);
        $this->assertSame(['100.00', '200.00', '200.00', '500.00'], [$run->pool1, $run->pool2, $run->pool3, $run->distributable_amount]);
        $this->assertSame([15, 14], [Payout::where('user_id', $fifteen->id)->first()->direct_count_at_run, Payout::where('user_id', $fourteen->id)->first()->direct_count_at_run]);
    }

    public function test_pending_inactive_deleted_and_later_referrals_do_not_count(): void
    {
        $sponsor = $this->member();
        $this->member($sponsor, ['activation_status' => 'pending', 'activated_at' => null]);
        $this->member($sponsor, ['is_active' => false]);
        $this->member($sponsor, ['is_active' => false, 'deleted_at' => now()]);
        $late = $this->member($sponsor, ['activated_at' => '2026-12-03 18:30:00']);   // 4 December 00:00 in India
        $this->fund('100.00');

        $run = $this->service()->distribute('2026-12-03');
        $this->assertSame([0, '10.00'], [$run->eligible1, $run->unpaid(1)]);

        // One second earlier it belongs to 3 December.
        $late->forceFill(['activated_at' => '2026-12-03 18:29:59'])->save();
        Carbon::setTestNow('2026-12-05 06:00:00');
        $this->assertSame(1, $this->service()->distribute()->eligible1);
    }

    public function test_equal_split_is_rounded_down_and_the_rest_stays_in_the_club_fund(): void
    {
        $members = array_map($this->sponsor(...), [1, 1, 1]);
        $this->fund('100.00');
        $run = $this->service()->distribute();

        foreach ($members as $member) {
            $this->assertSame('3.33', $this->balance($member));
        }
        $this->assertSame(['10.00', '9.99', '0.01', '40.01'], [$run->pool1, $run->paid1, $run->unpaid(1), $run->unpaid_total]);
        $this->assertSame('90.01', $this->balance(DemoAccountType::ClubFund));

        // The rest is added to the same tier on the next day.
        Carbon::setTestNow('2026-12-05 06:00:00');
        $this->fund('10.00', '2026-12-04 10:00:00');
        $next = $this->service()->distribute();
        $this->assertSame(['10.00', '0.01', '1.01', '20.00', '22.00'], [$next->inflow_amount, $next->carried1, $next->pool1, $next->carried2, $next->pool2]);
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_without_carry_forward_the_rest_belongs_to_no_tier(): void
    {
        (new Setting(['carry_forward_unpaid' => false]))->save();
        $this->sponsor(1);
        $this->fund('100.00');
        $first = $this->service()->distribute();
        $this->assertSame([false, '20.00'], [$first->carry_forward, $first->unpaid(2)]);

        Carbon::setTestNow('2026-12-05 06:00:00');
        $next = $this->service()->distribute();
        $this->assertSame(['0.00', '0.00', '0.00'], [$next->inflow_amount, $next->pool2, $next->paid_total]);
        $this->assertSame('90.00', $this->balance(DemoAccountType::ClubFund));
    }

    public function test_caps_trim_the_last_payout_and_600_is_the_lifetime_maximum(): void
    {
        $member = $this->sponsor(15);
        $this->fund('200.00');
        $this->service()->distribute();                                  // 20 + 40 + 40
        $this->assertSame('100.00', $this->balance($member));

        Carbon::setTestNow('2026-12-05 06:00:00');
        $this->fund('100000.00', '2026-12-04 10:00:00');
        $run = $this->service()->distribute();
        $last = Payout::where('run_id', $run->id)->where('tier', 1)->sole();
        $this->assertSame(['10000.00', '5.00', '0.00'], [$last->share_amount, $last->paid_amount, $last->cap_remaining_after]);
        $this->assertSame(['5.00', '135.00', '360.00', '600.00'], [$run->paid1, $run->paid2, $run->paid3, $this->balance($member)]);

        Carbon::setTestNow('2026-12-06 06:00:00');
        $this->fund('100.00', '2026-12-05 10:00:00');
        $this->assertSame([0, '0.00'], [$this->service()->distribute()->eligible1, Run::latest('id')->first()->paid_total]);
        $this->assertSame('600.00', $this->balance($member));
        $this->assertSame(['cap_reached'], array_values(array_unique(array_column($this->service()->memberOverview($member)['tiers'], 'status'))));
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/referral-incentive/report')->assertOk()->assertSee($member->name)->assertSee('600.00');
    }

    public function test_the_same_day_is_never_paid_twice(): void
    {
        $member = $this->sponsor(1);
        $this->fund('100.00');
        $this->artisan('referral-incentive:distribute --date=2026-12-03')->expectsOutputToContain('Distributed 2026-12-03')->assertSuccessful();
        $state = fn () => [$this->balance($member), DemoLedgerEntry::count(), Payout::count(), Run::count()];
        $before = $state();

        $this->artisan('referral-incentive:distribute --date=2026-12-03')->expectsOutputToContain('already been distributed')->assertFailed();
        $this->artisan('referral-incentive:distribute --date=2026-12-03 --force')->expectsOutputToContain('Nothing was paid')->assertSuccessful();
        $this->artisan('referral-incentive:distribute --date=2026-12-02')->assertFailed();     // an earlier day
        $this->artisan('referral-incentive:distribute --date=2026-12-04')->assertFailed();     // not over yet
        $this->artisan('referral-incentive:distribute --date=yesterday')->assertExitCode(2);
        $this->assertSame($before, $state());

        $this->expectException(UniqueConstraintViolationException::class);
        Payout::sole()->replicate(['ledger_entry_id'])->fill(['ledger_entry_id' => DemoLedgerEntry::where('category', LedgerCategory::ClubFund)->value('id')])->save();
    }

    public function test_every_amount_is_counted_once_also_when_nights_were_missed(): void
    {
        $this->sponsor(1);
        $this->fund('10.00', '2026-11-20 10:00:00');
        $this->fund('20.00', '2026-12-03 18:29:59');   // last second of 3 December in India
        $this->fund('40.00', '2026-12-03 18:30:00');   // first second of 4 December
        $this->assertSame('30.00', $this->service()->distribute()->inflow_amount);

        Carbon::setTestNow('2026-12-09 06:00:00');     // the computer was off for some days
        $this->fund('5.00', '2026-12-06 10:00:00');
        $this->assertSame('45.00', $this->service()->distribute()->inflow_amount);
        $this->assertEquals(75, Run::sum('inflow_amount'));
    }

    public function test_who_reached_a_tier_keeps_it_but_an_inactive_member_is_not_paid(): void
    {
        $sponsor = $this->sponsor(5);
        $users = app(UserManagementService::class);
        $users->toggleStatus($sponsor->referrals()->firstOrFail());     // before the first run
        $this->assertSame([1, 2], Progress::where('user_id', $sponsor->id)->orderBy('tier')->pluck('tier')->all());

        $this->fund('100.00');
        $this->service()->distribute();
        $this->assertSame([1, 2], $this->tiersOf($sponsor));
        $this->assertSame(4, Payout::first()->direct_count_at_run);
        $this->assertSame('qualified', $this->service()->memberOverview($sponsor)['tiers'][2]['status']);

        $users->toggleStatus($sponsor);
        Carbon::setTestNow('2026-12-05 06:00:00');
        $this->fund('100.00', '2026-12-04 10:00:00');
        $run = $this->service()->distribute();
        $this->assertSame([0, '0.00', '30.00'], [$run->eligible1, $run->paid_total, $this->balance($sponsor)]);

        $users->toggleStatus($sponsor);                                  // active again: the kept pools are paid
        Carbon::setTestNow('2026-12-06 06:00:00');
        $this->assertSame('30.00', $this->service()->distribute()->paid_total);
    }

    public function test_qualified_at_is_the_day_the_last_needed_referral_was_activated(): void
    {
        $sponsor = $this->member();
        foreach ([3, 1, 5, 2, 4, 6] as $day) {
            $this->member($sponsor, ['activated_at' => "2026-11-0{$day} 10:00:00"]);
        }
        $this->service()->recordQualifications();
        $this->assertSame(['2026-11-01', '2026-11-05'], Progress::orderBy('tier')->get()->map(fn ($p) => $p->qualified_at->toDateString())->all());
    }

    public function test_the_root_takes_part_and_the_admin_does_not(): void
    {
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'ROOTCODE']]);
        Carbon::setTestNow('2026-12-02 06:00:00');
        $this->seed(RootUserSeeder::class);
        $root = User::where('email', 'root@example.test')->sole();
        $child = User::factory()->create();
        app(MemberJoinService::class)->join($child, $root);              // a real activation counts
        $admin = User::factory()->superAdmin()->create();
        $this->member($admin);

        Carbon::setTestNow('2026-12-04 06:00:00');
        $this->fund('100.00');
        $this->service()->distribute();
        $this->assertSame([$root->id], Payout::pluck('user_id')->all());
    }

    public function test_wallet_entries_and_ledger_stay_correct(): void
    {
        $member = $this->sponsor(5);
        $this->fund('30.00');
        $this->service()->distribute();

        $entry = DemoLedgerEntry::where('category', 'direct_referral_incentive')->latest('id')->firstOrFail();
        $this->assertSame(['Direct Referral Incentive - Tier 2 (2026-12-03)', '6.00', 'Club Fund'], [$entry->description, $entry->amount, $entry->senderLabel()]);
        $summary = app(DemoWalletService::class)->summary($member);
        $this->assertEquals([7.65, 9, 0, 0], [$summary['balance'], $summary['referral'], $summary['other'], $summary['circle']]);   // 9 less 5% and 10%
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
        $this->assertSame(['9.00', '6.00'], [app(ClubFundService::class)->overview()['rows']['referral']['paid'], app(ClubFundService::class)->overview()['rows']['referral']['kept']]);
    }

    public function test_a_failed_run_pays_nothing_and_can_be_repeated(): void
    {
        $members = [$this->sponsor(1), $this->sponsor(1)];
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
            $run = Run::sole();
            $this->assertSame([IncentiveRunStatus::Failed, 'broken', '0.00', 0], [$run->status, $run->error_message, $run->paid_total, Payout::count()]);
            $this->assertSame(['0.00', '100.00'], [$this->balance($members[0]), $this->balance(DemoAccountType::ClubFund)]);
        }

        $again = $this->service()->distribute();                         // the second attempt has no broken step
        $this->assertSame([$run->id, IncentiveRunStatus::Completed, '10.00', null], [$again->id, $again->status, $again->paid_total, $again->error_message]);
    }

    public function test_switched_off_keeps_the_money_for_later(): void
    {
        $settings = new Setting(['is_enabled' => false]);
        $settings->save();
        $this->sponsor(1);
        $this->fund('100.00');

        try {
            $this->service()->distribute();
            $this->fail('Expected a refusal');
        } catch (DomainException) {
            $this->assertSame(0, Run::count());
        }

        $settings->update(['is_enabled' => true]);
        $this->assertSame('100.00', $this->service()->distribute()->inflow_amount);
    }

    public function test_settings_are_validated(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $valid = ['is_enabled' => 1, 'carry_forward_unpaid' => 1, 'incentive_percent' => 40, 'tier1_percent' => 10, 'tier2_percent' => 10, 'tier3_percent' => 20,
            'tier1_required_directs' => 2, 'tier2_required_directs' => 6, 'tier3_required_directs' => 20, 'tier1_cap' => 25, 'tier2_cap' => 175, 'tier3_cap' => '400.50'];
        $save = fn (array $change) => $this->actingAs($admin)->patch('/admin/referral-incentive/settings', array_merge($valid, $change));

        $save(['tier1_percent' => 11])->assertSessionHasErrors('incentive_percent');
        $save(['incentive_percent' => 60, 'tier3_percent' => 40])->assertSessionHasErrors('incentive_percent');   // all shares together over 100%
        $save(['tier2_required_directs' => 2])->assertSessionHasErrors('tier2_required_directs');
        $save(['tier1_cap' => -1])->assertSessionHasErrors('tier1_cap');
        $this->assertSame(0, Setting::count());

        $save(['carry_forward_unpaid' => null])->assertSessionHasNoErrors();
        $save([])->assertSessionHasNoErrors();
        $this->assertSame([1, 2, '600.50', true], [Setting::count(), Setting::current()->tier1_required_directs, Setting::current()->totalCap(), Setting::current()->carry_forward_unpaid]);
    }

    public function test_admin_pages_and_manual_run(): void
    {
        $member = $this->sponsor(5);
        $other = $this->sponsor(1);
        $this->fund('100.00');
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/referral-incentive')->assertOk()->assertSee('No day has been distributed yet')->assertSee('2026-12-03');
        $this->post('/admin/referral-incentive', ['date' => '2026-12-04'])->assertSessionHas('error');
        $this->post('/admin/referral-incentive', ['date' => 'x'])->assertSessionHasErrors('date');
        $this->post('/admin/referral-incentive', ['date' => '2026-12-03'])->assertRedirect(route('admin.referral-incentive.show', Run::sole()));

        $url = '/admin/referral-incentive/'.Run::sole()->id;
        $this->get($url)->assertOk()->assertSee($member->name)->assertSee($other->name);
        $this->get($url.'?search='.urlencode($other->email))->assertOk()->assertSee($other->name)->assertDontSee($member->name);
        $this->get('/admin/referral-incentive')->assertOk()->assertSee('03 Dec 2026');
        $this->get('/admin/referral-incentive/settings')->assertOk()->assertSee('Maximum per member');
        $this->get('/admin/funds/club')->assertOk()->assertSee('paid 30.00 +');
        $this->get('/admin/funds')->assertOk()->assertSee('Direct Referral Incentive - Tier 2');
        $this->get('/admin/dashboard')->assertOk()->assertSee('Equals the sum of the others');
    }

    public function test_member_page_and_access(): void
    {
        $member = $this->sponsor(3);
        $this->fund('100.00');
        $this->service()->distribute();

        $this->actingAs($member)->get('/referral-incentive')->assertOk()
            ->assertSee('3 / 5')->assertSee('Qualified')->assertSee('Locked')->assertSee('03 Dec 2026')->assertSee('+10.00')->assertSee('Not guaranteed');
        $this->get('/wallet')->assertOk()->assertSee('10.00');
        $this->get('/dashboard')->assertOk()->assertSee('from the Club Fund');
        foreach (['', '/1', '/report', '/settings'] as $page) {
            $this->get('/admin/referral-incentive'.$page)->assertForbidden();
        }
        $this->post('/admin/referral-incentive', ['date' => '2026-12-03'])->assertForbidden();
        $this->patch('/admin/referral-incentive/settings')->assertForbidden();
    }

    public function test_it_is_scheduled_at_five_past_midnight_in_india(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'referral-incentive:distribute'));
        $this->assertSame(['5 0 * * *', 'Asia/Kolkata', true, true], [$event->expression, $event->timezone, $event->withoutOverlapping, $event->onOneServer]);
    }
}
