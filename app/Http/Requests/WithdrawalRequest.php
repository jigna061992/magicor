<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawalRequest extends FormRequest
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
        return ['amount' => ['required', 'decimal:0,2', 'gt:0', 'max:100000000']];
    }
}
