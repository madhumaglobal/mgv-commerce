<?php

namespace App\Modules\Categories\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('categories.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'parent_id' => ['nullable', 'string', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'attribute_ids' => ['sometimes', 'array'],
            'attribute_ids.*' => ['string', Rule::exists('attributes', 'id')],
            'attribute_config' => ['sometimes', 'array'],
            'attribute_config.*.is_required' => ['sometimes', 'boolean'],
            'attribute_config.*.is_filterable' => ['sometimes', 'boolean'],
            'attribute_config.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['is_active', 'remove_image'] as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }

        if ($this->input('parent_id') === '') {
            $merge['parent_id'] = null;
        }

        $this->merge($merge);
    }
}
