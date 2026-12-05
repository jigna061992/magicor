<?php

namespace App\Http\Requests\Admin;

use App\Models\Circle;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EligibilityFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'circle' => ['nullable', 'integer', 'between:'.Circle::FIRST_LEVEL.','.Circle::LAST_LEVEL],
            'status' => ['nullable', Rule::in(['hold', 'released', 'eligible', 'not_eligible'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }
}
