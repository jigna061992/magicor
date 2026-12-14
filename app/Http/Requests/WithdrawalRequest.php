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
        // No input: every withdrawal is the fixed amount (config magicor.withdrawal.amount)
        return [];
    }
}
