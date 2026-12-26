<?php

namespace App\Http\Requests\Stars;

use App\Data\StarFilters;
use App\Enums\StarCategory;
use App\Enums\StarSort;
use App\Enums\StarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListStarsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(StarCategory::class)],
            'status' => ['nullable', Rule::enum(StarStatus::class)],
            'sort' => ['nullable', Rule::enum(StarSort::class)],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    public function toFilters(): StarFilters
    {
        return new StarFilters(
            search: $this->filled('search') ? $this->string('search')->toString() : null,
            category: $this->enum('category', StarCategory::class),
            status: $this->enum('status', StarStatus::class),
            sort: $this->enum('sort', StarSort::class) ?? StarSort::Name,
            perPage: $this->integer('per_page', 12) ?: 12,
        );
    }
}
