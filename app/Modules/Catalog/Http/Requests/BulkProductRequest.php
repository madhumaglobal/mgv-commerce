<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('products.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['publish', 'draft', 'archive', 'feature', 'unfeature', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['string', Rule::exists('products', 'id')],
        ];
    }
}
