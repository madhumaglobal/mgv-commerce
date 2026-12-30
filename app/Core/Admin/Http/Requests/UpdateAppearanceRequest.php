<?php

namespace App\Core\Admin\Http\Requests;

use App\Core\Themes\StoreAppearance;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAppearanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('themes.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return StoreAppearance::rules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (['light', 'dark'] as $mode) {
            foreach (StoreAppearance::COLORS as $key => $label) {
                $names["colors.{$mode}.{$key}"] = "{$mode} mode ".strtolower($label).' color';
            }
        }

        return $names;
    }

    /**
     * @return array<string, mixed>
     */
    public function appearance(): array
    {
        return StoreAppearance::fromInput($this->validated());
    }
}
