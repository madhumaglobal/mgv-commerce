<?php

namespace App\Core\Install\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DatabaseConfigRequest extends FormRequest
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
        $connection = $this->input('connection', 'mysql');

        return [
            'connection' => ['required', Rule::in(['mysql', 'sqlite'])],
            'host' => [Rule::requiredIf($connection === 'mysql'), 'nullable', 'string', 'max:255'],
            'port' => [Rule::requiredIf($connection === 'mysql'), 'nullable', 'string', 'max:10'],
            'database' => ['required', 'string', 'max:255'],
            'username' => [Rule::requiredIf($connection === 'mysql'), 'nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }
}
