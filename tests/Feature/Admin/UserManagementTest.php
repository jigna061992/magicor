<?php

namespace Tests\Feature\Admin;

use App\Models\DemoLedgerEntry;
use App\Models\User;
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

    /** Client 2026-12-06: the admin can look at members and their activity, but cannot change anything. */
    public function test_admin_can_only_view_members(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $member = User::factory()->create(['name' => 'Read Only Member']);
        $inactive = User::factory()->inactive()->create(['name' => 'Sleeping Member']);
        $entries = DemoLedgerEntry::count();

        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee(route('admin.users.dashboard', $member))->assertSee('Sleeping Member')
            ->assertDontSee('>Delete<', false)->assertDontSee('then delete');
        $this->get(route('admin.users.dashboard', $member))->assertOk()
            ->assertSee('Read only: members cannot be changed by the admin.')
            ->assertDontSee('>Deactivate<', false)->assertDontSee('Give demo credits');
        $this->get(route('admin.users.dashboard', $inactive))->assertOk()->assertDontSee('>Activate<', false);

        // The old actions do not exist any more
        $this->patch("/admin/users/{$member->id}/status")->assertNotFound();
        $this->patch("/admin/users/{$inactive->id}/status")->assertNotFound();
        $this->delete("/admin/users/{$inactive->id}")->assertNotFound();
        $this->post("/admin/users/{$member->id}/demo-credits")->assertNotFound();

        $this->assertSame([true, false], [$member->fresh()->is_active, $inactive->fresh()->is_active]);
        $this->assertSame(0, User::whereNotNull('deleted_at')->count());
        $this->assertSame($entries, DemoLedgerEntry::count());
    }

    public function test_members_cannot_open_the_admin_pages(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->get(route('admin.users.dashboard', User::factory()->create()))->assertForbidden();
    }
}
