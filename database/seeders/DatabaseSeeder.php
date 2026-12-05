<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([CompanyAccountSeeder::class, RootUserSeeder::class, SuperAdminSeeder::class, CircleSeeder::class]);

        // Fictional members only when MAGICOR_DEMO_USER_COUNT asks for them.
        if (config('magicor.seed.demo_user_count') > 0) {
            $this->call([DemoUserSeeder::class, DemoNetworkSeeder::class]);
        }
    }
}
