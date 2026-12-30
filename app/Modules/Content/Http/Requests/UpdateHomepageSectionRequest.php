<?php

namespace App\Modules\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->can('content.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_enabled' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'config' => ['nullable', 'array'],
            'config.title' => ['nullable', 'string', 'max:255'],
            'config.heading' => ['nullable', 'string', 'max:255'],
            'config.subheading' => ['nullable', 'string', 'max:500'],
            'config.cta_label' => ['nullable', 'string', 'max:120'],
            'config.cta_url' => ['nullable', 'string', 'max:500'],
            'config.limit' => ['nullable', 'integer', 'min:1', 'max:24'],
            'config.banner_id' => ['nullable', 'string'],
            'config.body' => ['nullable', 'string'],
        ];
    }
}
