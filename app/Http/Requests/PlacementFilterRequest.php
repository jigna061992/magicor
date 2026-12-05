<?php

namespace App\Http\Requests;

use App\Enums\PlacementSource;
use App\Enums\PlacementStatus;
use App\Models\Circle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlacementFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // the routes decide who may open the page
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kind' => ['nullable', Rule::enum(PlacementSource::class)],
            'status' => ['nullable', Rule::enum(PlacementStatus::class)],
            'circle' => ['nullable', 'integer', 'between:'.Circle::FIRST_LEVEL.','.Circle::LAST_LEVEL],
            'recycle' => ['nullable', 'integer', 'between:0,65535'],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }
}
