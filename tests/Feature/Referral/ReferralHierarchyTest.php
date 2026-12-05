<?php

namespace Tests\Feature\Referral;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Referral\ReferralService;
use App\Services\Referral\RootUserService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * root → A, B;  A → A1, A2;  A1 → A1x
 */
class ReferralHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private ReferralService $referrals;

    /** @var array<string, User> */
    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->referrals = app(ReferralService::class);
        $this->u['root'] = app(RootUserService::class)->createRootUser('root@example.test', 'root-password', 'MAGICOR-ROOT-001');

        foreach (['A' => 'root', 'B' => 'root', 'A1' => 'A', 'A2' => 'A', 'A1x' => 'A1'] as $name => $sponsor) {
            $this->u[$name] = User::factory()->create(['name' => "Person {$name}"]);
            $this->referrals->assignSponsor($this->u[$name], $this->u[$sponsor]);
        }
    }

    private function names($users): array
    {
        return $users->map(fn (User $user) => str_replace('Person ', '', $user->name))->all();
    }

    public function test_root_is_single_healthy_and_never_recreated(): void
    {
        $roots = app(RootUserService::class);

        $this->assertTrue($roots->getRootUser()->is($this->u['root']));
        $this->assertSame([], $roots->validateRootUser());
        $this->assertTrue($roots->createRootUser('other@example.test', 'root-password', 'OTHER')->is($this->u['root']));
        $this->assertSame(1, User::where('role', UserRole::Root->value)->count());

        $this->u['root']->forceFill(['is_active' => false])->save();
        $this->assertSame(['The root user is not active.'], $roots->validateRootUser());
    }

    public function test_sponsor_direct_and_multi_level_downline(): void
    {
        $this->assertNull($this->referrals->getSponsor($this->u['root']));
        $this->assertTrue($this->referrals->getSponsor($this->u['A1'])->is($this->u['A']));
        $this->assertSame(['A1', 'A2'], $this->names($this->referrals->getDirectReferrals($this->u['A'])));
        $this->assertSame(['A', 'B', 'A1', 'A2', 'A1x'], $this->names($this->referrals->getAllDownlineUsers($this->u['root'])));
        $this->assertSame(['A1', 'A2', 'A1x'], $this->names($this->referrals->getAllDownlineUsers($this->u['A'])));
        $this->assertSame(['A1', 'A2'], $this->names($this->referrals->getDownlineByLevel($this->u['root'], 2)));
        $this->assertCount(0, $this->referrals->getAllDownlineUsers($this->u['B']));
    }

    public function test_level_and_tree(): void
    {
        $this->assertSame([0, 1, 2, 3], array_map(fn ($n) => $this->referrals->getReferralLevel($this->u[$n]), ['root', 'A', 'A1', 'A1x']));

        $tree = $this->referrals->getReferralTree($this->u['root'], 2);
        $this->assertTrue($tree['user']->is($this->u['root']));
        $this->assertSame(['A', 'B'], $this->names(collect($tree['children'])->pluck('user')));
        $this->assertCount(2, $tree['children'][0]['children']);
        $this->assertSame([], $tree['children'][0]['children'][0]['children'], 'Depth limit of 2');
    }

    public function test_invalid_sponsors_are_refused(): void
    {
        $new = User::factory()->create();
        $top = User::factory()->create();
        $child = User::factory()->create();
        $grandchild = User::factory()->create();
        $this->referrals->assignSponsor($child, $top);
        $this->referrals->assignSponsor($grandchild, $child);

        foreach ([
            'own referral code' => [$new, $new],
            'does not exist' => [$new, null],
            'not active' => [$new, User::factory()->inactive()->create()],
            'referral code is not active' => [$new, User::factory()->superAdmin()->create()],
            'cannot have a sponsor' => [$this->u['root'], $new],
            'already below' => [$top, $grandchild],
        ] as $message => [$member, $sponsor]) {
            try {
                $this->referrals->validateSponsor($member, $sponsor);
                $this->fail("Expected: {$message}");
            } catch (DomainException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->expectException(DomainException::class);
        $this->referrals->assignSponsor($this->u['A1'], $this->u['B']);   // already has a sponsor
    }

    public function test_members_see_only_their_own_tree(): void
    {
        $this->actingAs($this->u['A'])->get('/referrals')->assertOk()
            ->assertSee('Person A1')->assertSee('Person A1x')->assertSee('MAGICOR-ROOT-001')->assertDontSee('Person B');
        $this->actingAs($this->u['A'])->get('/admin/referrals/'.$this->u['B']->id)->assertForbidden();
        $this->actingAs($this->u['A'])->get('/circles/activity')->assertRedirect('/dashboard');   // not activated yet
    }

    public function test_admin_sees_any_tree_starting_at_the_root(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/admin/referrals')->assertOk()->assertSee('Referral tree of MAGICOR Root')->assertSee('Person A1x');
        $this->actingAs($admin)->get('/admin/referrals/'.$this->u['B']->id)->assertOk()->assertSee('Nobody has joined');
    }
}
