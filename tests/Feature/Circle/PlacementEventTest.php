<?php

namespace Tests\Feature\Circle;

use App\Enums\PlacementSource;
use App\Enums\PlacementStatus;
use App\Enums\PositionAction;
use App\Models\CircleMembership;
use App\Models\CirclePlacementEvent;
use App\Models\CirclePosition;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Models\WaitingPlacement;
use App\Services\Circle\CirclePlacementService;
use App\Services\Circle\CircleRecycleRuleService;
use App\Services\Circle\PendingPlacement;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\RecycleDemoSeeder;
use Database\Seeders\RootUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * Every ID that moves to another board leaves one event: whose ID, from where, to where, and what became of it.
 */
class PlacementEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
    }

    private function root(): User
    {
        $this->seed(RootUserSeeder::class);

        return User::where('join_sequence', 1)->sole();
    }

    private function join(User $sponsor, string $name): User
    {
        $member = User::factory()->create(['name' => $name]);
        app(MemberJoinService::class)->join($member, $sponsor);

        return $member->refresh();
    }

    private function assertBalanced(): void
    {
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
    }

    /** TEST 1 to 9 of the brief: the rule of every recycle, by name. */
    public function test_rule_service_returns_the_confirmed_schedule(): void
    {
        $rules = new CircleRecycleRuleService;

        $this->assertSame(['held_for_upgrade', 'start_next_circle', 'next_recycle'], $rules->getRecycleRule(1));
        foreach (range(2, 21) as $recycle) {
            $even = $recycle % 2 === 0;
            $n = intdiv($recycle, 2);
            $this->assertSame($even ? PositionAction::ClubFund : PositionAction::MemberIncome, $rules->getPositionOneAction($recycle));
            $this->assertSame([$even ? $n : null, $even ? null : $n], [$rules->getSponsorDestination($recycle), $rules->getDownlineDestination($recycle)], "Recycle {$recycle}");
            $this->assertFalse($rules->isUnlimitedRecycle($recycle));
        }
        foreach ([22, 23, 24, 1000000] as $recycle) {
            $this->assertTrue($rules->isUnlimitedRecycle($recycle));
            $this->assertSame([PositionAction::ClubFund, PositionAction::MemberIncome, PositionAction::NextRecycle],
                [$rules->getPositionOneAction($recycle), $rules->getPositionTwoAction($recycle), $rules->getPositionThreeAction($recycle)]);
            $this->assertNull($rules->getSponsorDestination($recycle) ?? $rules->getDownlineDestination($recycle));
            $this->assertSame($recycle + 1, $rules->getNextRecycleNumber($recycle));
        }
    }

    /** TEST 10 to 12: the owner's ID takes the first empty position, and the destination's own rule applies. */
    public function test_every_handoff_up_to_recycle_23_has_one_complete_event(): void
    {
        $this->seed(RecycleDemoSeeder::class);
        $sponsors = User::pluck('sponsor_id', 'id')->all();
        $handoffs = [PositionAction::SponsorPlacement, PositionAction::DownlinePlacement, PositionAction::NextRecycle];

        foreach (CirclePosition::whereIn('action', $handoffs)->with('membership')->get() as $seat) {
            $event = CirclePlacementEvent::where('source_position_id', $seat->id)->sole();
            // Client 2026-12-08: owner_id is the board owner whose line counts; the ID that moves is the one that filled the seat
            $this->assertSame($seat->membership->user_id, $event->owner_id);
            $this->assertSame($seat->filled_by_user_id, $event->incoming_user_id);

            if ($event->status === PlacementStatus::Placed) {
                $landed = $event->destinationPosition;
                $this->assertSame([$event->incoming_user_id, $event->destination_owner_id], [$landed->filled_by_user_id, $landed->membership->user_id]);
                $this->assertSame((new CircleRecycleRuleService)->getRecycleRule($landed->membership->recycle_no)[$landed->position_no - 1],
                    $landed->action->value.(str_contains($landed->action->value, '_placement') ? ':'.intdiv($landed->membership->recycle_no, 2) : ''));
            }
        }

        // First empty position: a later position is never filled before an earlier one of the same board.
        foreach (CircleMembership::with('positions')->get() as $board) {
            $filled = $board->positions->map(fn ($p) => $p->filled_at !== null)->all();
            $this->assertSame(collect($filled)->sortDesc()->values()->all(), $filled);
        }

        $this->assertSame(0, CirclePlacementEvent::where('kind', PlacementSource::SponsorLevel)->where('target_n', '>', 10)->count());
        $this->assertSame($sponsors, User::pluck('sponsor_id', 'id')->all());
        $this->assertBalanced();
    }

    /** TEST 14 and 16. */
    public function test_the_same_event_is_never_carried_out_twice(): void
    {
        $root = $this->root();
        $s = $this->join($root, 'S');
        foreach (range(1, 3) as $i) {
            $this->join($s, "Child {$i}");
        }
        $event = CirclePlacementEvent::where('owner_id', $s->id)->where('kind', PlacementSource::SponsorRecycle)->sole();
        $state = fn () => [CirclePlacementEvent::count(), DemoLedgerEntry::count(), CirclePosition::whereNotNull('filled_at')->count()];
        $before = $state();

        $again = new PendingPlacement($s, 1, 1, PlacementSource::SponsorRecycle, $event->sourceBoard, $event->sourcePosition);
        $this->assertSame(0, app(CirclePlacementService::class)->process($again));
        $this->assertSame($before, $state());

        foreach ([fn () => $event->update(['reason' => 'x']), fn () => $event->delete()] as $change) {
            try {
                $change();
                $this->fail('A finished placement is history');
            } catch (LogicException) {
                $this->assertNull($event->fresh()->reason);
            }
        }
    }

    /** TEST 15: an error in the middle of a chain leaves nothing behind. */
    public function test_a_failed_chain_is_rolled_back_completely(): void
    {
        $root = $this->root();
        $s = $this->join($root, 'S');
        $this->join($s, 'Child 1');
        $this->join($s, 'Child 2');
        $state = fn () => [CirclePlacementEvent::count(), DemoLedgerEntry::count(), CircleMembership::count(), CirclePosition::whereNotNull('filled_at')->count(), User::whereNotNull('join_sequence')->count()];
        $before = $state();

        // The third child fills S's board; S's own ID then goes to the root. Break exactly that step.
        CirclePlacementEvent::creating(fn (CirclePlacementEvent $e) => $e->kind !== PlacementSource::SponsorRecycle ?: throw new RuntimeException('broken'));
        try {
            $this->join($s, 'Child 3');
            $this->fail('Expected the join to fail');
        } catch (RuntimeException $e) {
            $this->assertSame('broken', $e->getMessage());
        } finally {
            CirclePlacementEvent::flushEventListeners();
            CirclePlacementEvent::clearBootedModels();
        }

        $this->assertSame($before, $state());
        $this->assertBalanced();

        $third = User::where('name', 'Child 3')->sole();
        app(MemberJoinService::class)->join($third, $s);   // works on the next try
        $this->assertSame($before[4] + 1, $state()[4]);
    }

    /** TEST 16: a chain that reaches the limit waits and goes on with the next activation. */
    public function test_a_chain_stopped_by_the_limit_continues_later(): void
    {
        $root = $this->root();
        $s = $this->join($root, 'S');
        $this->join($s, 'Child 1');
        $this->join($s, 'Child 2');

        config(['magicor.max_placement_steps' => 1]);
        $this->join($s, 'Child 3');                        // one step: S's own ID still has to go to the root
        $waiting = WaitingPlacement::sole();
        $event = CirclePlacementEvent::where('status', PlacementStatus::Waiting)->sole();
        $this->assertSame([CirclePlacementService::LIMIT_REASON, $s->id], [$waiting->reason, $event->owner_id]);
        $this->assertBalanced();

        config(['magicor.max_placement_steps' => 1000]);
        $this->join($root, 'Somebody else');
        $this->assertNotNull($waiting->fresh()->resolved_at);
        $this->assertSame([PlacementStatus::Placed, $root->id], [$event->fresh()->status, $event->fresh()->destination_owner_id]);
        $this->assertBalanced();
    }

    public function test_waiting_and_company_placements_are_recorded_with_their_reason(): void
    {
        $root = $this->root();
        $company = CirclePlacementEvent::sole();           // the root has no sponsor
        $this->assertSame([PlacementStatus::Company, null, $root->id], [$company->status, $company->destination_owner_id, $company->incoming_user_id]);   // the root's own ID on joining
        $this->assertStringContainsString('No Sponsor 1', $company->reason);

        config(['magicor_recycle.boards.0' => ['club_fund', 'downline_placement:2', 'next_recycle']]);
        $a = $this->join($root, 'A');
        $b = $this->join($a, 'B');
        $this->join($a, 'C');                              // nobody is under B yet
        $event = CirclePlacementEvent::where('status', PlacementStatus::Waiting)->sole();
        $this->assertSame([$a->id, 'Downline 2', null], [$event->owner_id, $event->targetLabel(), $event->processed_at]);

        $d = $this->join($b, 'D');
        $event->refresh();
        $this->assertSame([PlacementStatus::Placed, $d->id], [$event->status, $event->destination_owner_id]);
        $this->assertNull($event->reason);
    }

    public function test_admin_reports(): void
    {
        $this->seed(RecycleDemoSeeder::class);
        $member = User::where('email', RecycleDemoSeeder::MEMBER_EMAIL)->sole();
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $this->get('/admin/reports')->assertOk()->assertSee('Sponsor placements')->assertSee('Personal circle income');
        $this->get('/admin/reports/placements?kind=downline_level&search='.$member->id)->assertOk()->assertSee('Downline 10')->assertDontSee('Sponsor 10');
        $this->get('/admin/reports/placements?kind=nonsense')->assertSessionHasErrors('kind');
        $this->get('/admin/reports/placements?status=waiting')->assertOk();
        $this->get('/admin/reports/upgrades?search=%23'.$member->id)->assertOk()->assertSee('Recycle Demo Member')->assertSee('Circle 2');

        $event = CirclePlacementEvent::where('owner_id', $member->id)->where('kind', PlacementSource::SponsorLevel)->where('target_n', 3)->sole();
        $this->get("/admin/reports/placements/{$event->id}")->assertOk()->assertSee('Source board')->assertSee('Destination board')->assertSee('Upline 3')->assertSee('Recycle 6');
        $this->get("/admin/users/{$member->id}/placements")->assertOk()->assertSee('Sponsor 10');
        $this->get("/admin/users/{$member->id}/upgrades")->assertOk()->assertSee('Circle 2');
        $this->get("/admin/circles/{$member->id}/1?recycle=6")->assertOk()->assertSee('Recycle 6')->assertSee('moved on with the ID');
        $this->get("/admin/circles/{$member->id}/1?recycle=999")->assertNotFound();

        $this->get("/admin/users/{$member->id}/dashboard")->assertOk()->assertSee('Read only')->assertSee('Recycle Demo Member')->assertDontSee('ACTIVATE ID');
        $this->get("/admin/users/{$admin->id}/dashboard")->assertNotFound();
        $this->get('/admin/users?search=%23'.$member->id)->assertOk()->assertSee('Recycle Demo Member')->assertDontSee('Upline 9');
        $paid = CirclePlacementEvent::has('ledgerEntries')->firstOrFail();   // its amount stayed on the new seat
        $this->assertStringContainsString($paid->reference(), $this->get('/admin/funds/export')->streamedContent());
    }

    public function test_member_sees_only_own_placements_and_upgrades(): void
    {
        $this->seed(RecycleDemoSeeder::class);
        $member = User::where('name', 'Upline 5')->sole();
        $this->actingAs($member);

        $this->get('/placements')->assertOk()->assertDontSee('Upline 1 ');
        foreach (app(\App\Services\Circle\CirclePlacementReportService::class)->placements([], $member)->items() as $event) {
            $this->assertContains($member->id, [$event->owner_id, $event->destination_owner_id]);
        }
        $this->get('/upgrades')->assertOk();
        $this->get('/dashboard')->assertOk()->assertDontSee('Read only');

        foreach (['/admin/reports', '/admin/reports/placements', '/admin/reports/placements/1', '/admin/reports/upgrades', "/admin/users/{$member->id}/dashboard", "/admin/users/{$member->id}/placements"] as $url) {
            $this->get($url)->assertForbidden();
        }
        auth()->logout();
        $this->get('/placements')->assertRedirect('/login');
    }
}
