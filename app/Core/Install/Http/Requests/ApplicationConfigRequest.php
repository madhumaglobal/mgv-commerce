<?php

namespace App\Core\Install\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplicationConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'debug' => $this->boolean('debug'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['nullable', 'string', 'max:255'],
            'app_url' => ['required', 'url', 'max:255'],
            'debug' => ['sometimes', 'boolean'],
        ];
    }
}
