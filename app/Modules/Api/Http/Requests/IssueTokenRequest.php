<?php

namespace App\Modules\Api\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueTokenRequest extends FormRequest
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
        $scopeKeys = array_keys((array) config('mgv_api.scopes', []));

        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:255'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['string', Rule::in([...$scopeKeys, '*'])],
            'expires_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
