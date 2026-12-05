<?php

namespace App\Services\Auth;

use App\Enums\ActivationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Referral\ReferralCodeService;
use App\Services\Wallet\DemoCreditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a member with email, password and a permanent sponsor link. The ID stays Pending Activation:
 * entering Circle 1 is a separate step (MemberJoinService::activate).
 */
class RegistrationService
{
    private const ATTEMPTS = 5;

    public function __construct(private readonly ReferralCodeService $codes, private readonly DemoCreditService $credits)
    {
    }

    /**
     * @param  array{username: string, name: string, email: string, password: string, wallet_address: string, referral_code: string}  $data  validated input
     */
    public function register(array $data): User
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $this->create($data), 3);
            } catch (UniqueConstraintViolationException $e) {
                if (User::where('email', $data['email'])->exists()) {
                    throw ValidationException::withMessages(['email' => __('This email is already registered. Please log in.')]);
                }

                foreach (['username' => __('This username is taken. Please choose another.'), 'wallet_address' => __('This wallet address is already registered.')] as $field => $message) {
                    if (User::where($field, $data[$field])->exists()) {
                        throw ValidationException::withMessages([$field => $message]);
                    }
                }

                // Otherwise two members drew the same referral code at once: draw again.
                if ($attempt >= self::ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param  array{username: string, name: string, email: string, password: string, wallet_address: string, referral_code: string}  $data
     */
    private function create(array $data): User
    {
        // Locked, so the sponsor cannot be deactivated while this member is being created.
        $sponsor = User::query()->whereKey($this->codes->findSponsor($data['referral_code'])?->id)->sponsors()->lockForUpdate()->first();

        if (! $sponsor) {
            throw ValidationException::withMessages(['referral_code' => __(ReferralCodeService::INVALID)]);
        }

        $member = new User;
        $member->forceFill([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'wallet_address' => $data['wallet_address'],
            'password' => $data['password'],   // hashed by the model cast
            'referral_code' => $this->codes->generate(),
            'sponsor_id' => $sponsor->id,
            'role' => UserRole::User,
            'is_active' => true,
            'activation_status' => ActivationStatus::Pending,
            'last_login_at' => now(),
        ])->save();

        $this->credits->welcome($member);

        return $member;
    }
}
