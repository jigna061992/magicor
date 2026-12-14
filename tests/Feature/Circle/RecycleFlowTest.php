<?php

namespace Tests\Feature\Circle;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Enums\PlacementSource;
use App\Enums\PositionAction;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Models\WaitingPlacement;
use App\Services\Admin\UserManagementService;
use App\Services\Circle\CirclePlacementService;
use App\Services\Circle\CircleRecycleRuleService;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\SponsorResolver;
use App\Services\Wallet\CompanyAccountService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\RecycleDemoSeeder;
use Database\Seeders\RootUserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Circle 1, first board to Recycle 24, through normal joins only. No position is filled by hand.
 */
class RecycleFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
    }

    private function demoMember(): User
    {
        $this->seed(RecycleDemoSeeder::class);

        return User::where('email', RecycleDemoSeeder::MEMBER_EMAIL)->sole();
    }

    private function join(User $sponsor, string $name): User
    {
        $member = User::factory()->create(['name' => $name]);
        app(MemberJoinService::class)->join($member, $sponsor);

        return $member->refresh();
    }

    private function seat(User $owner, int $recycle, int $position): CirclePosition
    {
        return CircleMembership::where('user_id', $owner->id)->where('recycle_no', $recycle)
            ->whereHas('circle', fn ($q) => $q->where('level', 1))->sole()
            ->positions()->where('position_no', $position)->sole();
    }

    private function assertLedgerBalances(): void
    {
        $summary = app(FundFlowService::class)->platformSummary();
        $systems = app(CompanyAccountService::class)->systemBalances();

        $this->assertTrue($summary['balanced'], json_encode($summary));
        // 5 per join, plus the demo credits given for Magic Table seats (client 2026-12-06)
        $tableCredits = (float) DemoLedgerEntry::where('idempotency_key', 'like', 'credit:table:%')->sum('amount');
        $this->assertSame(User::whereNotNull('join_sequence')->count() * 5.0 + $tableCredits, $summary['joined']);
        $this->assertSame([0.0, 0.0], [$systems['circulation'], $systems['magic_table']]);
    }

    public function test_every_position_from_the_first_board_to_recycle_23_goes_where_the_posters_say(): void
    {
        $member = $this->demoMember();
        $people = app(SponsorResolver::class);
        $expected = [
            0 => ['magic_table_start', 'returned_amount'],
            1 => ['held_for_upgrade', 'start_next_circle'],
        ];
        foreach (range(2, 23) as $recycle) {
            $expected[$recycle] = match (true) {
                $recycle >= 22 => ['club_fund', 'member_income'],
                $recycle % 2 === 0 => ['club_fund', 'sponsor_placement'],
                default => ['member_income', 'downline_placement'],
            };
        }

        foreach ($expected as $recycle => [$first, $second]) {
            $one = $this->seat($member, $recycle, 1);
            $two = $this->seat($member, $recycle, 2);
            $three = $this->seat($member, $recycle, 3);

            $this->assertSame([$first, $second, 'next_recycle'], [$one->action->value, $two->action->value, $three->action->value], "Recycle {$recycle}");

            // Position 1 and an income position 2: where the 5 went. Client 2026-12-07: "Your income" goes to the wallet in full;
            // it is split (50% Club Fund) only when it is withdrawn.
            foreach ([$one, $two] as $seat) {
                $paid = $seat->ledgerEntries()->whereNotIn('category', [LedgerCategory::IncomeCompanyFee, LedgerCategory::IncomeActivationShare])
                    ->get()->map(fn ($e) => [$e->category->value, $e->toAccount->type, $e->toAccount->user_id, $e->amount])->sortBy(0)->values()->all();
                $expectedPaid = match ($seat->action) {
                    PositionAction::ClubFund => [['club_fund', DemoAccountType::ClubFund, null, '5.00']],
                    PositionAction::ReturnedAmount => [['returned_amount', DemoAccountType::Wallet, $member->id, '5.00']],
                    PositionAction::MemberIncome => [['circle_income', DemoAccountType::Wallet, $member->id, '5.00']],
                    default => null,
                };
                if ($expectedPaid) {
                    $this->assertEquals($expectedPaid, $paid, "Recycle {$recycle} position {$seat->position_no}");
                }
            }

            // Recycles 2 to 21, position 2: the ID sits on the board of exactly Sponsor N or Downline N.
            if ($recycle >= 2 && $recycle <= 21) {
                $n = intdiv($recycle, 2);
                $target = $recycle % 2 === 0 ? $people->sponsorAt($member, $n) : $people->downlineAt($member, $n);
                $this->assertNotNull($target, "Recycle {$recycle}");
                $this->assertSame($target->id, $two->landedAt->membership->user_id, "Recycle {$recycle}");
                $this->assertSame($two->filled_by_user_id, $two->landedAt->filled_by_user_id);   // client 2026-12-08: the filler's ID moves
            }

            // Position 3 of every board: the ID goes to the direct sponsor, and the next recycle exists.
            $this->assertSame($member->sponsor_id, $three->landedAt->membership->user_id, "Recycle {$recycle} position 3");
            $this->assertSame(PlacementSource::SponsorRecycle, $three->landedAt->source);
            $this->assertNotNull(CircleMembership::where('user_id', $member->id)->where('recycle_no', $recycle + 1)->first());
        }

        // Sponsor 10 was the root: the top of the tree.
        $this->assertTrue($people->sponsorAt($member, 10)->isRoot());
        $this->assertSame('Downline 10', $people->downlineAt($member, 10)->name);
        $this->actingAs($member)->get('/referrals')->assertOk()->assertSee('Sponsor and Downline line')->assertSee('Upline 2')->assertSee('Downline 2');
        $this->assertLedgerBalances();

        // First board 5 + Recycles 3, 5 … 21 (ten) + Recycles 22 and 23 = 65, as in Report §8 plus the two later recycles.
        // Since 2026-12-07 every income stays whole in the wallet until it is withdrawn: 5 + 12 × 5 = 65, nothing to the Club Fund yet.
        $circleIncome = DemoLedgerEntry::whereHas('toAccount', fn ($q) => $q->where('user_id', $member->id)->where('type', 'wallet'))
            ->whereNotNull('circle_position_id')->whereHas('circle', fn ($q) => $q->where('level', 1))->sum('amount');
        $this->assertSame(65.0, (float) $circleIncome);
        $this->assertSame(0.0, (float) DemoLedgerEntry::where('category', LedgerCategory::CircleClubShare)->whereHas('membership', fn ($q) => $q->where('user_id', $member->id))->sum('amount'));
    }

    public function test_rules_come_from_the_config_file(): void
    {
        config(['magicor_recycle.boards.2' => ['member_income', 'club_fund', 'next_recycle']]);
        $rules = new CircleRecycleRuleService;

        $this->assertSame(PositionAction::MemberIncome, $rules->resolve(1, '5.00', 2, 1)->action);
        $this->assertCount(22, config('magicor_recycle.boards'));
        $this->assertSame(PositionAction::ClubFund, $rules->resolve(1, '5.00', 5000, 1)->action);
    }

    /** The first board gets a Downline rule here, so a short test can reach a Downline who has not joined yet. */
    public function test_an_id_waits_for_its_downline_and_moves_when_that_person_joins(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        config(['magicor_recycle.boards.0' => ['club_fund', 'downline_placement:2', 'next_recycle']]);

        $a = $this->join($root, 'A');
        $first = $this->join($a, 'Downline 1');             // A position 1
        $other = $this->join($a, 'Second direct');          // A position 2: nobody is under Downline 1 yet

        $waiting = WaitingPlacement::sole();
        // Client 2026-12-08: the ID that waits is the one that filled A's position 2; A is the board owner
        $this->assertSame([$other->id, $a->id, 2, null], [$waiting->member_id, $waiting->origin->user_id, $waiting->target_n, $waiting->resolved_at]);
        $this->assertSame('Waiting', $waiting->ledgerEntry->statusLabel());
        $this->assertSame(5.0, app(FundFlowService::class)->memberSummary($a)['pending']);
        $this->assertLedgerBalances();

        $this->join($other, 'Under the second direct');     // also two levels under A, but not under Downline 1
        $this->assertNull($waiting->fresh()->resolved_at);
        $this->assertNull($this->seat($a, 0, 2)->landedAt);

        // Someone joins under Downline 1: the waiting ID takes a seat on their new board.
        $second = $this->join($first, 'Downline 2');
        $this->assertNotNull($waiting->fresh()->resolved_at);
        $this->assertSame($second->id, $this->seat($a, 0, 2)->landedAt->membership->user_id);
        $this->assertSame('Placed later', $waiting->ledgerEntry->fresh()->statusLabel());
        $this->assertSame(0.0, app(FundFlowService::class)->memberSummary($a)['pending']);
        $this->assertLedgerBalances();

        // Nothing is placed twice.
        $before = DemoLedgerEntry::count();
        $this->assertSame(0, app(CirclePlacementService::class)->placeWaiting());
        $this->assertSame($before, DemoLedgerEntry::count());
    }

    /** Client answer "a", 2026-12-03. */
    public function test_an_inactive_sponsor_is_skipped_for_the_next_active_one_up(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        $s = $this->join($root, 'Sponsor S');
        $m = $this->join($s, 'Member M');
        $users = app(UserManagementService::class);
        $users->toggleStatus($s);
        $before = CirclePosition::whereNotNull('filled_at')->whereHas('membership', fn ($q) => $q->where('user_id', $s->id))->count();

        foreach (range(1, 3) as $i) {
            $this->join($m, "M child {$i}");                // M's first board is full: its ID skips S
        }
        $this->assertSame($root->id, $this->seat($m, 0, 3)->landedAt->membership->user_id);
        $this->assertSame(0, WaitingPlacement::count());

        // Nobody active above: the Company Account.
        $root->forceFill(['is_active' => false])->save();
        foreach (range(4, 6) as $i) {
            $this->join($m, "M child {$i}");
        }
        $this->assertNull($this->seat($m, 1, 3)->landedAt);
        $this->assertSame(DemoAccountType::Company, $this->seat($m, 1, 3)->ledgerEntries()->sole()->toAccount->type);

        // S is active again: it receives the next ID, not the earlier ones.
        $users->toggleStatus($s->fresh());
        $this->assertSame($before, CirclePosition::whereNotNull('filled_at')->whereHas('membership', fn ($q) => $q->where('user_id', $s->id))->count());
        foreach (range(7, 9) as $i) {
            $this->join($m, "M child {$i}");
        }
        $this->assertSame($s->id, $this->seat($m, 2, 3)->landedAt->membership->user_id);
        $this->assertLedgerBalances();
    }

    public function test_a_member_can_activate_under_a_sponsor_who_became_inactive(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        $s = $this->join($root, 'Sponsor S');
        $new = User::factory()->create(['name' => 'New']);
        $new->forceFill(['sponsor_id' => $s->id])->save();
        app(DemoCreditService::class)->welcome($new);
        app(UserManagementService::class)->toggleStatus($s);

        app(MemberJoinService::class)->activate($new);

        $this->assertSame($s->id, $new->fresh()->sponsor_id, 'The sponsor link stays');
        $this->assertSame($root->id, CirclePosition::where('filled_by_user_id', $new->id)->sole()->membership->user_id);
        $this->assertLedgerBalances();
    }

    public function test_an_inactive_downline_is_skipped_for_the_next_active_one_down(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        config(['magicor_recycle.boards.0' => ['club_fund', 'downline_placement:1', 'next_recycle']]);
        $a = $this->join($root, 'A');
        $b = $this->join($a, 'B');                          // A position 1; Downline 1 of A
        $c = $this->join($b, 'C');                          // Downline 2 of A
        app(UserManagementService::class)->toggleStatus($b);

        $this->join($a, 'Second direct');                   // A position 2: B is inactive, so C
        $this->assertSame($c->id, $this->seat($a, 0, 2)->landedAt->membership->user_id);

        // The whole line below X is inactive: the ID waits until an active member joins at its end.
        $x = $this->join($root, 'X');
        $y = $this->join($x, 'Y');
        $y->forceFill(['is_active' => false])->save();
        $xSecond = $this->join($x, 'X second');
        $waiting = WaitingPlacement::sole();
        $this->assertSame([$xSecond->id, $x->id, 1], [$waiting->member_id, $waiting->origin->user_id, $waiting->target_n]);   // client 2026-12-08

        $z = User::factory()->create(['name' => 'Z']);
        $z->forceFill(['sponsor_id' => $y->id])->save();
        app(DemoCreditService::class)->welcome($z);
        app(MemberJoinService::class)->activate($z);

        $this->assertNotNull($waiting->fresh()->resolved_at);
        $this->assertSame($z->id, $this->seat($x, 0, 2)->landedAt->membership->user_id);
        $this->assertLedgerBalances();
    }

    /** Client answer 2a: my sponsor has no Circle 2, so my ID goes to the next sponsor up who has. */
    public function test_an_upgrade_skips_sponsors_who_have_not_reached_that_circle(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        $middle = $this->join($root, 'Middle');
        $a = $this->join($middle, 'A');
        foreach (range(1, 5) as $i) {
            $this->join($a, "Early {$i}");                   // A reaches Circle 2 before anyone above
        }
        $circle2 = fn (User $u) => $u->circleMemberships()->whereHas('circle', fn ($q) => $q->where('level', 2))->first();

        $this->assertNotNull($circle2($a));
        $this->assertNull($circle2($root));
        $this->assertSame(0, WaitingPlacement::count());
        $this->assertTrue(DemoLedgerEntry::where('category', 'company_allocation')->where('amount', 10)
            ->where('description', 'like', 'No active sponsor of A from Sponsor 1 upwards has Circle 2%')->exists());

        foreach (range(1, 5) as $i) {
            $this->join($root, "Root child {$i}");          // now the root has Circle 2, Middle still has not
        }
        $b = $this->join($middle, 'B');
        foreach (range(1, 5) as $i) {
            if ($circle2($middle)) {
                break;
            }
            $this->join($b, "Late {$i}");
        }

        $this->assertNull($circle2($middle));
        $this->assertNotNull($circle2($b));
        $this->assertTrue(CirclePosition::where('filled_by_user_id', $b->id)->where('source', PlacementSource::UpgradeEntry)
            ->sole()->membership->user->is($root));
        $this->assertLedgerBalances();
    }

    /** Client answer 1a: in a higher circle my ID goes to the next one down the line who has that circle, or waits for them. */
    public function test_a_downline_without_the_circle_is_skipped_or_awaited(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        $a = $this->join($root, 'A');
        $b = $this->join($a, 'B');
        $c = $this->join($b, 'C');
        $levelTwo = fn (User $u) => $u->circleMemberships()->whereHas('circle', fn ($q) => $q->where('level', 2))->first();
        $upgrade = function (User $u, string $name) use ($levelTwo) {
            for ($i = 1; $i <= 8 && ! $levelTwo($u); $i++) {
                $this->join($u, "{$name} {$i}");
            }
        };
        $send = function () use ($a, $levelTwo) {
            $board = $levelTwo($a)->load('circle', 'user');
            $wallets = app(\App\Services\Wallet\DemoWalletService::class);
            // Demo credits for a Circle 2 ID that is on its way, as position 2 of Recycle 3 would send it.
            $wallets->transfer('test:'.uniqid(), $wallets->system(DemoAccountType::Issuer), $wallets->system(DemoAccountType::Circulation), \App\Enums\LedgerCategory::JoinEntry, '10.00', $board, null, $a, 'test');
            app(CirclePlacementService::class)->process(new \App\Services\Circle\PendingPlacement($a, 2, 1, PlacementSource::DownlineLevel, $board, $board->positions()->where('position_no', 2)->sole()));
        };
        $upgrade($a, 'Under A');
        $this->assertNull($levelTwo($b));
        $this->assertNull($levelTwo($c));

        // Nobody down the line has Circle 2: the ID waits, also while others join in Circle 1.
        $send();
        $waiting = WaitingPlacement::where('circle_level', 2)->sole();
        $this->assertStringContainsString('has Circle 2 yet', $waiting->reason);
        $this->join($root, 'Somebody else');
        $this->assertNull($waiting->fresh()->resolved_at);

        // C reaches Circle 2 before B: the ID skips B and takes a seat on C's board.
        $upgrade($c, 'Under C');
        $this->assertNull($levelTwo($b));
        $this->assertNotNull($waiting->fresh()->resolved_at);
        $this->assertTrue(CirclePosition::where('filled_by_user_id', $a->id)->where('source', PlacementSource::DownlineLevel)
            ->whereHas('membership.circle', fn ($q) => $q->where('level', 2))->sole()->membership->user->is($c));

        $summary = app(FundFlowService::class)->platformSummary();
        $this->assertTrue($summary['balanced'], json_encode($summary));
        $this->assertSame(0.0, app(CompanyAccountService::class)->systemBalances()['circulation']);
    }

    public function test_the_database_refuses_to_send_one_position_on_twice(): void
    {
        $this->seed(RootUserSeeder::class);
        $root = User::where('join_sequence', 1)->sole();
        $s = $this->join($root, 'S');
        foreach (range(1, 3) as $i) {
            $this->join($s, "Child {$i}");
        }
        $sent = $this->seat($s, 0, 3);
        $this->assertNotNull($sent->landedAt);

        $this->expectException(QueryException::class);
        CirclePosition::where('status', 'available')->firstOrFail()->update(['from_position_id' => $sent->id]);
    }

    public function test_seeding_the_demo_again_changes_nothing(): void
    {
        $this->demoMember();
        $before = [User::count(), DemoLedgerEntry::count(), DemoAccount::count()];
        $this->seed(RecycleDemoSeeder::class);

        $this->assertSame($before, [User::count(), DemoLedgerEntry::count(), DemoAccount::count()]);
    }

    public function test_member_screens_show_recycles_fund_flow_and_club_fund(): void
    {
        $member = $this->demoMember();
        $this->actingAs($member);

        $this->get('/recycles')->assertOk()
            ->assertSee('Go to Recycle 24')->assertSee('Sponsor 10')->assertSee('Downline 10')
            ->assertSee('moved to Upline 1: ')->assertSee('moved to Downline 1: ')->assertSee('moved to Downline 10: ')->assertSee('SIMULATION ONLY');
        $this->get('/recycles?page=2')->assertOk()->assertSee('Recycle 23')->assertSee('Recycle 25')->assertDontSee('id="recycle-22"', false);
        $this->get('/recycles?page=999')->assertOk();
        $this->get('/recycles')->assertOk();   // the paginator remembers the page of the last request

        // Club Fund: Recycles 2, 4 … 22, 23, 24 position 1, plus this member's own Magic Tables.
        $club = app(FundFlowService::class)->clubFund($member, ['circle' => 1]);
        // All pages of the list together (more than one page since half of every income also goes there)
        $all = 0.0;
        foreach (range(1, app(FundFlowService::class)->clubFund($member)->lastPage()) as $page) {
            \Illuminate\Pagination\Paginator::currentPageResolver(fn () => $page);
            $all += app(FundFlowService::class)->clubFund($member)->sum('amount');
        }
        \Illuminate\Pagination\Paginator::currentPageResolver(fn () => 1);
        $this->assertSame($all, app(FundFlowService::class)->memberSummary($member)['club_fund']);
        $this->assertGreaterThanOrEqual(12, $club->total());
        $this->get('/funds/club?recycle=4')->assertOk()->assertSee('Recycle 4')->assertDontSee('Recycle 6 ·');

        $flow = app(FundFlowService::class)->memberFlow($member, ['recycle' => 0, 'circle' => 1]);
        $this->assertTrue($flow->every(fn ($entry) => $entry->membership->recycle_no === 0));
        $this->get('/funds?recycle=0&category=returned_amount')->assertOk()->assertSee('Returned amount');
        $this->get('/funds?recycle=-1')->assertSessionHasErrors('recycle');
    }

    public function test_a_member_sees_only_their_own_money_and_no_admin_screen(): void
    {
        $member = $this->demoMember();
        $late = User::where('name', 'Referral 40')->sole();
        $this->actingAs($late)->get('/recycles')->assertOk();

        foreach (app(FundFlowService::class)->memberFlow($late)->items() as $entry) {
            $mine = $entry->source_user_id === $late->id || $entry->membership->user_id === $late->id || $entry->tablePosition?->magicTable->user_id === $late->id;
            $this->assertTrue($mine, $entry->description);
        }

        foreach (['/admin/funds', '/admin/funds/club', '/admin/funds/export', "/admin/users/{$member->id}/recycles", "/admin/users/{$member->id}/funds", "/admin/users/{$member->id}/club-fund"] as $url) {
            $this->get($url)->assertForbidden();
        }
        auth()->logout();
        $this->get('/recycles')->assertRedirect();
        $this->get('/funds')->assertRedirect();
    }

    public function test_admin_screens_and_csv_export(): void
    {
        $member = $this->demoMember();
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $this->get('/admin/dashboard')->assertOk()->assertSee('Equals the sum of the others');
        $this->get('/admin/funds')->assertOk()->assertSee('Export CSV')->assertSee('Equals the sum of the others');
        $this->get('/admin/funds/club')->assertOk()->assertSee('Club Fund entries')->assertSee('How the Club Fund divides')->assertSee('Company Account');
        $this->get('/admin/users?search=Recycle+Demo')->assertOk()->assertSee('Recycle 24')->assertSee('Upline 1');
        $this->get("/admin/users/{$member->id}/recycles")->assertOk()->assertSee('Recycle Demo Member');
        $this->get("/admin/users/{$member->id}/funds")->assertOk();
        $this->get("/admin/users/{$member->id}/club-fund")->assertOk();
        $this->get("/admin/users/{$admin->id}/recycles")->assertNotFound();

        $csv = $this->get('/admin/funds/export')->assertOk()->streamedContent();
        $this->assertCount(DemoLedgerEntry::count() + 1, explode("\n", trim($csv)));
        $this->assertStringContainsString('SIMULATION ONLY', $csv);

        $club = $this->get('/admin/funds/export?category=club_fund')->streamedContent();
        $this->assertCount(DemoLedgerEntry::where('category', 'club_fund')->count() + 1, explode("\n", trim($club)));
    }

    public function test_a_name_cannot_become_an_excel_formula(): void
    {
        $this->seed(RootUserSeeder::class);
        $this->join(User::where('join_sequence', 1)->sole(), '=HYPERLINK("http://x")');

        $csv = $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/funds/export')->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
    }
}
