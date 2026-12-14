<?php

namespace Tests\Feature\Circle;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\CircleMembership;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Referral\RootUserService;
use App\Services\Wallet\CompanyAccountService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CompanyAccountSeeder;
use Database\Seeders\RootUserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

/**
 * Root → Company Account → registration → 5 USDT demo join → positions → distribution → wallets → history.
 */
class DemoCircleFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
        $this->seed(RootUserSeeder::class);
        $this->root = app(RootUserService::class)->getRootUser();
    }

    private function member(User $sponsor, string $name): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['sponsor_id' => $sponsor->id])->save();
        app(DemoCreditService::class)->welcome($user);

        return $user;
    }

    private function press(User $user)
    {
        return $this->actingAs($user)->post('/circles/join');
    }

    private function joined(User $sponsor, string $name): User
    {
        $member = $this->member($sponsor, $name);
        $this->press($member)->assertRedirect('/circles/1')->assertSessionHas('success');

        return $member->refresh();
    }

    private function wallet(User $user): array
    {
        return app(DemoWalletService::class)->summary($user);
    }

    private function systems(): array
    {
        return app(CompanyAccountService::class)->systemBalances();
    }

    private function company(): float
    {
        return app(CompanyAccountService::class)->balance();
    }

    public function test_seeders_create_the_root_board_and_one_company_account(): void
    {
        $this->seed([RootUserSeeder::class, CompanyAccountSeeder::class, CompanyAccountSeeder::class]);

        $this->assertNull($this->root->sponsor_id);
        $this->assertSame(1, $this->root->circleMemberships()->count());
        $this->assertSame(1, DemoAccount::where('type', DemoAccountType::Company->value)->count());
        $this->assertNull(DemoAccount::where('type', DemoAccountType::Company->value)->value('user_id'), 'The company is not a member');

        // The root has no sponsor, so its own joining amount went to the Company Account. The root's wallet is separate.
        $this->assertSame(5.0, $this->company());
        $this->assertSame(0.0, $this->wallet($this->root)['balance']);
    }

    public function test_join_button_places_the_id_and_pays_by_position(): void
    {
        $a = $this->joined($this->root, 'Member A');
        $this->assertSame([0.0, 5.0], [$this->systems()['magic_table'], $this->systems()['club_fund']]);   // seat 1 of the root's Table 1
        $this->assertSame(0.0, $this->wallet($this->root)['balance']);

        $this->joined($this->root, 'Member B');
        $this->assertSame(5.0, $this->wallet($this->root)['circle']);     // root position 2: returned amount

        $this->joined($this->root, 'Member C');                          // root position 3: recycle, no sponsor → company
        $this->assertSame(10.0, $this->company());
        $this->assertSame(1, $this->root->circleMemberships()->max('recycle_no'));

        $this->assertSame(1, $a->circleMemberships()->count());
        $this->assertSame(0.0, $this->systems()['circulation']);
    }

    public function test_hold_upgrade_and_club_fund_balances(): void
    {
        foreach (range(1, 4) as $i) {
            $this->joined($this->root, "M{$i}");
        }
        $this->assertSame(5.0, $this->wallet($this->root)['held']);       // Recycle 1 position 1

        $this->joined($this->root, 'M5');                                 // position 2: 5 + 5 pays for Circle 2
        $this->assertSame(0.0, $this->wallet($this->root)['held']);
        $this->assertSame(20.0, $this->company());                        // join 5 + recycle 5 + Circle 2 entry 10: the root has no sponsor
        $this->assertSame(0.0, $this->systems()['pending_rules']);
        $this->assertTrue(CircleMembership::where('user_id', $this->root->id)->whereHas('circle', fn ($q) => $q->where('level', 2))->exists());

        $this->joined($this->root, 'M6');
        $this->joined($this->root, 'M7');                                 // Recycle 2 position 1
        $this->assertSame(10.0, $this->systems()['club_fund']);           // Recycle 2 position 1, and seat 1 of the root's Magic Table
        $this->assertSame(5.0, $this->wallet($this->root)['received']);   // the returned amount; the root's table has one seat so far
    }

    public function test_every_demo_credit_is_accounted_for_in_a_larger_tree(): void
    {
        $members = [$this->root];
        foreach (range(1, 45) as $i) {
            $members[] = $this->joined($members[intdiv($i - 1, 4)], "T{$i}");
        }

        $systems = $this->systems();
        $inWallets = collect($members)->sum(fn (User $m) => $this->wallet($m)['balance'] + $this->wallet($m)['held']);

        $this->assertSame(0.0, $systems['circulation']);
        $funds = app(FundFlowService::class)->platformSummary();   // + circle income on hold and the members' Activation Funds
        $tableCredits = (float) DemoLedgerEntry::where('idempotency_key', 'like', 'credit:table:%')->sum('amount');   // Magic Table seats (2026-12-06)
        $this->assertSame(46 * 5.0 + $tableCredits, round($this->company() + $systems['club_fund'] + $systems['activation_fund'] + $systems['magic_table'] + $systems['pending_rules'] + $inWallets + $funds['held_income'] + $funds['activation_wallets'], 2));
        $this->assertGreaterThan(0, $inWallets);

        // Displayed totals equal the raw entries.
        $account = app(DemoWalletService::class)->wallet($this->root);
        $this->assertEquals(DemoLedgerEntry::where('to_account_id', $account->id)->whereNotIn('category', \App\Enums\LedgerCategory::notIncome())->sum('amount'), $this->wallet($this->root)['received']);   // demo credits are not income
    }

    public function test_second_click_changes_nothing(): void
    {
        $member = $this->joined($this->root, 'Clicker');
        $entries = DemoLedgerEntry::count();

        $this->press($member)->assertRedirect('/dashboard')->assertSessionHas('error', 'Your ID is already active.');

        $this->assertSame($entries, DemoLedgerEntry::count());
        $this->assertSame(1, $member->circleMemberships()->count());
    }

    public function test_who_cannot_join(): void
    {
        $this->post('/circles/join')->assertRedirect('/login');
        $this->press(User::factory()->superAdmin()->create())->assertForbidden();
        $this->press(User::factory()->create())->assertSessionHas('error', 'This account has no sponsor, so it cannot join.');

        $waiting = $this->member($this->root, 'Not Joined');
        $child = $this->member($waiting, 'Child');
        $this->press($child)->assertSessionHas('error', 'Your sponsor Not Joined has not joined Circle 1 yet. You can activate after they do.');
        $this->assertSame(0, $child->circleMemberships()->count());

    }

    public function test_amounts_sent_by_the_browser_are_ignored(): void
    {
        $member = $this->member($this->root, 'Cheater');
        $this->actingAs($member)->post('/circles/join', ['amount' => 9999, 'sponsor_id' => $member->id, 'circle' => 15, 'position' => 2]);

        $this->assertSame(5.0, (float) DemoLedgerEntry::where('source_user_id', $member->id)->where('category', LedgerCategory::JoinEntry->value)->sole()->amount);
        $this->assertSame($this->root->id, $member->fresh()->sponsor_id);
        $this->assertSame(1, $member->circleMemberships()->with('circle')->sole()->circle->level);
    }

    public function test_ledger_entries_are_permanent_and_never_repeated(): void
    {
        $this->joined($this->root, 'Someone');
        $entry = DemoLedgerEntry::latest('id')->first();

        foreach ([fn () => $entry->update(['amount' => 1]), fn () => $entry->delete()] as $change) {
            try {
                $change();
                $this->fail('Entry should be permanent');
            } catch (LogicException) {
                $this->assertNotNull($entry->fresh());
            }
        }

        $this->expectException(QueryException::class);
        DemoLedgerEntry::create($entry->replicate()->getAttributes());
    }

    public function test_old_waiting_upgrades_are_released_once(): void
    {
        foreach (range(1, 5) as $i) {
            $this->joined($this->root, "U{$i}");
        }
        $company = $this->company();

        // Put the data back to how it was before the rule: 10 waiting, nothing at the company.
        $pending = app(DemoWalletService::class)->system(DemoAccountType::PendingRules);
        DemoLedgerEntry::where('category', LedgerCategory::CircleUpgrade->value)->toBase()->update(['to_account_id' => $pending->id]);
        DemoLedgerEntry::where('category', LedgerCategory::CompanyAllocation->value)->where('amount', 10)->toBase()->delete();
        DB::table('circle_placement_events')->where('kind', 'upgrade_entry')->delete();
        $this->assertSame([10.0, 0.0], [$this->systems()['pending_rules'], $this->systems()['circulation']]);

        $this->artisan('magicor:release-upgrades')->expectsOutputToContain('1 waiting')->assertSuccessful();
        $this->assertSame([0.0, 0.0], [$this->systems()['pending_rules'], $this->systems()['circulation']]);
        $this->assertSame($company, $this->company());

        $this->artisan('magicor:release-upgrades')->expectsOutputToContain('0 waiting')->assertSuccessful();
        $this->assertSame($company, $this->company());
    }

    public function test_wallet_screen_filters_and_privacy(): void
    {
        $a = $this->joined($this->root, 'Wallet A');
        $this->joined($this->root, 'Wallet B');

        $this->actingAs($this->root)->get('/wallet')->assertOk()
            ->assertSee('SIMULATION ONLY: no real money')->assertSee('Returned amount')->assertSee('Wallet B')->assertSee('DEMO-');
        $this->get('/wallet?category=circle_income')->assertOk()->assertSee('No transactions found.');
        $this->get('/wallet?circle=2')->assertSee('No transactions found.');
        $this->get('/wallet?from='.now()->addDay()->format('Y-m-d'))->assertSee('No transactions found.');
        $this->get('/wallet?from='.now()->format('Y-m-d').'&to='.now()->format('Y-m-d'))->assertSee('Returned amount');
        $this->get('/wallet?circle=99')->assertSessionHasErrors('circle');

        // A sees only their own joining entry.
        $this->actingAs($a)->get('/wallet')->assertOk()->assertSee('Circle 1 joined with demo credits')->assertDontSee('Wallet B')->assertDontSee('Returned amount: 5 USDT');
        $this->get('/admin/company')->assertForbidden();
    }

    public function test_company_screen_and_board_show_where_amounts_went(): void
    {
        foreach (['X', 'Y', 'Z'] as $name) {
            $this->joined($this->root, "Person {$name}");
        }

        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/company')->assertOk()
            ->assertSee('No Sponsor 1 above MAGICOR Root')->assertSee('Position 3')->assertSee('Ledger balances')->assertSee('10.00');

        $this->actingAs($this->root)->get('/dashboard')->assertOk()->assertSee('Income Overview')->assertSee('My Wallet')->assertDontSee('Recent Records')->assertDontSee('ACTIVATE ID');
        $this->actingAs($this->member($this->root, 'New'))->get('/dashboard')->assertDontSee('ACTIVATE ID')
            ->assertSee('Circle 1 is activated with a 5 USDT payment')->assertDontSee('is not active');

        $x = User::where('name', 'Person X')->sole();
        $this->joined($x, 'Child of X');
        $this->actingAs($x)->get('/circles/1')->assertOk()->assertSee('Child of X')->assertSee('MAGICOR Root');
    }
}