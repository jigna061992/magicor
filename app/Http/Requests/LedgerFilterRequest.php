<?php

namespace App\Http\Requests;

use App\Enums\LedgerCategory;
use App\Models\Circle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LedgerFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'circle' => ['nullable', 'integer', 'between:'.Circle::FIRST_LEVEL.','.Circle::LAST_LEVEL],
            'recycle' => ['nullable', 'integer', 'between:0,65535'],
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(LedgerCategory::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }
}
