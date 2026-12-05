<?php

namespace Tests\Feature\Circle;

use App\Enums\CircleEventType;
use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PositionAction;
use App\Enums\PositionStatus;
use App\Livewire\Admin\CircleSimulator;
use App\Livewire\Circles\MyCircles;
use App\Models\Circle;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use App\Services\Circle\CircleSimulationService;
use Database\Seeders\CircleSeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Audit of the Circle module (2026-12-01): business rules, side effects and security.
 */
class CircleModuleAuditTest extends TestCase
{
    use RefreshDatabase;

    private CircleSimulationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        $this->service = app(CircleSimulationService::class);
    }

    private function board(User $user, int $level, int $recycle): CircleMembership
    {
        return CircleMembership::where('user_id', $user->id)->where('recycle_no', $recycle)
            ->whereHas('circle', fn ($q) => $q->where('level', $level))->firstOrFail();
    }

    private function fillBoard(CircleMembership $board): void
    {
        foreach (range(1, 3) as $_) {
            $this->service->fillNextPosition($board);
        }
    }

    /** Join and run Circle 1 from the first board up to and including Recycle 22. */
    private function runCircleOneThroughRecycle22(): User
    {
        $user = User::factory()->create();
        $this->service->enroll($user);

        foreach (range(0, 22) as $recycle) {
            $this->fillBoard($this->board($user, 1, $recycle));
        }

        return $user;
    }

    // ---- Step 2: business rules ------------------------------------------------------------

    public function test_every_membership_has_exactly_three_positions(): void
    {
        $this->runCircleOneThroughRecycle22();

        $this->assertGreaterThan(20, CircleMembership::count());
        CircleMembership::withCount('positions')->get()->each(
            fn ($m) => $this->assertSame(3, $m->positions_count, "Board {$m->id}")
        );
        $this->assertSame(0, CirclePosition::whereNotIn('position_no', [1, 2, 3])->count());
    }

    public function test_higher_circles_cannot_be_started_manually(): void
    {
        $user = User::factory()->create();
        $this->service->enroll($user);

        // Only Circle 1 exists until Recycle 1 position 2 is filled.
        $this->assertSame([1], $user->circleMemberships()->with('circle')->get()->pluck('circle.level')->unique()->values()->all());

        // The service exposes no way to choose a circle; the only entry point is enroll() (Circle 1).
        $public = collect((new ReflectionClass(CircleSimulationService::class))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->map->getName()->reject(fn ($n) => $n === '__construct')->sort()->values()->all();
        $this->assertSame(['enroll', 'fill', 'fillNextPosition'], $public);

        // The admin component is view only: no join, fill or circle actions (client decision 2026-12-01).
        $component = new ReflectionClass(CircleSimulator::class);
        $actions = collect($component->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn ($m) => $m->getFileName() === $component->getFileName())   // own methods, not pagination trait helpers
            ->map->getName()->sort()->values()->all();
        $this->assertSame(['mount', 'render', 'selectUser', 'updatedSearch'], $actions);
    }

    public function test_recycle_rules_on_real_boards_through_recycle_22(): void
    {
        $user = $this->runCircleOneThroughRecycle22();
        $outcome = fn (int $recycle, int $pos) => $this->board($user, 1, $recycle)->positions()->where('position_no', $pos)->first();

        // Recycle 1
        $this->assertSame(PositionAction::HeldForUpgrade, $outcome(1, 1)->action);
        $this->assertSame(PositionAction::StartNextCircle, $outcome(1, 2)->action);
        $this->assertSame(PositionAction::NextRecycle, $outcome(1, 3)->action);

        // Recycles 2–5
        $this->assertSame(PositionAction::ClubFund, $outcome(2, 1)->action);
        $this->assertSame("ID goes to Sponsor 1's board (direct sponsor)", $outcome(2, 2)->outcome);
        $this->assertSame(PositionAction::MemberIncome, $outcome(3, 1)->action);
        $this->assertSame("ID goes to Downline 1's board (first member under you)", $outcome(3, 2)->outcome);
        $this->assertSame("ID goes to Sponsor 2's board (sponsor's sponsor)", $outcome(4, 2)->outcome);
        $this->assertSame("ID goes to Downline 2's board (2 levels down)", $outcome(5, 2)->outcome);

        // Recycles 6–21: Sponsor 3, Downline 3 … Sponsor 10, Downline 10 (Poster p.10); position 1 alternates.
        foreach (range(6, 21) as $r) {
            $this->assertSame($r % 2 === 0 ? PositionAction::SponsorPlacement : PositionAction::DownlinePlacement, $outcome($r, 2)->action, "R{$r} pos 2");
            $this->assertSame($r % 2 === 0 ? PositionAction::ClubFund : PositionAction::MemberIncome, $outcome($r, 1)->action, "R{$r} pos 1");
        }

        // Recycle 22 onwards
        $this->assertSame(PositionAction::ClubFund, $outcome(22, 1)->action);
        $this->assertSame(PositionAction::MemberIncome, $outcome(22, 2)->action);
        $this->assertSame(PositionAction::NextRecycle, $outcome(22, 3)->action);
        $this->assertSame(MembershipStatus::Active, $this->board($user, 1, 23)->status);
    }

    public function test_circle_fifteen_holds_then_pays_club_fund_and_activation_fund_and_never_upgrades(): void
    {
        $user = User::factory()->create();
        $circle15 = Circle::where('level', 15)->firstOrFail();
        $board = CircleMembership::create([
            'user_id' => $user->id, 'circle_id' => $circle15->id, 'recycle_no' => 1,
            'status' => MembershipStatus::Active, 'started_via' => MembershipSource::Recycle, 'started_at' => now(),
        ]);
        $board->positions()->createMany([['position_no' => 1], ['position_no' => 2], ['position_no' => 3]]);

        $p1 = $this->service->fillNextPosition($board);
        $p2 = $this->service->fillNextPosition($board);
        $p3 = $this->service->fillNextPosition($board);

        $this->assertSame([PositionAction::MemberIncome, PositionAction::MemberIncome, PositionAction::NextRecycle], [$p1->action, $p2->action, $p3->action]);
        $this->assertSame(['81920.00', '81920.00'], [$p1->amount, $p2->amount]);
        // No activated direct referral yet: both amounts wait (client 2026-12-05)
        $wallets = app(\App\Services\Wallet\DemoWalletService::class);
        $wallet = $wallets->summary($user);
        $this->assertEquals([0, 0, 163840, 0], [$wallet['balance'], $wallet['circle'], $wallet['circle_held'], $wallet['activation_balance']]);
        $this->assertSame([true, true], \App\Models\CircleHeldIncome::where('user_id', $user->id)->pluck('circle_fifteen_rule')->all());

        // Circle 15 needs 15 activated directs: 14 are not enough. With 15, each half to the Club Fund and half to the
        // owner's Activation Fund, never to the member, and only once
        $direct = fn () => User::factory()->create(['sponsor_id' => $user->id, 'activation_status' => 'active', 'activated_at' => now()]);
        $eligibility = app(\App\Services\Circle\CircleEligibilityService::class);
        foreach (range(1, 14) as $i) {
            $direct();
        }
        $this->assertSame(0, $eligibility->releaseFor($user));
        $direct();
        $this->assertSame([2, 0], [$eligibility->releaseFor($user), $eligibility->releaseFor($user)]);
        $wallet = $wallets->summary($user);
        $this->assertEquals([0, 0, 0, 81920], [$wallet['balance'], $wallet['circle'], $wallet['circle_held'], $wallet['activation_balance']]);
        $this->assertEquals(81920, $wallets->balance($wallets->system(\App\Enums\DemoAccountType::ClubFund)));
        $this->assertEquals(0, app(\App\Services\Wallet\CompanyAccountService::class)->systemBalances()['pending_rules']);
        $this->assertSame(2, $user->circleMemberships()->where('circle_id', $circle15->id)->where('status', MembershipStatus::Active)->sole()->recycle_no);   // recycles go on
        $user->forceFill(['activation_status' => 'active'])->save();
        $this->actingAs($user)->get('/circles/15')->assertOk()->assertSee('This is the last circle.')->assertSee('Your income: 81,920 USDT');
        $this->assertSame(16, Circle::max('level') + 1);
        $this->assertSame(0, CircleMembership::whereHas('circle', fn ($q) => $q->where('level', '>', 15))->count());
        $this->assertSame(0, CircleEvent::where('type', CircleEventType::AutoUpgrade->value)->count());
    }

    public function test_first_board_records_the_expected_events(): void
    {
        $user = User::factory()->create();
        $this->fillBoard($this->service->enroll($user));

        $counts = CircleEvent::where('user_id', $user->id)->get()->countBy(fn ($e) => $e->type->value)->all();

        $this->assertEquals([
            'joined' => 1,
            'position_filled' => 3,
            'magic_table_triggered' => 1,
            'recycle_started' => 1,
            'board_completed' => 1,
        ], $counts);
        // The sponsor placement of position 3 is returned as a follow-up and carried out by CirclePlacementService.
    }

    // ---- Step 3: side effects ----------------------------------------------------------------

    public function test_a_failed_step_is_fully_rolled_back(): void
    {
        $user = User::factory()->create();
        $this->fillBoard($this->service->enroll($user));
        $recycleOne = $this->board($user, 1, 1);
        $this->service->fillNextPosition($recycleOne);   // position 1: hold

        $eventsBefore = CircleEvent::count();
        Circle::where('level', 2)->delete();              // force the upgrade side effect to fail

        try {
            $this->service->fillNextPosition($recycleOne);
            $this->fail('Expected the upgrade to fail');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }

        $this->assertSame(PositionStatus::Available, $recycleOne->positions()->where('position_no', 2)->first()->status);
        $this->assertSame($eventsBefore, CircleEvent::count());
        $this->assertSame(MembershipStatus::Active, $recycleOne->fresh()->status);
    }

    public function test_completed_board_cannot_be_filled_and_positions_cannot_be_filled_twice(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);
        $this->fillBoard($board);

        $this->assertSame(3, $board->positions()->whereNotNull('filled_at')->count());
        $this->expectException(DomainException::class);
        $this->service->fillNextPosition($board);
    }

    public function test_database_rejects_duplicate_boards(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);

        $this->expectException(QueryException::class);
        CircleMembership::create([
            'user_id' => $user->id, 'circle_id' => $board->circle_id, 'recycle_no' => 0,
            'status' => MembershipStatus::Active, 'started_via' => MembershipSource::Join, 'started_at' => now(),
        ]);
    }

    public function test_database_rejects_duplicate_positions(): void
    {
        $board = $this->service->enroll(User::factory()->create());

        $this->expectException(QueryException::class);
        $board->positions()->create(['position_no' => 1]);
    }

    public function test_upgrades_and_recycles_never_duplicate_boards(): void
    {
        $user = $this->runCircleOneThroughRecycle22();
        $this->fillBoard($this->board($user, 2, 0));
        $this->fillBoard($this->board($user, 2, 1));

        $groups = CircleMembership::where('user_id', $user->id)->get()->groupBy(fn ($m) => $m->circle_id.'-'.$m->recycle_no);
        $this->assertTrue($groups->every(fn ($g) => $g->count() === 1));
        $this->assertSame(1, $user->circleMemberships()->whereHas('circle', fn ($q) => $q->where('level', 2))->where('recycle_no', 0)->count());
        $this->assertSame(1, $user->circleMemberships()->whereHas('circle', fn ($q) => $q->where('level', 3))->count());
    }

    public function test_pending_rules_never_carry_an_amount(): void
    {
        $this->runCircleOneThroughRecycle22();

        $this->assertSame(0, CirclePosition::where('status', PositionStatus::RulePending->value)->whereNotNull('amount')->count());
        $this->assertSame(0, CircleEvent::where('type', CircleEventType::RulePending->value)->whereNotNull('amount')->count());
        $this->assertSame(0, CircleEvent::where('type', CircleEventType::PlacementPending->value)->whereNotNull('amount')->count());
        // Sponsor / downline seats move the ID only (Client Q2).
        $this->assertSame(0, CirclePosition::whereIn('action', ['sponsor_placement', 'downline_placement'])->whereNotNull('amount')->count());
    }

    /** Bug B1: MySQL rejects descriptions over 255 characters (SQLite in tests does not). */
    public function test_every_event_description_fits_the_database_column(): void
    {
        $user = $this->runCircleOneThroughRecycle22();
        $this->fillBoard($this->board($user, 2, 0));

        $longest = CircleEvent::query()->get()->max(fn ($e) => mb_strlen($e->description));
        $this->assertLessThanOrEqual(CircleEvent::DESCRIPTION_MAX, $longest);
        $this->assertLessThanOrEqual(255, CirclePosition::query()->get()->max(fn ($p) => mb_strlen((string) $p->outcome)));
    }

    // ---- Step 4: security ----------------------------------------------------------------------

    public function test_filler_must_be_an_active_normal_user(): void
    {
        $board = $this->service->enroll(User::factory()->create());

        foreach ([User::factory()->inactive()->create(), User::factory()->superAdmin()->create()] as $filler) {
            try {
                $this->service->fillNextPosition($board, $filler);
                $this->fail('Expected DomainException');
            } catch (DomainException) {
                $this->assertSame(0, $board->positions()->whereNotNull('filled_at')->count());
            }
        }
    }

    public function test_members_only_see_their_own_records(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Member']);
        $bob = User::factory()->create(['name' => 'Bob Member']);
        $filler = User::factory()->create(['name' => 'Zed Filler']);
        $board = $this->service->enroll($alice);
        $this->service->fillNextPosition($board, $filler);

        Livewire::actingAs($alice)->test(MyCircles::class)->assertSee('by Zed Filler');
        Livewire::actingAs($bob)->test(MyCircles::class)->assertDontSee('Zed Filler')->assertSee('No circle activity yet.');
    }

    public function test_normal_user_cannot_run_any_simulation_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/circles')->assertForbidden();
        Livewire::actingAs($user)->test(CircleSimulator::class)->assertForbidden();
        $this->assertFalse($user->can('create', CircleMembership::class));
    }

    public function test_inactive_user_cannot_join(): void
    {
        $this->expectException(DomainException::class);
        $this->service->enroll(User::factory()->inactive()->create());
    }
}
