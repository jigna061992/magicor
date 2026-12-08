<?php

namespace Tests\Feature\MagicTable;

use App\Models\DemoLedgerEntry;
use App\Models\MagicTable;
use App\Models\MagicTablePosition;
use App\Models\User;
use App\Services\MagicTable\MagicTableService;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\CompanyAccountService;
use App\Services\Wallet\DemoWalletService;
use Database\Seeders\CircleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A member's Table 1 starts when the first person joins under them. Each opening fills the next seat of the oldest
 * open table with that circle amount; nobody pays for a table (client 2026-12-08).
 */
class MagicTableTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<User> */
    private array $m = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
    }

    private function chain(int $members): void
    {
        foreach (range(0, $members - 1) as $i) {
            $user = User::factory()->create(['name' => "Person {$i}"]);
            app(MemberJoinService::class)->join($user, $this->m[$i - 1] ?? null);
            $this->m[] = $user->refresh();
        }
    }

    private function table(int $i): ?MagicTable
    {
        return MagicTable::where('user_id', $this->m[$i]->id)->whereHas('circle', fn ($q) => $q->where('level', 1))->first();
    }

    private function fillers(int $i): array
    {
        return $this->table($i)->positions()->with('filledBy')->get()->map(fn ($p) => $p->filledBy->name)->all();
    }

    public function test_tables_fill_in_global_order_and_close_after_three_seats(): void
    {
        $this->chain(6);          // tables of M0 … M4 have started; M5 has nobody below yet

        // The oldest table gets all three seats before the next one gets any
        $this->assertSame(['Person 1', 'Person 2', 'Person 3'], $this->fillers(0));
        $this->assertFalse($this->table(0)->isActive());
        $this->assertNotNull($this->table(0)->completed_at);
        $this->assertSame(['Person 4', 'Person 5'], $this->fillers(1));
        $this->assertTrue($this->table(1)->isActive());
        $this->assertSame([], $this->fillers(2));
        $this->assertNull($this->table(5));
    }

    public function test_each_seat_pays_the_documented_account(): void
    {
        $this->chain(5);          // four tables opened: M0's has three seats, M1's has one
        $systems = app(CompanyAccountService::class)->systemBalances();

        $this->assertSame([10.0, 5.0], [$systems['club_fund'], $systems['activation_fund']]);
        $this->assertSame(5.0, app(DemoWalletService::class)->summary($this->m[0])['table']);
        $this->assertSame([0.0, 0.0, 0.0], [$systems['pending_rules'], $systems['magic_table'], $systems['circulation']]);

        // Nobody pays for a table
        $this->assertSame(0, DemoLedgerEntry::where('idempotency_key', 'like', 'table-entry:%')->orWhere('idempotency_key', 'like', 'credit:table:%')->count());
    }

    public function test_the_sponsor_plays_no_part(): void
    {
        $this->chain(2);                                                   // M0's table is open
        $other = User::factory()->create(['name' => 'Other Tree']);
        app(MemberJoinService::class)->join($other, null);
        $child = User::factory()->create(['name' => 'Child']);
        app(MemberJoinService::class)->join($child, $other->refresh());    // starts Other Tree's table

        // Another tree's opening fills the oldest table
        $this->assertSame(['Person 1', 'Child'], $this->fillers(0));
    }

    public function test_no_duplicate_tables_or_seats(): void
    {
        $this->chain(3);
        $table = $this->table(0);
        $before = [MagicTable::count(), MagicTablePosition::count(), DemoLedgerEntry::count()];

        app(MagicTableService::class)->start($table->trigger->membership, $table->trigger);
        $this->assertSame($before, [MagicTable::count(), MagicTablePosition::count(), DemoLedgerEntry::count()]);

        $this->expectException(QueryException::class);
        $table->positions()->create(['position_no' => 1, 'filled_by_user_id' => $this->m[2]->id]);
    }

    public function test_waiting_tables_are_opened_in_their_original_order(): void
    {
        $this->chain(7);
        $expected = [$this->fillers(0), $this->fillers(1), app(CompanyAccountService::class)->systemBalances()];

        // Back to before the module: no tables, the amounts still in the Magic Table account.
        DemoLedgerEntry::where('idempotency_key', 'like', 'table-%')->toBase()->delete();
        MagicTablePosition::query()->delete();
        MagicTable::query()->delete();

        $this->artisan('magicor:start-magic-tables')->expectsOutputToContain('6 Magic Table(s) opened')->assertSuccessful();
        $this->assertSame($expected, [$this->fillers(0), $this->fillers(1), app(CompanyAccountService::class)->systemBalances()]);
        $this->artisan('magicor:start-magic-tables')->expectsOutputToContain('0 Magic Table(s) opened, 0 seat(s) filled')->assertSuccessful();
    }

    public function test_screens(): void
    {
        $this->chain(5);
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($this->m[0])->get('/magic-tables')->assertOk()
            ->assertSee('Table 1')->assertSee('Table 15')->assertSee('81,920 USDT')->assertSee('Person 3')->assertSee('Completed');
        $this->actingAs($this->m[4])->get('/magic-tables')->assertOk()->assertDontSee('Person 3')->assertSee('Not started');
        $this->get('/admin/magic-tables')->assertForbidden();

        $this->actingAs($this->m[0])->get('/wallet?category=magic_table_income')->assertOk()->assertSee('Magic Table 1 of Person 0');
        $this->actingAs($admin)->get('/admin/magic-tables')->assertOk()->assertSee('Person 0')->assertSee('Person 3');
        $this->get('/admin/magic-tables?level=2')->assertOk()->assertSee('No Magic Table 2 has started yet.');
        $this->get('/admin/magic-tables?level=16')->assertSessionHasErrors('level');
    }

    /** Client 2026-12-07: who sat on which position of my tables, and where each amount went. */
    public function test_magic_table_activity_page(): void
    {
        $this->chain(5);
        $this->m[1]->forceFill(['username' => 'person1'])->save();

        $page = $this->actingAs($this->m[0])->get('/magic-tables/activity')->assertOk()
            ->assertSee('Magic Table Activity')->assertSee('Members on your tables')
            ->assertSeeInOrder(['Person 3', 'Your income', 'Person 2', 'Activation Fund', 'person1', 'Club Fund']);   // newest first
        $page->assertSee('5.00');

        // The seats M0 took on other tables; and a member without tables sees an empty list
        $this->get('/magic-tables/activity')->assertSee('Your seats on other tables');
        $this->actingAs($this->m[4])->get('/magic-tables/activity')->assertOk()->assertSee('Nobody has sat on your Magic Tables yet.');
        $this->actingAs($this->m[0])->get('/magic-tables/activity?level=2')->assertOk()->assertSee('Nobody has sat on your Magic Tables yet.');
        $this->get('/magic-tables/activity?level=99')->assertSessionHasErrors('level');

        // Sidebar: Magic Tables with the sub menu
        $this->get('/magic-tables')->assertSee('My Magic Tables')->assertSee(route('magic-tables.activity'));
        $this->actingAs(User::factory()->superAdmin()->create())->get('/magic-tables/activity')->assertForbidden();
    }

    /** The Root and a line of members below it, each the sponsor of the next. */
    private function rootChain(int $members): User
    {
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
        $this->seed(\Database\Seeders\RootUserSeeder::class);
        $root = app(\App\Services\Referral\RootUserService::class)->getRootUser();
        $previous = $root;
        foreach (range(1, $members) as $i) {
            $user = User::factory()->create(['name' => "Person {$i}", 'sponsor_id' => $previous->id]);
            app(MemberJoinService::class)->join($user, $previous);
            $this->m[$i] = $previous = $user->refresh();
        }

        return $root->refresh();
    }

    private function seated(User $owner): array
    {
        return MagicTable::where('user_id', $owner->id)->sole()->positions()->orderBy('position_no')->with('filledBy')->get()->pluck('filledBy.name')->all();
    }

    /** Client 2026-12-07: the Root never sits on a table; its own table is filled by the members after it. */
    public function test_the_root_never_takes_a_seat(): void
    {
        $root = $this->rootChain(6);

        $this->assertSame(0, MagicTablePosition::where('filled_by_user_id', $root->id)->count());
        $this->assertSame(['Person 1', 'Person 2', 'Person 3'], $this->seated($root));
        $this->assertSame(['Person 4', 'Person 5', 'Person 6'], $this->seated($this->m[1]));
    }
}