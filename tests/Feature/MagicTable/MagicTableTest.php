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
 * A member's Table 1 starts when the first person joins under them, so a chain (each member invites the next) starts
 * tables in the order M0, M1, M2 … Seats go to the members in the order they activated (client 2026-12-06).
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

        // The oldest table first, each seat to the earliest activated member without a seat; nobody sits on their own table
        $this->assertSame(['Person 1', 'Person 2', 'Person 3'], $this->fillers(0));
        $this->assertFalse($this->table(0)->isActive());
        $this->assertNotNull($this->table(0)->completed_at);
        $this->assertSame(['Person 0', 'Person 4', 'Person 5'], $this->fillers(1));
        $this->assertFalse($this->table(1)->isActive());
        $this->assertSame([], $this->fillers(2));   // everybody has a Table 1 seat now
        $this->assertNull($this->table(5));
    }

    public function test_each_seat_pays_the_documented_account(): void
    {
        $this->chain(5);          // M0's table: Persons 1, 2, 3; M1's table: Persons 0 and 4
        $systems = app(CompanyAccountService::class)->systemBalances();

        $this->assertSame(10.0, $systems['club_fund']);   // seat 1 of both tables
        $this->assertSame(10.0, $systems['activation_fund']);   // seat 2 of both tables
        $this->assertSame(5.0, app(DemoWalletService::class)->summary($this->m[0])['table']);
        $this->assertSame(20.0, $systems['pending_rules'], 'Position 1 of the four tables that opened: use not confirmed (PBR-15)');
        $this->assertSame([0.0, 0.0], [$systems['magic_table'], $systems['circulation']]);

        // Every seat was paid from the member's own wallet; these demo members had none, so they got the 5 first
        $seat = DemoLedgerEntry::where('idempotency_key', 'like', 'table-entry:%')->where('source_user_id', $this->m[1]->id)->sole();
        $this->assertSame([$this->m[1]->id, '5.00'], [$seat->fromAccount->user_id, $seat->amount]);
        $this->assertSame(1, DemoLedgerEntry::where('idempotency_key', 'credit:table:1:'.$this->m[1]->id)->count());
        $this->assertSame(0.0, app(DemoWalletService::class)->balance(app(DemoWalletService::class)->wallet($this->m[1])));
    }

    public function test_the_sponsor_plays_no_part(): void
    {
        $this->chain(2);                                                   // M0's table is open
        $other = User::factory()->create(['name' => 'Other Tree']);
        app(MemberJoinService::class)->join($other, null);
        $child = User::factory()->create(['name' => 'Child']);
        app(MemberJoinService::class)->join($child, $other->refresh());    // starts Other Tree's table

        // Seats follow activation order only, across trees
        $this->assertSame(['Person 1', 'Other Tree', 'Child'], $this->fillers(0));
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

    /** Client 2026-12-07: seats the Root took before the rule are given back; the members after it move up. */
    public function test_old_root_seats_are_corrected(): void
    {
        $root = $this->rootChain(3);                                   // the table of Person 1 is open and empty
        $tables = app(MagicTableService::class);
        $table = MagicTable::where('user_id', $this->m[1]->id)->sole();
        (new \ReflectionMethod($tables, 'takeSeat'))->invoke($tables, $table, $root);   // as before the rule
        foreach ([4, 5] as $i) {
            $user = User::factory()->create(['name' => "Person {$i}", 'sponsor_id' => $this->m[$i - 1]->id]);
            app(MemberJoinService::class)->join($user, $this->m[$i - 1]);
            $this->m[$i] = $user->refresh();
        }
        $this->assertSame(['MAGICOR Root', 'Person 4', 'Person 5'], $this->seated($this->m[1]));

        // A member who reached Circle 1 and has no seat yet
        $free = User::factory()->create(['name' => 'Free Member', 'sponsor_id' => $this->m[5]->id]);
        $free->forceFill(['activation_status' => 'active', 'activated_at' => now(), 'join_sequence' => 99])->save();
        \App\Models\CircleMembership::create(['user_id' => $free->id, 'circle_id' => $table->circle_id, 'recycle_no' => 0,
            'status' => \App\Enums\MembershipStatus::Active, 'started_via' => \App\Enums\MembershipSource::Join, 'started_at' => now()]);

        $wallets = app(DemoWalletService::class);
        $before = fn (User $user) => [$wallets->balance($wallets->wallet($user)), $wallets->summary($user)['received']];
        [$rootBalance, $rootIncome] = $before($root);
        $owner = $before($this->m[1]);
        $p4 = $before($this->m[4]);
        $club = $wallets->balance($wallets->system(\App\Enums\DemoAccountType::ClubFund));
        $activation = $wallets->balance($wallets->system(\App\Enums\DemoAccountType::ActivationFund));

        $this->artisan('magicor:remove-root-seats')->expectsOutputToContain('3 seat(s) corrected. The ledger balances.')->assertSuccessful();

        $this->assertSame(['Person 4', 'Person 5', 'Free Member'], $this->seated($this->m[1]));
        $this->assertSame(0, MagicTablePosition::where('filled_by_user_id', $root->id)->count());
        $this->assertEquals([$rootBalance + 5, $rootIncome], $before($root->fresh()));       // the seat is given back, it is not income
        $this->assertEquals($owner, $before($this->m[1]->fresh()));                           // the owner's income does not change
        $this->assertEquals($p4, $before($this->m[4]->fresh()));                              // moved up, paid again with the refund
        $this->assertEquals(0.0, $wallets->balance($wallets->wallet($free)));                 // demo credits given, then paid
        $this->assertEquals([$club, $activation], [$wallets->balance($wallets->system(\App\Enums\DemoAccountType::ClubFund)), $wallets->balance($wallets->system(\App\Enums\DemoAccountType::ActivationFund))]);
        $this->assertSame(3, DemoLedgerEntry::where('category', \App\Enums\LedgerCategory::MagicTableRefund)->count());

        $entries = DemoLedgerEntry::count();
        $this->artisan('magicor:remove-root-seats')->expectsOutputToContain('0 seat(s) corrected')->assertSuccessful();
        $this->assertSame($entries, DemoLedgerEntry::count());
    }
}
