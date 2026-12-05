<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Root = 'root';          // the first member, created only by RootUserSeeder; no admin rights
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Root => 'Root Member',
            self::User => 'Normal User',
        };
    }

    /**
     * @return array<string, string> value => label, for filters and selects.
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }

    /**
     * Roles that can sponsor new members.
     *
     * @return list<string>
     */
    public static function sponsorValues(): array
    {
        return [self::Root->value, self::User->value];
    }
}
