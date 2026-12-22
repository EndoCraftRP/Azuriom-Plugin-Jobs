<?php

namespace Azuriom\Plugin\Jobs\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PositionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
            'summary' => ['nullable', 'string', 'max:255'],
            'is_open' => ['nullable', 'boolean'],
            'max_pending' => ['nullable', 'integer', 'min:1'],
            'order' => ['nullable', 'integer', 'min:0'],
            'published_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'show_applications_count' => ['nullable', 'boolean'],
            'keywords' => ['nullable', 'string'],
            'fields' => ['nullable', 'array'],
        ];
    }
}
