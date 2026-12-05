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
 * A member's Table 1 starts when the first person joins under them, so a chain
 * (each member invites the next) starts tables in the order M0, M1, M2 …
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

        $this->assertSame(['Person 1', 'Person 2', 'Person 3'], $this->fillers(0));
        $this->assertFalse($this->table(0)->isActive());
        $this->assertNotNull($this->table(0)->completed_at);
        $this->assertSame(['Person 4'], $this->fillers(1));
        $this->assertTrue($this->table(1)->isActive());
        $this->assertNull($this->table(5));
    }

    public function test_each_seat_pays_the_documented_account(): void
    {
        $this->chain(5);          // M0's table: seats 1, 2, 3 filled
        $systems = app(CompanyAccountService::class)->systemBalances();

        $this->assertSame(5.0, $systems['club_fund']);
        $this->assertSame(5.0, $systems['activation_fund']);
        $this->assertSame(5.0, app(DemoWalletService::class)->summary($this->m[0])['table']);
        $this->assertSame(5.0, $systems['pending_rules'], 'The first ID of a level has no open table to sit in');
        $this->assertSame([0.0, 0.0], [$systems['magic_table'], $systems['circulation']]);
    }

    public function test_the_sponsor_plays_no_part(): void
    {
        $this->chain(2);                                                   // M0's table is open
        $other = User::factory()->create(['name' => 'Other Tree']);
        app(MemberJoinService::class)->join($other, null);
        $child = User::factory()->create();
        app(MemberJoinService::class)->join($child, $other->refresh());    // starts Other Tree's table

        $this->assertSame(['Other Tree'], $this->fillers(0));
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
        // The seats' own entries and the 5% / 10% taken from the table income
        DemoLedgerEntry::whereNotNull('magic_table_position_id')->toBase()->delete();
        MagicTablePosition::query()->delete();
        MagicTable::query()->delete();

        $this->artisan('magicor:start-magic-tables')->expectsOutputToContain('6 Magic Table(s) opened')->assertSuccessful();
        $this->assertSame($expected, [$this->fillers(0), $this->fillers(1), app(CompanyAccountService::class)->systemBalances()]);
        $this->artisan('magicor:start-magic-tables')->expectsOutputToContain('0 Magic Table(s) opened')->assertSuccessful();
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
}
