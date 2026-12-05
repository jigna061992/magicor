<?php

namespace Tests\Feature\Admin;

use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\RootUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_search_and_filter_users(): void
    {
        $admin = User::factory()->superAdmin()->create();
        User::factory()->create(['name' => 'Alpha Person', 'email' => 'alpha@example.test']);
        User::factory()->inactive()->create(['name' => 'Beta Person', 'email' => 'beta@example.test']);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()->assertSee('Alpha Person')->assertSee('Beta Person');

        $this->actingAs($admin)->get('/admin/users?search=alpha')
            ->assertOk()->assertSee('Alpha Person')->assertDontSee('Beta Person');

        $this->actingAs($admin)->get('/admin/users?status=inactive')
            ->assertOk()->assertSee('Beta Person')->assertDontSee('Alpha Person');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/admin/users?status=deleted')->assertSessionHasErrors('status');
        $this->actingAs($admin)->get('/admin/users?role=owner')->assertSessionHasErrors('role');
    }

    public function test_admin_can_deactivate_and_reactivate_a_user(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.users.status', $user))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.users.status', $user));
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_cannot_change_own_or_other_admin_status(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $otherAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->patch(route('admin.users.status', $admin))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.users.status', $otherAdmin))->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_normal_user_cannot_change_status(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->patch(route('admin.users.status', $target))->assertForbidden();
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_only_an_inactive_user_can_be_deleted(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $user = User::factory()->create(['name' => 'Going Away']);
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee(route('admin.users.dashboard', $user))->assertSee('then delete')->assertDontSee(route('admin.users.status', $user));
        $this->get(route('admin.users.dashboard', $user))->assertOk()->assertSee(route('admin.users.status', $user))->assertSee('Deactivate');

        $this->delete(route('admin.users.destroy', $user))->assertForbidden();
        $this->assertNull($user->fresh()->deleted_at);

        $this->patch(route('admin.users.status', $user));
        $this->delete(route('admin.users.destroy', $user))->assertRedirect()->assertSessionHas('success', 'Going Away has been deleted.');
        $this->assertNotNull($user->fresh()->deleted_at);

        // Gone from the lists and counts; it cannot come back, log in or be deleted twice.
        session()->forget('success');
        $this->get('/admin/users')->assertOk()->assertDontSee('Going Away');
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('Going Away');
        $this->patch(route('admin.users.status', $user))->assertForbidden();
        $this->delete(route('admin.users.destroy', $user))->assertForbidden();
        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_protected_accounts_cannot_be_deleted_and_members_cannot_delete(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $otherAdmin = User::factory()->superAdmin()->inactive()->create();
        $root = User::factory()->create();
        $root->forceFill(['role' => 'root', 'is_active' => false])->save();
        $inactive = User::factory()->inactive()->create();

        foreach ([$admin, $otherAdmin, $root] as $target) {
            $this->actingAs($admin)->delete(route('admin.users.destroy', $target))->assertForbidden();
        }
        $this->actingAs(User::factory()->create())->delete(route('admin.users.destroy', $inactive))->assertForbidden();
        $this->assertSame(0, User::whereNotNull('deleted_at')->count());
    }

    /** Boards, sponsor links and money of the others must not change. */
    public function test_deleting_a_member_keeps_the_history_of_the_others(): void
    {
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'ROOTCODE']]);
        $this->seed(RootUserSeeder::class);
        $root = User::where('email', 'root@example.test')->sole();
        $join = function (User $sponsor, string $name) {
            $member = User::factory()->create(['name' => $name]);
            app(MemberJoinService::class)->join($member, $sponsor);

            return $member->refresh();
        };
        $s = $join($root, 'Deleted Sponsor');
        $child = $join($s, 'Child');
        $entries = DemoLedgerEntry::count();

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->patch(route('admin.users.status', $s));
        $this->delete(route('admin.users.destroy', $s))->assertSessionHas('success');

        $this->assertSame([$entries, $s->id], [DemoLedgerEntry::count(), $child->fresh()->sponsor_id]);
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
        $this->get('/admin/funds')->assertOk()->assertSee('Deleted Sponsor');
        $this->actingAs($child)->get('/dashboard')->assertOk()->assertSee('Deleted Sponsor');

        $grandchild = $join($child, 'Grandchild');          // life goes on below
        $this->assertNotNull($grandchild->join_sequence);
    }

    public function test_status_route_accepts_patch_only(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->get('/admin/users/'.$user->id.'/status')->assertMethodNotAllowed();
    }
}
