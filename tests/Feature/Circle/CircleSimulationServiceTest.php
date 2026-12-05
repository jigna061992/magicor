<?php

namespace Tests\Feature\Circle;

use App\Enums\CircleEventType;
use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PlacementSource;
use App\Enums\PositionStatus;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\User;
use App\Services\Circle\CircleSimulationService;
use Database\Seeders\CircleSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleSimulationServiceTest extends TestCase
{
    use RefreshDatabase;

    private CircleSimulationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        $this->service = app(CircleSimulationService::class);
    }

    public function test_seeder_creates_the_15_documented_circles(): void
    {
        $this->assertSame(
            [5, 10, 20, 40, 80, 160, 320, 640, 1280, 2560, 5120, 10240, 20480, 40960, 81920],
            Circle::orderBy('level')->pluck('amount')->map(fn ($a) => (int) $a)->all()
        );
        $this->assertEquals(163835, Circle::sum('amount'));
    }

    public function test_enrol_creates_circle_one_board_with_three_available_positions(): void
    {
        $user = User::factory()->create();

        $board = $this->service->enroll($user);

        $this->assertSame(1, $board->circle->level);
        $this->assertSame(0, $board->recycle_no);
        $this->assertSame(MembershipSource::Join, $board->started_via);
        $this->assertSame([1, 2, 3], $board->positions()->pluck('position_no')->all());
        $this->assertTrue($board->positions->every(fn ($p) => $p->status === PositionStatus::Available));
        $this->assertDatabaseHas('circle_events', ['user_id' => $user->id, 'type' => CircleEventType::Joined->value]);
    }

    public function test_member_cannot_join_circle_one_twice(): void
    {
        $user = User::factory()->create();
        $this->service->enroll($user);

        $this->expectException(DomainException::class);
        $this->service->enroll($user);
    }

    public function test_admin_and_inactive_users_cannot_join(): void
    {
        foreach ([User::factory()->superAdmin()->create(), User::factory()->inactive()->create()] as $user) {
            try {
                $this->service->enroll($user);
                $this->fail('Expected DomainException');
            } catch (DomainException) {
                $this->assertSame(0, $user->circleMemberships()->count());
            }
        }
    }

    public function test_first_board_fills_and_starts_recycle_one(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);

        $p1 = $this->service->fillNextPosition($board);
        $p2 = $this->service->fillNextPosition($board);
        $p3 = $this->service->fillNextPosition($board);

        $this->assertSame('Magic Table 1 starts', $p1->outcome);
        $this->assertSame('5.00', $p2->amount);
        $this->assertSame('Recycle 1 starts', $p3->outcome);
        $this->assertSame(MembershipStatus::Completed, $board->fresh()->status);

        $recycle = CircleMembership::where('user_id', $user->id)->where('recycle_no', 1)->firstOrFail();
        $this->assertSame(MembershipSource::Recycle, $recycle->started_via);
        $this->assertSame($board->id, $recycle->parent_membership_id);
        $this->assertDatabaseHas('circle_events', ['user_id' => $user->id, 'type' => CircleEventType::MagicTableTriggered->value]);
    }

    /**
     * Flow p.1 + client answer Q7: position 3 of EVERY board sends the ID to the direct sponsor.
     */
    public function test_position_three_of_every_board_returns_a_sponsor_placement(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);
        $this->service->fill($board);
        $this->service->fill($board);
        $result = $this->service->fill($board);

        $this->assertCount(1, $result->followUps);
        $this->assertSame(1, $result->followUps[0]->targetN);
        $this->assertSame(PlacementSource::SponsorRecycle, $result->followUps[0]->source);
        $this->assertTrue($result->followUps[0]->member->is($user));

        $recycleOne = CircleMembership::where('user_id', $user->id)->where('recycle_no', 1)->firstOrFail();
        $this->service->fill($recycleOne);
        $this->service->fill($recycleOne);
        $this->assertCount(1, $this->service->fill($recycleOne)->followUps, 'Recycle 1 position 3 also goes to the sponsor (Q7)');
    }

    public function test_recycle_one_auto_upgrades_circle_one_to_two_and_two_to_three(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);
        foreach (range(1, 3) as $_) {
            $this->service->fillNextPosition($board);
        }

        $recycleOne = CircleMembership::where('user_id', $user->id)->where('recycle_no', 1)->firstOrFail();
        $this->assertSame('Held for Circle 2', $this->service->fillNextPosition($recycleOne)->outcome);
        $this->service->fillNextPosition($recycleOne);

        $circleTwo = CircleMembership::where('user_id', $user->id)
            ->whereHas('circle', fn ($q) => $q->where('level', 2))->firstOrFail();
        $this->assertSame(MembershipSource::AutoUpgrade, $circleTwo->started_via);
        $this->assertDatabaseHas('circle_events', ['user_id' => $user->id, 'type' => CircleEventType::AutoUpgrade->value]);

        // Circle 2 follows the Circle 1 rules with 10 USDT (client answer Q1).
        $this->assertSame('Magic Table 2 starts', $this->service->fillNextPosition($circleTwo)->outcome);
        $p2 = $this->service->fillNextPosition($circleTwo);
        $this->assertSame(PositionStatus::Filled, $p2->status);
        $this->assertSame('10.00', $p2->amount);
        $this->assertSame('Returned amount: 10 USDT', $p2->outcome);
        $this->service->fillNextPosition($circleTwo);

        // Circle 2, Recycle 1: 10 held + 10 → Circle 3 (20 USDT) starts automatically.
        $circleTwoR1 = CircleMembership::where('user_id', $user->id)->where('circle_id', $circleTwo->circle_id)
            ->where('recycle_no', 1)->firstOrFail();
        $this->assertSame('Held for Circle 3', $this->service->fillNextPosition($circleTwoR1)->outcome);
        $this->service->fillNextPosition($circleTwoR1);

        $circleThree = CircleMembership::where('user_id', $user->id)
            ->whereHas('circle', fn ($q) => $q->where('level', 3))->firstOrFail();
        $this->assertSame(MembershipSource::AutoUpgrade, $circleThree->started_via);
        $this->assertSame($circleTwoR1->id, $circleThree->parent_membership_id);
    }

    /**
     * Client answer Q2: the ID sits in the sponsor's board; the sponsor gets no direct amount.
     */
    public function test_sponsor_position_moves_the_id_and_pays_no_direct_amount(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);
        foreach (range(1, 3) as $_) {
            $this->service->fillNextPosition($board);
        }
        $recycleOne = CircleMembership::where('user_id', $user->id)->where('recycle_no', 1)->firstOrFail();
        foreach (range(1, 3) as $_) {
            $this->service->fillNextPosition($recycleOne);
        }
        $recycleTwo = CircleMembership::where('user_id', $user->id)->where('recycle_no', 2)
            ->whereHas('circle', fn ($q) => $q->where('level', 1))->firstOrFail();

        $this->assertSame('Club Fund', $this->service->fillNextPosition($recycleTwo)->outcome);
        $result = $this->service->fill($recycleTwo);
        $sponsor = $result->position;

        $this->assertSame("ID goes to Sponsor 1's board (direct sponsor)", $sponsor->outcome);
        $this->assertSame(PositionStatus::Filled, $sponsor->status);
        $this->assertNull($sponsor->amount);
        // The ID move is returned as a placement for Sponsor 1; no amount event for this position.
        $this->assertCount(1, $result->followUps);
        $this->assertSame(PlacementSource::SponsorLevel, $result->followUps[0]->source);
        $this->assertSame(1, $result->followUps[0]->targetN);
        $this->assertDatabaseMissing('circle_events', ['circle_position_id' => $sponsor->id, 'amount' => '5.00']);
    }

    public function test_completed_board_cannot_be_filled_again(): void
    {
        $board = $this->service->enroll(User::factory()->create());
        foreach (range(1, 3) as $_) {
            $this->service->fillNextPosition($board);
        }

        $this->expectException(DomainException::class);
        $this->service->fillNextPosition($board);
    }

    public function test_member_cannot_fill_own_board(): void
    {
        $user = User::factory()->create();
        $board = $this->service->enroll($user);

        $this->expectException(DomainException::class);
        $this->service->fillNextPosition($board, $user);
    }

    public function test_filler_is_recorded(): void
    {
        $board = $this->service->enroll(User::factory()->create());
        $filler = User::factory()->create();

        $position = $this->service->fillNextPosition($board, $filler);

        $this->assertSame($filler->id, $position->filled_by_user_id);
    }
}
