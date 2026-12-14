<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\Referral\ReferralCodeService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['username' => Str::lower(...), 'email' => Str::lower(...), 'wallet_address' => Str::lower(...), 'referral_code' => Str::upper(...)] as $field => $change) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $change(trim($this->input($field)))]);
            }
        }

        // Optional fields left empty are saved as "none" (client 2026-12-11)
        foreach (['email', 'wallet_address'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }

        // Phone: spaces, dashes and brackets are only formatting
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/[\s\-().]/', '', $this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_.]+$/', Rule::unique(User::class)],
            // Client 2026-12-11: email and wallet address optional, phone number required
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            // MetaMask (BEP-20) address. Only saved: no signature and no transaction (SIMULATION ONLY). Can be added later in the profile. Several IDs may share one address.
            'wallet_address' => ['nullable', 'string', 'regex:/^0x[a-f0-9]{40}$/'],
            'referral_code' => ['bail', 'required', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) {
                if (! app(ReferralCodeService::class)->findSponsor($value)) {
                    $fail(__(ReferralCodeService::INVALID));
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('This email is already registered. Please log in.'),
            'username.unique' => __('This username is taken. Please choose another.'),
            'username.regex' => __('Use only letters, numbers, dots and underscores.'),
            'wallet_address.regex' => __('Enter a wallet address like 0x followed by 40 letters and numbers, or connect MetaMask.'),
            'referral_code.required' => __('A referral code is required to register.'),
            'phone.regex' => __('Enter a phone number of 10 to 15 digits, for example 9876543210 or +919876543210.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['username' => __('username'), 'email' => __('email address'), 'phone' => __('phone number'), 'wallet_address' => __('wallet address')];
    }
}