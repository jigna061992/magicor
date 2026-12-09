<?php

namespace Tests\Feature\Circle;

use App\Models\User;
use App\Services\Referral\MemberJoinService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard has no activation button any more. On the circles page Circle 1 shows "Active" (payment page) until the
 * admin approves the payment; "View circle" opens only for circles that have started.
 */
class CircleActivationButtonTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);

        $this->root = User::factory()->create(['name' => 'Root Member']);
        app(MemberJoinService::class)->join($this->root, null);
    }

    private function pendingMember(): User
    {
        $member = User::factory()->create(['name' => 'Pending Pia']);
        $member->forceFill(['sponsor_id' => $this->root->id])->save();

        return $member;
    }

    public function test_pending_member_sees_the_message_and_the_active_button_that_opens_the_payment_page(): void
    {
        $member = $this->pendingMember();

        $this->actingAs($member)->get('/circles')->assertOk()
            ->assertSee('Circle 1 is activated with a 5 USDT payment')
            ->assertSee('href="'.route('payments.create').'"', false)
            ->assertSee('aria-label="Activate Circle 1"', false)
            ->assertDontSee('ACTIVATE ID')
            ->assertDontSee(route('circles.show', 1), false)
            ->assertSee('aria-disabled="true"', false);   // Circles 2 to 15: View circle is locked

        $this->get('/circles/1')->assertRedirect('/dashboard');
        $this->get('/payment')->assertOk();
    }

    public function test_the_dashboard_has_no_activation_button(): void
    {
        $this->actingAs($this->pendingMember())->get('/dashboard')->assertOk()
            ->assertDontSee('ACTIVATE ID')
            ->assertSee('Circle 1 is activated with a 5 USDT payment');
    }

    public function test_active_button_is_locked_when_the_member_cannot_activate(): void
    {
        // No sponsor and not the root: cannot join.
        $member = User::factory()->create();

        $this->actingAs($member)->get('/circles')->assertOk()
            ->assertSee('This account has no sponsor, so it cannot join.')
            ->assertDontSee('href="'.route('payments.create').'"', false);
    }

    public function test_after_activation_circle_1_can_be_viewed_and_later_circles_stay_locked(): void
    {
        $member = $this->pendingMember();
        app(MemberJoinService::class)->join($member, $this->root);

        $this->actingAs($member)->get('/circles')->assertOk()
            ->assertSee(route('circles.show', 1), false)
            ->assertDontSee(route('circles.show', 2), false)
            ->assertDontSee('href="'.route('payments.create').'"', false)
            ->assertDontSee('Circle 1 is activated with a 5 USDT payment')
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_the_admin_circle_page_keeps_its_view_links(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/admin/circles')->assertOk()
            ->assertDontSee('aria-label="Activate Circle 1"', false);
    }
}
