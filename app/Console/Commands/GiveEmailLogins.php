<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Members who registered with a wallet have no email and no password, so they could not log in any more.
 * This gives them a fictional demo email and the shared demo password. Accounts with an email are never changed.
 */
class GiveEmailLogins extends Command
{
    protected $signature = 'magicor:give-email-logins';

    protected $description = 'Give former wallet members a demo email and the shared demo password';

    public function handle(): int
    {
        $password = config('magicor.seed.demo_user_password');

        if (! $password) {
            $this->error('Set MAGICOR_DEMO_USER_PASSWORD in .env first. Nothing was changed.');

            return self::FAILURE;
        }

        $rows = DB::transaction(fn () => User::whereNull('email')->where('role', '!=', UserRole::SuperAdmin->value)->orderBy('id')->lockForUpdate()->get()
            ->map(function (User $member) use ($password) {
                $member->forceFill(['email' => $this->freeEmail($member), 'password' => $password])->save();

                return [$member->id, $member->name, $member->email];
            }));

        $this->table(['ID', 'Name', 'Email'], $rows);
        $this->info($rows->count().' member(s) can now log in with the password in MAGICOR_DEMO_USER_PASSWORD.');

        return self::SUCCESS;
    }

    private function freeEmail(User $member): string
    {
        if ($member->isRoot() && ! User::where('email', config('magicor.root.email'))->exists()) {
            return config('magicor.root.email');
        }

        $name = Str::slug($member->name, '.') ?: 'member';
        $email = "{$name}@demo.magicor.test";

        return User::where('email', $email)->exists() ? "{$name}.{$member->id}@demo.magicor.test" : $email;
    }
}
