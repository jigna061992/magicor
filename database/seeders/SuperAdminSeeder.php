<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the Super Admin once. Re-running never changes an existing admin's password.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('magicor.seed');

        $admin = User::firstOrNew(['email' => $config['admin_email']]);

        if ($admin->exists) {
            $this->command?->info("Super Admin already exists: {$admin->email} (password unchanged).");

            return;
        }

        $password = $config['admin_password'] ?: Str::password(16);

        $admin->name = $config['admin_name'];
        $admin->password = $password;
        $admin->role = UserRole::SuperAdmin;
        $admin->is_active = true;
        $admin->email_verified_at = now();
        $admin->save();

        $this->command?->info("Super Admin created: {$admin->email}");

        if (! $config['admin_password']) {
            $this->command?->warn("Generated admin password (shown once, save it now): {$password}");
        }
    }
}
