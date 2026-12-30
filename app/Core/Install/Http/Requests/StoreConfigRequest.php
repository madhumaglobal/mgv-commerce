<?php

namespace App\Core\Install\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConfigRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'locale' => ['required', 'string', 'max:12'],
            'timezone' => ['required', 'timezone'],
            'country' => ['required', 'string', 'size:2'],
        ];
    }
}
