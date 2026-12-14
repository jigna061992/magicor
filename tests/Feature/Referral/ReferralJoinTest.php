<?php

namespace Tests\Feature\Referral;

use App\Enums\CircleEventType;
use App\Enums\PlacementSource;
use App\Livewire\Admin\CircleSimulator;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use App\Services\Circle\CircleOverviewService;
use App\Services\Circle\CirclePlacementService;
use App\Services\Circle\PendingPlacement;
use App\Services\Referral\MemberJoinService;
use App\Services\Referral\SponsorResolver;
use App\Services\Wallet\CompanyAccountService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Referral join + automatic placement (client decisions 2026-12-01). SIMULATION ONLY.
 * The platform is not a member and never sponsors anyone; amounts with no sponsor go to the platform account.
 */
class ReferralJoinTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        $this->root = $this->join(null, 'Root Member');   // first member, no sponsor
    }

    private function join(?User $sponsor, string $name): User
    {
        $member = User::factory()->create(['name' => $name]);
        app(MemberJoinService::class)->join($member, $sponsor);

        return $member->refresh();
    }

    private function board(User $user, int $recycle, int $level = 1): CircleMembership
    {
        return CircleMembership::where('user_id', $user->id)->where('recycle_no', $recycle)
            ->whereHas('circle', fn ($q) => $q->where('level', $level))->firstOrFail();
    }

    private function position(User $owner, int $recycle, int $no): CirclePosition
    {
        return $this->board($owner, $recycle)->positions()->where('position_no', $no)->firstOrFail();
    }

    private function platformTotal(): float
    {
        return app(CircleOverviewService::class)->totals()['platform'];
    }

    // ---- First member ---------------------------------------------------------------------

    public function test_first_member_joins_without_code_and_without_sponsor(): void
    {
        $this->assertNull($this->root->sponsor_id);
        $this->assertSame(1, $this->root->join_sequence);
        $this->assertSame(1, $this->board($this->root, 0)->circle->level);

        // No sponsor board to place the ID in → the 5 USDT goes to the platform account.
        $this->assertSame(5.0, $this->platformTotal());
    }

    // ---- Automatic placement --------------------------------------------------------------

    public function test_direct_referrals_fill_the_sponsors_board_left_to_right(): void
    {
        $a = $this->join($this->root, 'A');
        $b = $this->join($this->root, 'B');
        $c = $this->join($this->root, 'C');

        $this->assertSame([$a->id, $b->id, $c->id], $this->board($this->root, 0)->positions()->pluck('filled_by_user_id')->all());
        $this->assertSame('Returned amount: 5 USDT', $this->position($this->root, 0, 2)->outcome);

        // Root's board completed → Recycle 1. Root has no sponsor: its recycled ID's 5 USDT goes to the platform.
        $this->assertSame(1, $this->board($this->root, 1)->recycle_no);
        $this->assertSame(10.0, $this->platformTotal());   // root join 5 + root recycle 5
        $this->assertTrue(CircleEvent::where('user_id', $this->root->id)->where('type', CircleEventType::PlatformCredit->value)->exists());
    }

    public function test_completed_board_sends_the_id_to_the_direct_sponsor_every_time(): void
    {
        $s = $this->join($this->root, 'Sponsor S');

        foreach (range(1, 3) as $i) {
            $this->join($s, "S child {$i}");
        }
        // Client 2026-12-08: the ID that moves is the one that filled the last position (S child 3), not S's own
        $recycled = $this->position($this->root, 0, 2);
        $this->assertSame($this->position($s, 0, 3)->filled_by_user_id, $recycled->filled_by_user_id);
        $this->assertSame(PlacementSource::SponsorRecycle, $recycled->source);

        // Q7: after S's Recycle 1 the ID goes to the root again.
        foreach (range(4, 6) as $i) {
            $this->join($s, "S child {$i}");
        }
        $this->assertSame($this->position($s, 1, 3)->filled_by_user_id, $this->position($this->root, 0, 3)->filled_by_user_id);
        $this->assertSame(PlacementSource::SponsorRecycle, $this->position($this->root, 0, 3)->source);

        // S's Recycle 1, position 2 started Circle 2 automatically.
        $this->assertSame(2, $this->board($s, 0, 2)->circle->level);
    }

    public function test_sponsor_1_placement_at_recycle_2_puts_the_id_in_the_direct_sponsors_board(): void
    {
        $s = $this->join($this->root, 'Sponsor S');
        foreach (range(1, 8) as $i) {
            $this->join($s, "S child {$i}");
        }

        $r2p2 = $this->position($s, 2, 2);
        $this->assertSame("ID goes to Sponsor 1's board (direct sponsor)", $r2p2->outcome);
        $this->assertNull($r2p2->amount);

        // Client 2026-12-08: the ID that filled the position moves to Sponsor 1 of the board owner
        $placed = $r2p2->landedAt;
        $this->assertSame([PlacementSource::SponsorLevel, $r2p2->filled_by_user_id, $this->root->id], [$placed->source, $placed->filled_by_user_id, $placed->membership->user_id]);
    }

    public function test_missing_sponsor_level_credits_the_platform_account_and_places_no_id(): void
    {
        $s = $this->join($this->root, 'Sponsor S');   // Sponsor 1 = root, Sponsor 2 = none
        foreach (range(1, 14) as $i) {
            $this->join($s, "S child {$i}");
        }

        $this->assertSame("ID goes to Sponsor 2's board (sponsor's sponsor)", $this->position($s, 4, 2)->outcome);
        $this->assertTrue(CircleEvent::where('user_id', $s->id)->where('type', CircleEventType::PlatformCredit->value)
            ->where('amount', 5)->where('description', 'like', '%No Sponsor 2%')->exists());
        // S's ID never landed with the platform: every position S filled belongs to a real member's board.
        CirclePosition::where('filled_by_user_id', $s->id)->get()->each(
            fn ($p) => $this->assertNotNull($p->membership->user->join_sequence)
        );
    }

    /** Client's picture 2026-12-02: Sponsor 2, Sponsor 1, A, Downline 1, Downline 2 in one line. */
    public function test_downline_n_follows_the_first_line_under_the_member(): void
    {
        $s = $this->join($this->root, 'Sponsor S');
        $this->join($this->root, 'Joined next, other team');
        $first = $this->join($s, 'S child 1');
        $second = $this->join($s, 'S child 2');
        $this->join($second, 'Under S child 2');             // earlier, but not in the first line
        $grandchild = $this->join($first, 'Under S child 1');
        foreach (range(3, 11) as $i) {
            $this->join($s, "S child {$i}");
        }

        $resolver = app(SponsorResolver::class);
        $this->assertTrue($resolver->sponsorAt($first, 1)->is($s));
        $this->assertTrue($resolver->sponsorAt($first, 2)->is($this->root));
        $this->assertTrue($resolver->downlineAt($s, 1)->is($first));
        $this->assertTrue($resolver->downlineAt($s, 2)->is($grandchild));
        $this->assertNull($resolver->downlineAt($s, 3));
        $this->assertSame([1 => $first->id, 2 => $s->id, 3 => $this->root->id], $resolver->isDownlineOf($grandchild));
        $this->assertSame([], $resolver->isDownlineOf($second));

        $this->assertSame("ID goes to Downline 1's board (first member under you)", $this->position($s, 3, 2)->outcome);
        // Client 2026-12-08: the ID that filled the position moves; Downline 1 is counted from the board owner S
        $placed = $this->position($s, 3, 2)->landedAt;
        $this->assertSame([PlacementSource::DownlineLevel, $this->position($s, 3, 2)->filled_by_user_id, $first->id], [$placed->source, $placed->filled_by_user_id, $placed->membership->user_id]);
    }

    public function test_missing_downline_waits_as_rule_pending(): void
    {
        $s = $this->join($this->root, 'Sponsor S');
        $lonely = User::where('name', 'Sponsor S')->sole();
        $board = $this->board($lonely, 0);
        app(CirclePlacementService::class)->process(new PendingPlacement($lonely, 1, 1, PlacementSource::DownlineLevel, $board));

        $this->assertTrue(CircleEvent::where('user_id', $s->id)->where('type', CircleEventType::PlacementPending->value)
            ->where('description', 'like', '%has not joined yet%')->exists());
        $this->assertSame(5.0, app(CompanyAccountService::class)->systemBalances()['pending_rules']);
    }

    /** Client's logic brief §4: a new Circle 2 puts the ID on the direct sponsor's Circle 2 board. */
    public function test_upgrade_places_the_id_on_the_sponsors_circle_2_board(): void
    {
        $s = $this->join($this->root, 'Sponsor S');
        foreach (range(1, 4) as $i) {
            $this->join($this->root, "Root child {$i}");             // root reaches Circle 2 (with S: 5 joins)
        }
        $rootCircle2 = $this->board($this->root, 0, 2);
        foreach (range(1, 5) as $i) {
            $this->join($s, "S child {$i}");                         // S reaches Circle 2
        }

        $seat = $rootCircle2->positions()->where('position_no', 1)->sole();
        $this->assertSame($s->id, $seat->filled_by_user_id);
        $this->assertSame(PlacementSource::UpgradeEntry, $seat->source);
        $this->assertSame('Magic Table 2 starts', $seat->outcome);
        $this->assertSame(0.0, app(CompanyAccountService::class)->systemBalances()['circulation']);
    }

    public function test_every_board_has_three_positions_and_pending_seats_have_no_amount(): void
    {
        $s = $this->join($this->root, 'Sponsor S');
        foreach (range(1, 20) as $i) {
            $this->join($s, "S child {$i}");
        }

        CircleMembership::withCount('positions')->get()->each(fn ($m) => $this->assertSame(3, $m->positions_count));
        $this->assertSame(0, CirclePosition::where('status', 'rule_pending')->whereNotNull('amount')->count());
        $this->assertSame(0, CirclePosition::whereIn('action', ['sponsor_placement', 'downline_placement'])->whereNotNull('amount')->count());
        $this->assertLessThanOrEqual(255, CircleEvent::query()->get()->max(fn ($e) => mb_strlen($e->description)));
    }

    public function test_member_cannot_use_own_code(): void
    {
        $this->expectException(\DomainException::class);
        app(MemberJoinService::class)->join($this->root, $this->root);
    }

    public function test_dashboard_shows_referral_code_link_and_sponsor(): void
    {
        $member = $this->join($this->root, 'Dash Member');

        $this->actingAs($member)->get('/dashboard')->assertOk()
            ->assertSee($member->referral_code)
            ->assertSee(route('register', ['ref' => $member->referral_code]), false)
            ->assertSee('Root Member');
    }

    public function test_admin_sees_platform_account_total(): void
    {
        $admin = User::factory()->superAdmin()->create();

        Livewire::actingAs($admin)->test(CircleSimulator::class)
            ->assertSee('Platform account')
            ->assertSee('5 USDT');
    }
}