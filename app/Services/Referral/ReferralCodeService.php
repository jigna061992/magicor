<?php

namespace App\Services\Referral;

use App\Models\User;

class ReferralCodeService
{
    public const INVALID = 'Invalid Referral Code. Please enter a valid sponsor code.';

    /** No 0/O/1/I to avoid typing mistakes. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        do {
            $code = 'MAG-';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * The active member (or root) who owns this referral code.
     */
    public function findSponsor(?string $code): ?User
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : User::query()->sponsors()->where('referral_code', $code)->first();
    }

    /** Registration link built from the configured application URL. */
    public function link(User $user): string
    {
        return rtrim(config('app.url'), '/').route('register', ['ref' => $user->referral_code], false);
    }
}
