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
use App\Services\Circle\CircleEligibilityService;
use App\Services\Circle\CircleSimulationService;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\RootUserService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\RootUserSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Circle income rules of the client, 2026-12-05: hold until one activated direct, then half to the member and half
 * to the Club Fund; 5% / 10% of every income; the members' own Activation Funds. SIMULATION ONLY.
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

    /** A board whose position 1 is "Your income" (Circle 1, Recycle 3). */
    private function incomeBoard(User $owner, int $level = 1, int $recycle = 3): CircleMembership
    {
        $board = CircleMembership::create([
            'user_id' => $owner->id, 'circle_id' => Circle::where('level', $level)->value('id'), 'recycle_no' => $recycle,
            'status' => MembershipStatus::Active, 'started_via' => MembershipSource::Recycle, 'started_at' => now(),
        ]);
        $board->positions()->createMany([['position_no' => 1], ['position_no' => 2], ['position_no' => 3]]);

        return $board;
    }

    private function member(?User $sponsor = null, bool $activated = false): User
    {
        $user = User::factory()->create(['sponsor_id' => ($sponsor ?? $this->root)->id]);
        app(DemoCreditService::class)->welcome($user);

        if ($activated) {
            app(MemberJoinService::class)->join($user, $sponsor ?? $this->root, fromWallet: true);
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

    public function test_income_without_a_direct_is_held_and_released_exactly_once(): void
    {
        $owner = $this->member();
        $club = $this->balance(DemoAccountType::ClubFund);
        $position = app(CircleSimulationService::class)->fillNextPosition($this->incomeBoard($owner));

        // Test 1: no activated direct, the whole 5 waits
        $this->assertSame(['hold', '5.00'], [CircleHeldIncome::sole()->status, CircleHeldIncome::sole()->amount]);
        $this->assertSame([0.0, 5.0, $club], [$this->balance($owner), $this->balance(DemoAccountType::HeldIncome), $this->balance(DemoAccountType::ClubFund)]);
        $this->assertSame('On hold', DemoLedgerEntry::where('category', LedgerCategory::CircleIncomeHeld)->sole()->statusLabel());

        // Test 11: the same seat processed again changes nothing
        $entries = DemoLedgerEntry::count();
        app(\App\Services\Circle\CircleDistributionService::class)->distributePosition($position->membership, $position);
        $this->assertSame($entries, DemoLedgerEntry::count());

        // Test 2: the first activated direct releases it: 2.50 to the member (less 5% and 10%), 2.50 to the Club Fund
        $this->member($owner, activated: true);
        $held = CircleHeldIncome::sole();
        $this->assertSame([CircleHeldIncome::RELEASED, 'Released'], [$held->status, $held->ledgerEntry->statusLabel()]);
        $summary = $this->wallets->summary($owner);
        $this->assertEquals([2.5, 0.13, 0.25, 2.12, 0.0], [$summary['circle'], $summary['company_fee'], $summary['activation_share'], $summary['net'], $summary['circle_held']]);
        $this->assertSame(0.0, $this->balance(DemoAccountType::HeldIncome));
        $this->assertSame(2.5, round(DemoLedgerEntry::where('category', LedgerCategory::CircleClubShare)->whereHas('membership', fn ($q) => $q->where('user_id', $owner->id))->sum('amount'), 2));
        $this->assertSame(0, app(CircleEligibilityService::class)->releaseFor($owner));
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    public function test_one_direct_qualifies_every_circle_with_a_record_for_each(): void
    {
        $owner = $this->member();
        foreach ([1, 2] as $level) {
            app(CircleSimulationService::class)->fillNextPosition($this->incomeBoard($owner, $level));
        }
        $this->assertSame(2, CircleHeldIncome::onHold()->count());

        $direct = $this->member($owner, activated: true);

        // Answer 3.1 b: one activated direct for all 15 circles, each circle with its own record
        $this->assertSame(0, CircleHeldIncome::onHold()->count());
        $this->assertSame([$direct->id, $direct->id], CircleReferralEligibility::where('user_id', $owner->id)->orderBy('circle_id')->pluck('direct_referral_user_id')->all());
        $this->assertSame(7.5, $this->wallets->summary($owner)['circle']);   // halves of 5 and 10

        // Now eligible: new income is split at once, nothing waits
        app(CircleSimulationService::class)->fillNextPosition($this->incomeBoard($owner, 1, 5));
        $this->assertSame([0, 10.0], [CircleHeldIncome::onHold()->count(), $this->wallets->summary($owner)['circle']]);
    }

    public function test_a_direct_that_is_only_registered_does_not_count(): void
    {
        $owner = $this->member();
        $this->member($owner);   // registered, not activated
        app(CircleSimulationService::class)->fillNextPosition($this->incomeBoard($owner));

        $this->assertSame(1, CircleHeldIncome::onHold()->count());
        $this->assertNull(app(CircleEligibilityService::class)->qualify($owner, Circle::first()));
    }

    public function test_every_income_gives_five_percent_to_the_company_and_ten_percent_to_the_activation_fund(): void
    {
        $member = $this->member($this->root, activated: true);
        $company = $this->balance(DemoAccountType::Company);
        $this->wallets->transfer('test:income', $this->wallets->system(DemoAccountType::ClubFund), $this->wallets->wallet($member),
            LedgerCategory::Royalty, '10.00', null, null, $member, 'Test royalty');
        $this->wallets->transfer('test:income', $this->wallets->system(DemoAccountType::ClubFund), $this->wallets->wallet($member),
            LedgerCategory::Royalty, '10.00', null, null, $member, 'Sent twice');

        $this->assertSame([0.5, 1.0], [round($this->balance(DemoAccountType::Company) - $company, 2), $this->balance($member, 'activationWallet')]);
        $this->assertSame(1, DemoLedgerEntry::where('category', LedgerCategory::IncomeCompanyFee)->count());

        // Given demo credits are not income
        $this->wallets->giveCredits('test:credit', $member, 5, 'Credits');
        $this->assertSame(1, DemoLedgerEntry::where('category', LedgerCategory::IncomeCompanyFee)->count());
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
        $this->assertSame(5.0, $this->balance($target));   // the target's own starting credits are untouched

        // Test 10: an active ID cannot be activated again, and nothing is taken
        $this->fund($payer, '6.00');
        $this->expectException(DomainException::class);
        try {
            $joins->activateFor($payer, $target, 'activation');
        } finally {
            $this->assertSame(6.0, $this->balance($payer, 'activationWallet'));
        }
    }

    public function test_activation_page_lookup_and_form(): void
    {
        $payer = $this->member($this->root, activated: true);
        $target = $this->member($this->root);
        $this->fund($payer, '5.00');
        $this->actingAs($payer);

        $this->get('/activation-fund')->assertOk()->assertSee('Activate an ID')->assertSee('Available balance')->assertSee('5.00');
        $this->getJson('/activation-fund/lookup?id='.$target->id)->assertJson(['found' => true, 'name' => $target->name, 'obstacle' => null]);
        $this->getJson('/activation-fund/lookup?id='.$payer->id)->assertJson(['found' => true, 'obstacle' => 'Your ID is already active.']);
        $this->getJson('/activation-fund/lookup?id=999999')->assertJson(['found' => false]);

        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertRedirect('/activation-fund')->assertSessionHas('success');
        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertSessionHas('error');   // a second click
        $this->post('/activation-fund', ['user_id' => $target->id, 'source' => 'bank'])->assertSessionHasErrors('source');
        $this->assertSame(1, DemoLedgerEntry::where('category', LedgerCategory::JoinEntry)->where('source_user_id', $target->id)->count());

        $this->get('/dashboard')->assertOk()->assertSee('Main Wallet')->assertSee('Company 5%')->assertSee('Activation Fund 10%')
            ->assertSee('Your income 85%')->assertSee('Withdraw (closed)')->assertSee('Club Fund of the platform');
        $this->get('/circle-eligibility')->assertOk()->assertSee('Circle Eligibility')->assertSee('1 activated direct')->assertSee('NOT ELIGIBLE');

        // Not for the admin or for members who are not active
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/activation-fund', ['user_id' => $target->id, 'source' => 'activation'])->assertForbidden();
        $this->get('/admin/activation-fund')->assertOk()->assertSee('Activation history')->assertSee($target->name);
        $this->get('/admin/circle-eligibility')->assertOk()->assertSee($payer->name);
        $this->get('/admin/circle-eligibility?status=not_eligible&circle=1')->assertOk();
        $this->get('/admin/circle-eligibility?status=x')->assertSessionHasErrors('status');
        $this->actingAs($payer)->get('/admin/circle-eligibility')->assertForbidden();
    }
}
