<?php

namespace App\Services\Referral;

use App\Enums\UserRole;
use App\Models\User;
use RuntimeException;

/**
 * The one Root Member: start of the referral tree, no sponsor, no admin rights.
 */
class RootUserService
{
    public function getRootUser(): ?User
    {
        return User::where('role', UserRole::Root->value)->first();
    }

    /**
     * Returns the existing root unchanged, or creates it.
     *
     * @throws RuntimeException when the configured email, password or code cannot be used
     */
    public function createRootUser(?string $email, ?string $password, ?string $referralCode): User
    {
        if ($root = $this->getRootUser()) {
            return $root;
        }

        $email = strtolower(trim((string) $email));
        $code = strtoupper(trim((string) $referralCode));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAGICOR_ROOT_EMAIL is missing or invalid. Set it in .env, then run the seeder again.');
        }

        if (strlen((string) $password) < 8) {
            throw new RuntimeException('The root password must have at least 8 characters (MAGICOR_ROOT_PASSWORD).');
        }

        if (! preg_match('/\A[A-Z0-9-]{4,16}\z/', $code)) {
            throw new RuntimeException('MAGICOR_ROOT_REFERRAL_CODE must be 4 to 16 letters, digits or dashes.');
        }

        if (User::where('email', $email)->exists()) {
            throw new RuntimeException('MAGICOR_ROOT_EMAIL already belongs to another user.');
        }

        if (User::where('referral_code', $code)->exists()) {
            throw new RuntimeException('MAGICOR_ROOT_REFERRAL_CODE already belongs to another user.');
        }

        $root = new User;
        $root->forceFill([
            'name' => 'MAGICOR Root',
            'email' => $email,
            'password' => $password,
            'referral_code' => $code,
            'sponsor_id' => null,
            'role' => UserRole::Root,
            'is_active' => true,
        ])->save();

        return $root;
    }

    /**
     * Problems with the root account; an empty list means it is healthy.
     *
     * @return list<string>
     */
    public function validateRootUser(): array
    {
        $roots = User::where('role', UserRole::Root->value)->get();

        if ($roots->count() !== 1) {
            return ["Expected exactly one root user, found {$roots->count()}."];
        }

        $root = $roots->first();

        return array_values(array_filter([
            $root->sponsor_id !== null ? 'The root user must not have a sponsor.' : null,
            ! $root->referral_code ? 'The root user has no referral code.' : null,
            ! $root->email || ! $root->password ? 'The root user has no email or password, so it cannot log in.' : null,
            ! $root->is_active ? 'The root user is not active.' : null,
        ]));
    }
}
