<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Client 2026-12-11: email is optional, the phone number can be added or changed, and a member who registered without a
 * wallet address can add it here once. A saved wallet address is permanent (User model), so it is not accepted again.
 */
class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['email' => Str::lower(...), 'wallet_address' => Str::lower(...)] as $field => $change) {
            if (is_string($this->input($field))) {
                $value = $change(trim($this->input($field)));
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }

        if (is_string($this->input('phone'))) {
            $phone = preg_replace('/[\s\-().]/', '', $this->input('phone'));
            $this->merge(['phone' => $phone === '' ? null : $phone]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            // Members from before 2026-12-11 have no phone number and may keep it that way; once saved it cannot be removed
            'phone' => [$user->phone === null ? 'nullable' : 'required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'wallet_address' => $user->wallet_address === null
                ? ['nullable', 'string', 'regex:/^0x[a-f0-9]{40}$/']
                : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a phone number of 10 to 15 digits, for example 9876543210 or +919876543210.'),
            'wallet_address.regex' => __('Enter a wallet address like 0x followed by 40 letters and numbers, or connect MetaMask.'),
            'wallet_address.prohibited' => __('Your wallet address is already saved and cannot be changed.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['phone' => __('phone number'), 'wallet_address' => __('wallet address')];
    }
}