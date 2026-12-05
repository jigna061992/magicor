<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fictional demo users (emails on the reserved .test domain).
 * Tops up to the configured count, so it is safe to run more than once.
 */
class DemoUserSeeder extends Seeder
{
    public const EMAIL_DOMAIN = 'demo.magicor.test';

    public function run(): void
    {
        $config = config('magicor.seed');

        $existing = User::where('email', 'like', '%@'.self::EMAIL_DOMAIN)->count();
        $missing = max(0, $config['demo_user_count'] - $existing);

        if ($missing === 0) {
            $this->command?->info("Demo users already present ({$existing}).");

            return;
        }

        $password = $config['demo_user_password'] ?: Str::password(12, symbols: false);
        $hash = Hash::make($password);

        for ($i = $existing + 1; $i <= $existing + $missing; $i++) {
            $factory = User::factory();

            // Every 6th demo user is inactive, so filters have something to show.
            if ($i % 6 === 0) {
                $factory = $factory->inactive();
            }

            $factory->create([
                'email' => sprintf('demo%03d@%s', $i, self::EMAIL_DOMAIN),
                'password' => $hash,
                'created_at' => now()->subDays(random_int(0, 30)),
            ]);
        }

        $this->command?->info("Created {$missing} demo users (demo001@".self::EMAIL_DOMAIN.' ...).');

        if (! $config['demo_user_password']) {
            $this->command?->warn("Generated demo user password (shown once): {$password}");
        }
    }
}
