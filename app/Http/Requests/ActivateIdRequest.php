<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A member pays for activating an ID. Only the ID and which of the member's funds pays: the amount is the Circle 1
 * amount, decided on the server.
 */
class ActivateIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->user()->isSuperAdmin() && $this->user()->isActivated();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
            'source' => ['required', Rule::in(['activation', 'wallet'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['user_id' => 'User ID', 'source' => 'fund'];
    }
}
