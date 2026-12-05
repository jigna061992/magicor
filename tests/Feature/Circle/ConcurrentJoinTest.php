<?php

namespace Tests\Feature\Circle;

use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\CompanyAccountService;
use Database\Seeders\CircleSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Real parallel processes on a temporary MySQL database: SQLite has no row locks, so it cannot prove this.
 * Skipped when MySQL is not running.
 */
class ConcurrentJoinTest extends TestCase
{
    private const DATABASE = 'magicor_concurrency_test';

    private ?PDO $server = null;

    protected function setUp(): void
    {
        parent::setUp();
        $mysql = config('database.connections.mysql');

        try {
            $this->server = new PDO("mysql:host={$mysql['host']};port={$mysql['port']}", $mysql['username'], $mysql['password'], [PDO::ATTR_TIMEOUT => 3]);
        } catch (PDOException) {
            $this->markTestSkipped('MySQL is not running.');
        }

        $this->server->exec('DROP DATABASE IF EXISTS '.self::DATABASE);
        $this->server->exec('CREATE DATABASE '.self::DATABASE.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => self::DATABASE]);
        DB::purge('mysql');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(CircleSeeder::class);
    }

    protected function tearDown(): void
    {
        if ($this->server) {
            DB::purge('mysql');
            $this->server->exec('DROP DATABASE IF EXISTS '.self::DATABASE);
        }
        parent::tearDown();
    }

    public function test_simultaneous_joins_never_share_a_position(): void
    {
        $sponsor = User::factory()->create();
        app(MemberJoinService::class)->join($sponsor, null);
        $members = User::factory()->count(8)->create();

        $this->assertSame(array_fill(0, 8, 'ok'), $this->joinTogether($members, $sponsor));
        $this->assertSame(0.0, app(CompanyAccountService::class)->systemBalances()['circulation']);

        // Every member sits in exactly one direct-referral position, in boards of exactly three.
        $direct = CirclePosition::where('source', 'direct_referral')->get();
        $this->assertCount(8, $direct);
        $this->assertCount(8, $direct->pluck('filled_by_user_id')->unique());
        CircleMembership::withCount('positions')->get()->each(fn ($board) => $this->assertSame(3, $board->positions_count));

        // 8 referrals = two full boards and two positions in Recycle 2.
        $this->assertSame([3, 3, 2], CircleMembership::where('user_id', $sponsor->id)
            ->whereHas('circle', fn ($q) => $q->where('level', 1))->orderBy('recycle_no')->get()
            ->map(fn ($board) => $board->positions()->whereNotNull('filled_at')->count())->all());
        $this->assertSame(range(1, 9), User::orderBy('join_sequence')->pluck('join_sequence')->all());
    }

    public function test_one_member_clicking_many_times_at_once_joins_only_once(): void
    {
        $sponsor = User::factory()->create();
        app(MemberJoinService::class)->join($sponsor, null);
        $member = User::factory()->create();

        $results = $this->joinTogether(collect(array_fill(0, 6, $member)), $sponsor);

        $this->assertCount(1, array_keys($results, 'ok', true), implode("\n", $results));
        $this->assertCount(5, array_filter($results, fn (string $r) => str_contains($r, 'has already joined Circle 1')), implode("\n", $results));
        $this->assertSame(1, $member->circleMemberships()->count());
        $this->assertSame(1, CirclePosition::where('filled_by_user_id', $member->id)->count());
        $this->assertSame(1, DemoLedgerEntry::where('source_user_id', $member->id)->where('category', 'join_entry')->count());
    }

    /**
     * @return list<string> output of each process
     */
    private function joinTogether(Collection $members, User $sponsor): array
    {
        $startAt = microtime(true) + 4;

        return $members->map(function (User $member) use ($sponsor, $startAt) {
            $worker = new Process(
                [PHP_BINARY, base_path('tests/Support/join_worker.php'), $member->id, $sponsor->id, sprintf('%.6F', $startAt)],
                base_path(),
                ['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => self::DATABASE, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array'],
            );
            $worker->setTimeout(60)->start();

            return $worker;
        })->map(function (Process $worker) {
            $worker->wait();

            return trim($worker->getOutput().$worker->getErrorOutput());
        })->all();
    }
}
