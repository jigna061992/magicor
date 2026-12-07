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

    public function test_circle_income_waits_until_the_owner_has_as_many_directs_as_the_circle(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->earn($owner, 3);   // Circle 3: 20 USDT

        // No direct yet: the whole 20 waits (test 1)
        $this->assertSame(['hold', '20.00'], [CircleHeldIncome::sole()->status, CircleHeldIncome::sole()->amount]);
        $this->assertEquals([0, 20], [$this->wallets->summary($owner)['circle'], $this->balance(DemoAccountType::HeldIncome)]);
        $this->assertSame('On hold', DemoLedgerEntry::where('category', LedgerCategory::CircleIncomeHeld)->sole()->statusLabel());

        // The same seat processed again changes nothing (test 11)
        $position = CircleHeldIncome::sole()->position;
        $entries = DemoLedgerEntry::count();
        app(CircleDistributionService::class)->distributePosition($position->membership, $position);
        $this->assertSame($entries, DemoLedgerEntry::count());

        // Two directs are not enough for Circle 3
        $this->member($owner, activated: true);
        $this->member($owner, activated: true);
        $this->assertSame([CircleHeldIncome::HOLD, 0], [CircleHeldIncome::sole()->status, CircleReferralEligibility::where('circle_id', Circle::where('level', 3)->value('id'))->count()]);

        // The third releases it exactly once (test 2): 10 to the owner, 10 to the Club Fund
        $third = $this->member($owner, activated: true);
        $held = CircleHeldIncome::sole();
        $this->assertSame([CircleHeldIncome::RELEASED, 'Released'], [$held->status, $held->ledgerEntry->statusLabel()]);
        // (the directs' IDs also filled the owner's own first board: its returned amount is not part of this rule)
        $circleIncome = (float) DemoLedgerEntry::where('category', LedgerCategory::CircleIncome)->whereHas('toAccount', fn ($q) => $q->where('user_id', $owner->id))->sum('amount');
        $this->assertSame([10.0, 0.0, 0.0], [$circleIncome, $this->wallets->summary($owner)['circle_held'], $this->balance(DemoAccountType::HeldIncome)]);
        $this->assertSame(10.0, round((float) DemoLedgerEntry::where('category', LedgerCategory::CircleClubShare)->whereHas('membership', fn ($q) => $q->where('user_id', $owner->id))->sum('amount'), 2));
        $this->assertSame([3, $third->id], [CircleReferralEligibility::sole()->directs_required, CircleReferralEligibility::sole()->direct_referral_user_id]);
        $this->assertSame(0, app(CircleEligibilityService::class)->releaseFor($owner));
        // (No platform balance check here: the test board got its seat without a join, so circulation is not back to zero.
        //  Real joins are checked in DemoCircleFlowTest and RecycleFlowTest.)
    }

    public function test_each_circle_needs_its_own_number_of_directs(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner, activated: true);   // one direct
        $this->earn($owner, 1);
        $this->earn($owner, 2);

        // Test 3: Circle 1 is paid at once (5 → 2.50 each), Circle 2 waits for a second direct
        $this->assertSame([2.5, 10.0], [$this->wallets->summary($owner)['circle'], $this->wallets->summary($owner)['circle_held']]);
        $this->assertSame([2], CircleHeldIncome::onHold()->with('circle')->get()->pluck('circle.level')->all());

        $this->member($owner, activated: true);
        $this->assertSame([7.5, 0.0], [$this->wallets->summary($owner)['circle'], $this->wallets->summary($owner)['circle_held']]);
        $this->assertSame([1, 2], CircleReferralEligibility::where('user_id', $owner->id)->orderBy('directs_required')->pluck('directs_required')->all());
    }

    public function test_registered_inactive_or_deactivated_directs_do_not_count(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner);   // registered, not activated
        $this->earn($owner, 1);
        $this->assertSame(1, CircleHeldIncome::onHold()->count());

        // A direct who is activated but switched off does not count either; switched on again, the income is released
        $direct = $this->member($owner, activated: true);
        $this->assertSame(0, CircleHeldIncome::onHold()->count());
        $this->earn($owner, 2, 5);
        $this->assertSame(1, CircleHeldIncome::onHold()->count());   // Circle 2 needs 2
    }

    public function test_withdrawal_sends_five_percent_to_the_company_and_ten_to_the_activation_fund(): void
    {
        $member = $this->member($this->root, activated: true);
        $this->wallets->transfer('test:income', $this->wallets->system(DemoAccountType::ClubFund), $this->wallets->wallet($member),
            LedgerCategory::Royalty, '10.00', null, null, $member, 'Test royalty');

        // The income arrives in full; starting credits are not income and cannot be withdrawn
        $summary = $this->wallets->summary($member);
        $this->assertSame([10.0, 10.0, 0.0], [$summary['received'], $summary['available'], $summary['withdrawn']]);
        $this->assertSame(['amount' => '2.50', 'company_fee' => '0.13', 'activation_share' => '0.25', 'net_amount' => '2.12'], app(WithdrawalService::class)->split('2.50'));

        $company = $this->balance(DemoAccountType::Company);
        $this->actingAs($member)->get('/withdraw')->assertOk()->assertSee('Available to withdraw')->assertSee('You receive 85%')->assertSee('NOT REAL USDT');
        $this->post('/withdraw', ['amount' => '10.01'])->assertSessionHas('error');
        $this->post('/withdraw', ['amount' => '-1'])->assertSessionHasErrors('amount');
        $this->post('/withdraw', ['amount' => '1.234'])->assertSessionHasErrors('amount');
        $this->post('/withdraw', ['amount' => '10'])->assertRedirect('/withdraw')->assertSessionHas('success');

        $withdrawal = Withdrawal::sole();
        $this->assertSame(['10.00', '0.50', '1.00', '8.50'], [$withdrawal->amount, $withdrawal->company_fee, $withdrawal->activation_share, $withdrawal->net_amount]);
        $this->assertSame([0.5, 1.0, 8.5], [round($this->balance(DemoAccountType::Company) - $company, 2), $this->balance($member, 'activationWallet'), $this->balance(DemoAccountType::Withdrawn)]);
        $summary = $this->wallets->summary($member);
        $this->assertSame([0.0, 10.0, 8.5, 0.5, 1.0], [$summary['available'], $summary['withdrawn'], $summary['net'], $summary['company_fee'], $summary['activation_share']]);
        $this->post('/withdraw', ['amount' => '0.01'])->assertSessionHas('error');   // nothing left
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);

        // Not for the admin, and not for members who are not active
        $this->actingAs(User::factory()->superAdmin()->create())->post('/withdraw', ['amount' => '1'])->assertForbidden();
        $this->actingAs($this->member())->get('/withdraw')->assertRedirect();
    }

    /** Client 2026-12-07: the member sees how every income was made, and where it went on withdrawal. */
    public function test_dashboard_and_withdraw_page_show_where_the_income_came_from(): void
    {
        $owner = $this->member($this->root, activated: true);
        $this->member($owner, activated: true);                         // one activated direct: Circle 1 pays
        $this->earn($owner, 1, 3);                                      // Recycle 3, position 1: your income 5 → 2.50 + 2.50 Club Fund
        $this->earn($owner, 1, 2);                                      // Recycle 2, position 1: Club Fund by the PDF rule

        $sources = app(\App\Services\Wallet\IncomeSourceService::class)->forMember($owner);
        $row = fn (int $recycle) => collect($sources['boards'])->firstWhere(fn ($r) => $r['level'] === 1 && $r['recycle'] === $recycle);
        $this->assertEquals([2.5, 0, 2.5], [$row(3)['income'], $row(3)['club_rule'], $row(3)['club_half']]);
        $this->assertEquals([0, 5, 0], [$row(2)['income'], $row(2)['club_rule'], $row(2)['club_half']]);
        $summary = $this->wallets->summary($owner);
        $this->assertEqualsWithDelta($summary['circle'], $sources['totals']['board_income'], 0.001);
        $this->assertEqualsWithDelta($summary['received'] + $sources['totals']['club_half'] + $sources['totals']['activation'], $sources['totals']['gross'], 0.001);

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Income Overview', 'How your income is made', 'Recycle 2', 'Recycle 3', 'Your Magic Tables', 'From the Club Fund'])
            ->assertSee('Club Fund (PDF position)');

        $available = $summary['available'];
        $this->get('/withdraw')->assertOk()->assertSee('Where your income went')
            ->assertSee('2. To the Club Fund: 50% of your circle income')->assertSee('6. Available to withdraw now')
            ->assertSee(number_format($available, 2));

        // Less than the available amount can be withdrawn; the page then shows it as withdrawn
        $this->post('/withdraw', ['amount' => '1.00'])->assertRedirect();
        $after = $this->wallets->summary($owner->fresh());
        $this->assertEqualsWithDelta($available - 1, $after['available'], 0.001);
        $this->assertEquals([0.05, 0.10, 0.85], [$after['company_fee'], $after['activation_share'], $after['net']]);
        $this->get('/withdraw')->assertOk()->assertSee('Company 0.05 + Activation Fund 0.10 + you 0.85');
        $this->post('/withdraw', ['amount' => number_format($available, 2, '.', '')])->assertSessionHas('error');   // more than is left: refused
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
        $this->get('/circle-eligibility')->assertOk()->assertSee('Circle Eligibility')->assertSee('0 / 1')->assertSee('15 activated directs');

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
