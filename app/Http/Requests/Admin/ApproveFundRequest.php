<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Approving a member's fund request. The admin can change the amount; the member and the request come from the saved row.
 */
class ApproveFundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['amount' => ['required', 'decimal:0,2', 'gt:0', 'max:1000000']];
    }
}
