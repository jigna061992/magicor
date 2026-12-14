<?php

namespace Tests\Feature\Circle;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Models\Circle;
use App\Models\CircleHeldIncome;
use App\Models\CircleMembership;
use App\Models\CircleReferralEligibility;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\Circle\CircleDistributionService;
use App\Services\Circle\CircleEligibilityService;
use App\Services\Circle\CircleSimulationService;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\RootUserService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use App\Services\Wallet\WithdrawalService;
use Database\Seeders\RootUserSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Circle income rules of the client, 2026-12-05: Circle N pays when the owner has N activated directs, otherwise the
 * income is held; paid income is half the member's and half the Club Fund's; a withdrawal sends 5% to the Company
 * Account and 10% to the member's own Activation Fund; Activation Funds pay for activating IDs. SIMULATION ONLY.
 */
class CircleIncomeRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    private DemoWalletService $wallets;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
        $this->seed(RootUserSeeder::class);
        $this->root = app(RootUserService::class)->getRootUser();
        $this->wallets = app(DemoWalletService::class);
    }

    /** A board whose position 1 is "Your income" (Recycle 3, or 5, 7 …). */
    private function incomeBoard(User $owner, int $level = 1, int $recycle = 3): CircleMembership
    {
        $board = CircleMembership::create([
            'user_id' => $owner->id, 'circle_id' => Circle::where('level', $level)->value('id'), 'recycle_no' => $recycle,
            'status' => MembershipStatus::Active, 'started_via' => MembershipSource::Recycle, 'started_at' => now(),
        ]);
        $board->positions()->createMany([['position_no' => 1], ['position_no' => 2], ['position_no' => 3]]);

        return $board;
    }

    private function earn(User $owner, int $level = 1, int $recycle = 3): void
    {
        app(CircleSimulationService::class)->fillNextPosition($this->incomeBoard($owner, $level, $recycle));
    }

    /** A registered member; activated with their starting credits when asked. */
    private function member(?User $sponsor = null, bool $activated = false): User
    {
        $sponsor ??= $this->root;
        $user = User::factory()->create(['sponsor_id' => $sponsor->id]);
        app(DemoCreditService::class)->welcome($user);

        if ($activated) {
            app(MemberJoinService::class)->join($user, $sponsor, fromWallet: true);
        }

        return $user->refresh();
    }

    private function fund(User $member, string $amount): void
    {
        $this->wallets->transfer("test:fund:{$member->id}:{$amount}", $this->wallets->system(DemoAccountType::Issuer), $this->wallets->activationWallet($member),
            LedgerCategory::IncomeActivationShare, $amount, null, null, $member, 'Test credit');
    }

    private function balance(DemoAccountType|User $of, string $kind = 'wallet'): float
    {
        return $this->wallets->balance($of instanceof User ? $this->wallets->{$kind}($of) : $this->wallets->system($of));
    }

    /** One circle row of the withdrawal sources (WithdrawableIncomeService). */
    private function circleSource(User $owner, int $level): array
    {
        return collect(app(\App\Services\Wallet\WithdrawableIncomeService::class)->sources($owner->fresh()))
            ->first(fn ($s) => $s['type'] === 'circle' && $s['level'] === $level) ?? ['pending' => '0.00', 'eligible' => false, 'withdrawable' => '0.00'];
    }

    /** Client 2026-12-07: the income arrives in full; Circle N can be withdrawn only while the owner has N activated directs. */
    public function test_circle_income_waits_until_the_owner_has_as_many_directs_as_the_circle(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->earn($owner, 3);   // Circle 3: 20 USDT

        // The whole 20 is in the wallet, nothing is held or split when it is earned; it cannot be withdrawn yet
        $this->assertSame(0, CircleHeldIncome::count());
        $this->assertEquals([20, 0], [$this->wallets->summary($owner)['circle'], $this->balance(DemoAccountType::HeldIncome)]);
        $this->assertSame(['20.00', false, '0.00'], [$this->circleSource($owner, 3)['pending'], $this->circleSource($owner, 3)['eligible'], $this->circleSource($owner, 3)['withdrawable']]);

        // The same seat processed again changes nothing (test 11)
        $position = CircleMembership::where('user_id', $owner->id)->where('recycle_no', 3)->sole()->positions()->where('position_no', 1)->sole();
        $entries = DemoLedgerEntry::count();
        app(CircleDistributionService::class)->distributePosition($position->membership, $position);
        $this->assertSame($entries, DemoLedgerEntry::count());

        // Two directs are not enough for Circle 3
        $this->member($owner, activated: true);
        $this->member($owner, activated: true);
        $this->assertSame([false, '0.00'], [$this->circleSource($owner, 3)['eligible'], $this->circleSource($owner, 3)['withdrawable']]);

        // The third: all 20 can be withdrawn; the Club Fund half is taken only on withdrawal
        $this->member($owner, activated: true);
        $this->assertSame([true, '20.00'], [$this->circleSource($owner, 3)['eligible'], $this->circleSource($owner, 3)['withdrawable']]);
        $this->assertSame(0.0, (float) DemoLedgerEntry::where('category', LedgerCategory::CircleClubShare)->whereHas('membership', fn ($q) => $q->where('user_id', $owner->id))->sum('amount'));
    }

    public function test_each_circle_needs_its_own_number_of_directs(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner, activated: true);   // one direct
        $this->earn($owner, 1);
        $this->earn($owner, 2);

        // Test 3: Circle 1 can be withdrawn at once, Circle 2 (10) waits for a second direct
        $this->assertTrue($this->circleSource($owner, 1)['eligible']);
        $this->assertSame([false, '10.00', '0.00'], [$this->circleSource($owner, 2)['eligible'], $this->circleSource($owner, 2)['pending'], $this->circleSource($owner, 2)['withdrawable']]);

        $this->member($owner, activated: true);
        $this->assertSame([true, '10.00'], [$this->circleSource($owner, 2)['eligible'], $this->circleSource($owner, 2)['withdrawable']]);
    }

    public function test_registered_inactive_or_deactivated_directs_do_not_count(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner);   // registered, not activated
        $this->earn($owner, 1);
        $this->assertFalse($this->circleSource($owner, 1)['eligible']);

        // An activated direct counts; switched off, it no longer counts ("while", checked at withdrawal time)
        $direct = $this->member($owner, activated: true);
        $this->assertTrue($this->circleSource($owner, 1)['eligible']);
        $direct->forceFill(['is_active' => false])->save();
        $this->assertFalse($this->circleSource($owner, 1)['eligible']);
        $direct->forceFill(['is_active' => true])->save();
        $this->earn($owner, 2, 5);
        $this->assertSame([true, false], [$this->circleSource($owner, 1)['eligible'], $this->circleSource($owner, 2)['eligible']]);   // Circle 2 needs 2
    }

    public function test_withdrawal_sends_five_percent_to_the_company_and_ten_to_the_activation_fund(): void
    {
        $member = $this->member($this->root, activated: true);
        $this->wallets->transfer('test:income', $this->wallets->system(DemoAccountType::ClubFund), $this->wallets->wallet($member),
            LedgerCategory::Royalty, '60.00', null, null, $member, 'Test royalty');

        // The income arrives in full; starting credits are not income and cannot be withdrawn
        $summary = $this->wallets->summary($member);
        $this->assertSame([60.0, 60.0, 0.0], [$summary['received'], $summary['available'], $summary['withdrawn']]);
        // A bonus gives no Club Fund share (config magicor.withdrawal.bonus_club_percent = 0): 5% / 10% / 85%
        $this->assertSame(['amount' => '2.50', 'club_share' => '0.00', 'company_fee' => '0.13', 'activation_share' => '0.25', 'net_amount' => '2.12'], app(WithdrawalService::class)->split('2.50', '0'));

        $company = $this->balance(DemoAccountType::Company);
        $this->actingAs($member)->get('/withdraw')->assertOk()->assertSee('at least 1 eligible Direct Sponsor');   // T&C 1: no direct yet
        $this->post('/withdraw')->assertSessionHas('error');
        $this->assertSame(0, Withdrawal::count());
        $this->direct($member);

        // Client 2026-12-14: every withdrawal is exactly 50 demo USDT, with no amount to type
        $this->get('/withdraw')->assertOk()->assertSee('Available to withdraw')->assertSee('exactly 50.00 demo USDT')->assertSee('NOT REAL USDT');
        $this->post('/withdraw')->assertRedirect('/withdraw')->assertSessionHas('success');

        // A bonus has no Club Fund share (config), so 5% / 10% / 85% of 50.00
        $withdrawal = Withdrawal::sole();
        $this->assertSame(['50.00', '2.50', '5.00', '42.50'], [$withdrawal->amount, $withdrawal->company_fee, $withdrawal->activation_share, $withdrawal->net_amount]);
        $this->assertSame([2.5, 5.0, 42.5], [round($this->balance(DemoAccountType::Company) - $company, 2), $this->balance($member, 'activationWallet'), $this->balance(DemoAccountType::Withdrawn)]);
        $summary = $this->wallets->summary($member);
        $this->assertSame([10.0, 50.0, 42.5, 2.5, 5.0], [$summary['available'], $summary['withdrawn'], $summary['net'], $summary['company_fee'], $summary['activation_share']]);
        $this->post('/withdraw')->assertSessionHas('error');   // less than 50 left, and no new direct
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);

        // Not for the admin, and not for members who are not active
        $this->actingAs(User::factory()->superAdmin()->create())->post('/withdraw')->assertForbidden();
        $this->actingAs($this->member())->get('/withdraw')->assertRedirect();
    }

    /** Client 2026-12-07: the member sees how every income was made, and where it went on withdrawal. */
    public function test_dashboard_and_withdraw_page_show_where_the_income_came_from(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner, activated: true);                         // one activated direct: Circle 1 pays
        $this->earn($owner, 1, 3);                                      // Recycle 3, position 1: your income 5, in full to the wallet
        $this->earn($owner, 1, 2);                                      // Recycle 2, position 1: Club Fund by the PDF rule

        $sources = app(\App\Services\Wallet\IncomeSourceService::class)->forMember($owner);
        $row = fn (int $recycle) => collect($sources['boards'])->firstWhere(fn ($r) => $r['level'] === 1 && $r['recycle'] === $recycle);
        $this->assertEquals([5, 0, 0], [$row(3)['income'], $row(3)['club_rule'], $row(3)['club_half']]);   // in full; split on withdrawal (2026-12-07)
        $this->assertEquals([0, 5, 0], [$row(2)['income'], $row(2)['club_rule'], $row(2)['club_half']]);
        $summary = $this->wallets->summary($owner);
        $this->assertEqualsWithDelta($summary['circle'], $sources['totals']['board_income'], 0.001);
        $this->assertEqualsWithDelta($summary['received'] + $sources['totals']['club_half'] + $sources['totals']['activation'], $sources['totals']['gross'], 0.001);

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Income Overview', 'How your income is made', 'Recycle 2', 'Recycle 3', 'Your Magic Tables', 'From the Club Fund'])
            ->assertSee('Club Fund (PDF position)');

        // The withdraw page shows what can be asked for after the 50% Club Fund share (client 2026-12-07)
        $income = app(\App\Services\Wallet\WithdrawableIncomeService::class);
        $quote = fn () => app(WithdrawalService::class)->quote($income->summary($owner->fresh()));
        $available = (float) $quote()['available'];
        $this->get('/withdraw')->assertOk()->assertSee('Available to withdraw')->assertSee('After Club Fund share')
            ->assertSee(number_format($available, 2));

        // Client 2026-12-14: less than 50 demo USDT cannot be withdrawn
        $this->post('/withdraw')->assertSessionHas('error');
        $this->assertSame(0, Withdrawal::count());
    }

    /** An activated, active direct without a join (no placement income for the sponsor). */
    private function direct(User $sponsor): User
    {
        return User::factory()->create(['sponsor_id' => $sponsor->id, 'is_active' => true,
            'activation_status' => \App\Enums\ActivationStatus::Active, 'activated_at' => now()->subMinute()]);
    }

    /** Terms & Conditions 1, client 2026-12-11: the first withdrawal needs at least 1 eligible direct sponsor. */
    public function test_first_withdrawal_needs_one_eligible_direct_sponsor(): void
    {
        $member = $this->member($this->root, activated: true);
        $this->wallets->transfer('test:royalty', $this->wallets->system(DemoAccountType::ClubFund), $this->wallets->wallet($member),
            LedgerCategory::Royalty, '120.00', null, null, $member, 'Test royalty');
        $income = app(\App\Services\Wallet\WithdrawableIncomeService::class);

        // No direct: every income, bonuses included, is on hold; the service refuses even without the page
        $this->assertTrue($income->summary($member)['first_withdrawal_blocked']);
        $this->assertSame('0.00', $income->summary($member)['withdrawable']);
        $this->assertSame('0.00', app(WithdrawalService::class)->quote($income->summary($member))['available']);
        try {
            app(WithdrawalService::class)->withdraw($member);
            $this->fail('The first withdrawal was allowed without a direct sponsor.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('at least 1 eligible Direct Sponsor', $e->getMessage());
        }

        $this->actingAs($member)->get('/withdraw')->assertOk()->assertSee('at least 1 eligible Direct Sponsor')->assertSee('stays on hold');
        $this->post('/withdraw')->assertSessionHas('error');
        $this->assertSame(0, Withdrawal::count());

        // A registered but not activated direct does not count
        $this->member($member);
        $this->assertTrue($income->summary($member)['first_withdrawal_blocked']);

        // One activated direct: the held income can be withdrawn
        $direct = $this->direct($member);
        $this->assertFalse($income->summary($member)['first_withdrawal_blocked']);
        app(WithdrawalService::class)->withdraw($member->fresh());
        $this->assertSame(1, Withdrawal::count());

        // Client 2026-12-14: the next withdrawal needs a NEW direct, one that activated after this withdrawal
        $this->assertTrue($income->summary($member)['new_direct_blocked']);
        try {
            app(WithdrawalService::class)->withdraw($member->fresh());
            $this->fail('The second withdrawal was allowed without a new direct sponsor.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('new eligible Direct Sponsor', $e->getMessage());
        }
        $this->get('/withdraw')->assertOk()->assertSee('new eligible Direct Sponsor');
        $this->assertSame(1, Withdrawal::count());
$this->travel(2)->minutes();
$this->direct($member);
        
        $this->assertFalse($income->summary($member)['new_direct_blocked']);
        app(WithdrawalService::class)->withdraw($member->fresh());
        $this->assertSame(2, Withdrawal::count());
        $this->assertTrue($income->summary($member)['new_direct_blocked']);   // and again a new one for the third
    }

    /** Client 2026-12-11: Circle 2 income waits until 2 activated directs; then all of it can be withdrawn, 50% to the Club Fund. */
    public function test_circle_two_income_waits_for_two_directs_then_half_goes_to_the_club_fund(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner, activated: true);                         // 1 direct: enough for Circle 1, not for Circle 2
        $this->earn($owner, 2, 3);                                      // Circle 2 income: 10
        $this->earn($owner, 2, 5);                                      // and another 10

        $income = app(\App\Services\Wallet\WithdrawableIncomeService::class);
        $circle2 = fn () => collect($income->circles($owner->fresh()))->firstWhere('level', 2);
        $this->assertSame(['On hold', '20.00', '0.00', '10.00', '10.00'], [$circle2()['status'], $circle2()['pending'], $circle2()['withdrawable'], $circle2()['club_on_withdrawal'], $circle2()['yours_on_withdrawal']]);
        $this->actingAs($owner)->get('/circle-eligibility')->assertOk()->assertSee('On hold')->assertSee('needs 1 more direct');

        $this->member($owner, activated: true);                         // the second direct
        $this->assertSame(['Withdrawable', '20.00'], [$circle2()['status'], $circle2()['withdrawable']]);
        $this->get('/circle-eligibility')->assertOk()->assertSee('Withdrawable');

        // Client 2026-12-14: 20.00 is less than the fixed 50.00, so nothing can be withdrawn yet
        $quote = app(\App\Services\Wallet\WithdrawalService::class)->quote($income->summary($owner->fresh()));
        $this->assertSame(['25.00', false], [$quote['income_gross'], $quote['can_withdraw']]);
        try {
            app(\App\Services\Wallet\WithdrawalService::class)->withdraw($owner->fresh());
            $this->fail('Less than 50 must not be withdrawn.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('exactly 50.00', $e->getMessage());
        }
    }

    public function test_a_member_activates_another_id_with_the_activation_fund(): void
    {
        $payer = $this->member($this->root, activated: true);
        $target = $this->member($this->root);
        $joins = app(MemberJoinService::class);

        // Test 7: not enough in the Activation Fund, nothing changes
        $entries = DemoLedgerEntry::count();
        try {
            $joins->activateFor($payer, $target, 'activation');
            $this->fail('An empty fund must not pay.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Activation Fund has 0.00', $e->getMessage());
        }
        $this->assertSame([$entries, false], [DemoLedgerEntry::count(), $target->refresh()->isActivated()]);

        // Tests 8 and 9: paid by the payer, joined as the target, under the target's own sponsor
        $this->fund($payer, '5.00');
        $joins->activateFor($payer, $target, 'activation');
        $join = DemoLedgerEntry::where('category', LedgerCategory::JoinEntry)->where('source_user_id', $target->id)->sole();
        $this->assertSame([$payer->id, DemoAccountType::ActivationWallet, '5.00'], [$join->fromAccount->user_id, $join->fromAccount->type, $join->amount]);
        $this->assertSame([true, $this->root->id, 0.0], [$target->refresh()->isActivated(), $target->sponsor_id, $this->balance($payer, 'activationWallet')]);
        // The target's own starting credits were not used for the activation; they paid the target's Magic Table 1 seat
        $this->assertSame(0, DemoLedgerEntry::where('category', LedgerCategory::JoinEntry)->where('from_account_id', $this->wallets->wallet($target)->id)->count());

        // Test 10: an active ID cannot be activated again, and nothing is taken
        $this->fund($payer, '6.00');
        $this->expectException(DomainException::class);
        try {
            $joins->activateFor($payer, $target, 'activation');
        } finally {
            $this->assertSame(6.0, $this->balance($payer, 'activationWallet'));
        }
    }

    public function test_activation_page_lookup_form_dashboard_and_admin_pages(): void
    {
        $payer = $this->member($this->root, activated: true);
        $target = $this->member($this->root);
        $this->fund($payer, '5.00');
        $this->actingAs($payer);

        $this->get('/activation-fund')->assertOk()->assertSee('Activate an ID')->assertSee('Available balance')->assertSee('5.00');
        $this->getJson('/activation-fund/lookup?id='.$target->id)->assertJson(['found' => true, 'name' => $target->name, 'obstacle' => null]);
        $this->getJson('/activation-fund/lookup?id='.$payer->id)->assertJson(['found' => true, 'obstacle' => 'Your ID is already active.']);
        $this->getJson('/activation-fund/lookup?id=999999')->assertJson(['found' => false]);

        // Test 12: a second click (or a second request) cannot activate twice or take twice
        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertRedirect('/activation-fund')->assertSessionHas('success');
        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertSessionHas('error');
        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'bank'])->assertSessionHasErrors('source');
        $this->assertSame(1, DemoLedgerEntry::where('category', LedgerCategory::JoinEntry)->where('source_user_id', $target->id)->count());

        // Dashboard in the order of the phone picture; Circle Eligibility has its own page
        $this->get('/dashboard')->assertOk()->assertSeeInOrder(['Welcome back,', 'Referral Link', 'My Wallet', 'Withdrawable', 'Income Overview', 'Circle overview', 'Magic Table Progress', 'Activation Fund', 'SIMULATION ONLY'])
            ->assertDontSee('Quick Actions')->assertDontSee('Club Fund of the platform')
            ->assertDontSee('Recent Records')->assertDontSee('Your directs');
        $this->get('/circle-eligibility')->assertOk()->assertSee('Circle Eligibility')->assertSee('0 / 1')->assertSee('0 / 15')->assertSee('On withdrawal: Club Fund 50%');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertForbidden();
        $this->get('/admin/activation-fund')->assertOk()->assertSee('Activation history')->assertSee($target->name);
        $this->get('/admin/circle-eligibility')->assertOk()->assertSee($payer->name);
        foreach (['not_eligible', 'eligible', 'hold', 'released'] as $status) {
            $this->get("/admin/circle-eligibility?status={$status}&circle=1")->assertOk();
        }
        $this->get('/admin/circle-eligibility?status=x')->assertSessionHasErrors('status');
        $this->actingAs($payer)->get('/admin/circle-eligibility')->assertForbidden();
    }
}
