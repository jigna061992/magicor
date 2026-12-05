<?php

namespace Tests\Feature\Circle;

use App\Livewire\Admin\CircleSimulator;
use App\Livewire\Circles\MyCircles;
use App\Models\CircleMembership;
use App\Models\User;
use App\Services\Circle\CircleSimulationService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CirclePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
    }

    public function test_member_sees_all_15_circles(): void
    {
        $user = User::factory()->create();
        app(CircleSimulationService::class)->enroll($user);

        $response = $this->actingAs($user)->get('/circles')->assertOk()->assertSeeLivewire(MyCircles::class);

        foreach ([1, 8, 15] as $level) {
            $response->assertSee("Circle {$level}");
        }
        $response->assertSee('81,920 USDT')->assertSee('Starts by automatic upgrade only')->assertSee('SIMULATION ONLY');
    }

    public function test_member_page_is_read_only(): void
    {
        $user = User::factory()->create();
        app(CircleSimulationService::class)->enroll($user);

        Livewire::actingAs($user)->test(MyCircles::class)
            ->assertSee('Active')
            ->assertDontSee('Fill next position');
    }

    public function test_admin_cannot_open_member_page_and_member_cannot_open_admin_page(): void
    {
        $this->get('/admin/circles')->assertRedirect('/admin/login');
        $this->get('/circles')->assertRedirect('/login');

        $this->actingAs(User::factory()->superAdmin()->create())->get('/circles')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/circles')->assertForbidden();
    }

    public function test_admin_page_is_view_only(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $member = User::factory()->create(['name' => 'Demo Member']);
        $filler = User::factory()->create(['name' => 'Seat Filler']);
        $board = app(CircleSimulationService::class)->enroll($member);
        app(CircleSimulationService::class)->fillNextPosition($board, $filler);

        $this->actingAs($admin)->get('/admin/circles')->assertOk()->assertSeeLivewire(CircleSimulator::class);

        Livewire::actingAs($admin)->test(CircleSimulator::class)
            ->call('selectUser', $member->id)
            ->assertSee('Demo Member')
            ->assertSee('Magic Table 1 starts')
            ->assertSee('by Seat Filler')
            ->assertSee('View only')
            ->assertDontSee('Fill next position')
            ->assertDontSee('Join Circle 1 (simulation)');
    }

    public function test_admin_cannot_call_removed_simulation_actions(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $member = User::factory()->create();
        $board = app(CircleSimulationService::class)->enroll($member);

        foreach (['enroll', 'fillNext'] as $action) {
            try {
                Livewire::actingAs($admin)->test(CircleSimulator::class)->call('selectUser', $member->id)->call($action, $board->id);
                $this->fail("{$action} should not exist");
            } catch (\Throwable $e) {
                $this->assertStringContainsString($action, $e->getMessage());
            }
        }

        $this->assertSame(0, $board->positions()->whereNotNull('filled_at')->count());
    }

    public function test_admin_cannot_select_admin_or_unknown_user(): void
    {
        $admin = User::factory()->superAdmin()->create();

        Livewire::actingAs($admin)->test(CircleSimulator::class)
            ->call('selectUser', $admin->id)->assertHasErrors(['userId'])
            ->call('selectUser', 999999)->assertHasErrors(['userId']);
    }

    public function test_member_cannot_mount_simulator(): void
    {
        Livewire::actingAs(User::factory()->create())->test(CircleSimulator::class)->assertForbidden();
    }
}
