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
        foreach (['email' => Str::lower(...), 'referral_code' => Str::upper(...)] as $field => $change) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $change(trim($this->input($field)))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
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
            'referral_code.required' => __('A referral code is required to register.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => __('full name'), 'email' => __('email address')];
    }
}
