<?php

namespace App\Console\Commands;

use Database\Seeders\RecycleDemoSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * Builds the Recycle 1 to 24 demo in its own database. The normal database is never touched,
 * and an existing demo database is kept as it is.
 */
class BuildRecycleDemo extends Command
{
    public const DATABASE = 'magicor_circle_demo';

    private const PORT = 8001;

    protected $signature = 'magicor:recycle-demo {--serve : Open the demo on port 8001 afterwards}';

    protected $description = 'Create a separate demo database in which one member passes Recycle 22';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('This command needs the MySQL connection.');

            return self::FAILURE;
        }

        DB::statement('CREATE DATABASE IF NOT EXISTS '.self::DATABASE.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        config(['database.connections.mysql.database' => self::DATABASE]);
        DB::purge('mysql');

        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => SuperAdminSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => RecycleDemoSeeder::class, '--force' => true]);

        return $this->option('serve') ? $this->serve() : self::SUCCESS;
    }

    private function serve(): int
    {
        $this->info('Open http://127.0.0.1:'.self::PORT.'/admin/login and sign in as '.RecycleDemoSeeder::MEMBER_EMAIL.'. Press Ctrl+C to stop.');

        // The other cookie name keeps you signed in on the normal port.
        $server = new Process(
            [PHP_BINARY, 'artisan', 'serve', '--host=127.0.0.1', '--port='.self::PORT, '--no-reload'],
            base_path(),
            ['DB_DATABASE' => self::DATABASE, 'SESSION_COOKIE' => 'magicor_recycle_demo_session'],
            timeout: null,
        );

        return $server->run(fn (string $type, string $output) => $this->output->write($output));
    }
}
