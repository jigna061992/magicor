<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An activated member asks the admin for a demo fund. Only the amount and a note: who receives it is always the member.
 */
class SubmitFundRequest extends FormRequest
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
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
