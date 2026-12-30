<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\AttributeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('catalog.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'code' => ['nullable', 'string', 'max:64', 'alpha_dash'],
            'type' => ['required', Rule::in(AttributeType::values())],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_filterable' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['is_filterable', 'is_active'] as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }
        $this->merge($merge);
    }
}
