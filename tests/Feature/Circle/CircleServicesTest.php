<?php

namespace Tests\Feature\Circle;

use App\Enums\CircleEventType;
use App\Models\CircleMembership;
use App\Models\User;
use App\Services\Circle\CircleBoardService;
use App\Services\Circle\CircleHistoryService;
use App\Services\Circle\CircleRecycleService;
use App\Services\Circle\CircleSimulationService;
use App\Services\Circle\CircleUpgradeService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private CircleMembership $first;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        $this->member = User::factory()->create(['name' => 'Board Owner']);
        $this->first = app(CircleSimulationService::class)->enroll($this->member);
    }

    private function fill(CircleMembership $board, int $times): void
    {
        foreach (range(1, $times) as $_) {
            app(CircleSimulationService::class)->fill($board);
        }
    }

    public function test_board_functions(): void
    {
        $boards = app(CircleBoardService::class);

        $this->assertSame(['5.00', '10.00', '81920.00'], array_map($boards->getCircleAmount(...), [1, 2, 15]));
        $this->assertCount(3, $boards->getCirclePositions($this->first));
        $this->assertSame(1, $boards->getAvailablePosition($this->first)->position_no);

        $this->fill($this->first, 2);
        $this->assertSame(3, $boards->getAvailablePosition($this->first)->position_no);
        $this->assertFalse($boards->checkCircleCompletion($this->first));

        $this->fill($this->first, 1);
        $this->assertNull($boards->getAvailablePosition($this->first));
        $this->assertTrue($boards->checkCircleCompletion($this->first));
    }

    public function test_recycle_functions(): void
    {
        $recycles = app(CircleRecycleService::class);
        $this->assertSame(0, $recycles->getCurrentRecycle($this->member, 1)->recycle_no);
        $this->assertNull($recycles->checkNextRecycle($this->first));

        $this->fill($this->first, 3);
        $this->assertSame(1, $recycles->checkNextRecycle($this->first));
        $this->fill($recycles->getCurrentRecycle($this->member, 1), 3);

        $this->assertSame([2, 1, 0], $recycles->getRecycleHistory($this->member, 1)->pluck('recycle_no')->all());
        $this->assertSame([0], $recycles->getRecycleHistory($this->member, 2)->pluck('recycle_no')->all());
        $this->assertNull($recycles->getCurrentRecycle($this->member, 3));
    }

    public function test_upgrade_needs_both_recycle_one_positions(): void
    {
        $upgrades = app(CircleUpgradeService::class);
        $this->assertSame([2, 15, null], array_map($upgrades->getNextCircleLevel(...), [1, 14, 15]));

        $this->fill($this->first, 3);
        $recycleOne = app(CircleRecycleService::class)->getCurrentRecycle($this->member, 1);
        $this->fill($recycleOne, 1);
        $this->assertFalse($upgrades->checkUpgradeEligibility($this->member, 1));

        $this->fill($recycleOne, 1);
        $this->assertTrue($upgrades->checkUpgradeEligibility($this->member, 1));
        $this->assertFalse($upgrades->checkUpgradeEligibility($this->member, 2));
        $this->assertFalse($upgrades->checkUpgradeEligibility($this->member, 15));
    }

    public function test_history_is_per_member_and_filterable(): void
    {
        $this->fill($this->first, 1);
        app(CircleSimulationService::class)->enroll(User::factory()->create(['name' => 'Someone Else']));
        $history = app(CircleHistoryService::class);

        $this->assertSame(3, $history->getUserCircleHistory($this->member)->total());
        $this->assertSame(1, $history->getUserCircleHistory($this->member, CircleEventType::Joined)->total());
        $this->assertSame(4, $history->getCircleActivityLog()->total());
        $this->assertSame(1, $history->getCircleActivityLog(search: 'Someone')->total());
    }

    public function test_detail_and_activity_screens(): void
    {
        $this->fill($this->first, 3);
        $other = User::factory()->create();
        app(CircleSimulationService::class)->enroll($other);
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($this->member)->get('/circles')->assertOk()->assertSee(route('circles.show', 1), false);
        $this->get('/circles/1')->assertOk()->assertSee('Recycle 1')->assertSee('First board')->assertSee('Returned amount: 5 USDT');
        $this->get('/circles/15')->assertOk()->assertSee('81,920 USDT')->assertSee('This is the last circle.');
        $this->get('/circles/16')->assertNotFound();
        $this->get('/circles/activity')->assertOk()->assertSee('Joined Circle 1');
        $this->get('/circles/activity?type=nonsense')->assertSessionHasErrors('type');

        // Another member sees their own circle, never this one.
        $this->actingAs($other)->get('/circles/1')->assertOk()->assertSee('First board')->assertDontSee('Returned amount');
        $this->get('/circles/activity')->assertSee('Joined Circle 1')->assertDontSee('Recycle 1 started');
        $this->get("/admin/circles/{$this->member->id}/1")->assertForbidden();
        $this->get('/admin/circles/activity')->assertForbidden();

        $this->actingAs($admin)->get("/admin/circles/{$this->member->id}/1")->assertOk()->assertSee('Board Owner');
        $this->get('/admin/circles/activity?search=Board')->assertOk()->assertSee('Board Owner');
    }
}
