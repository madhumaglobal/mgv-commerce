<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Validation\ValidationException;

class AttributeValueValidator
{
    /**
     * Validate and normalize a raw product attribute value for persistence.
     *
     * @return array{attribute_value_id: ?string, value_text: ?string, value_number: ?float, value_boolean: ?bool}
     */
    public function validate(Attribute $attribute, mixed $raw): array
    {
        if (! $attribute->is_active) {
            throw ValidationException::withMessages([
                'attribute' => "Attribute [{$attribute->code}] is inactive.",
            ]);
        }

        return match ($attribute->type) {
            AttributeType::Text => $this->text($raw),
            AttributeType::Number => $this->number($raw),
            AttributeType::Boolean => $this->boolean($raw),
            AttributeType::Select, AttributeType::Color => $this->predefined($attribute, $raw),
        };
    }

    /**
     * @return array{attribute_value_id: null, value_text: string, value_number: null, value_boolean: null}
     */
    private function text(mixed $raw): array
    {
        if (! is_scalar($raw) || (is_string($raw) && trim($raw) === '')) {
            throw ValidationException::withMessages(['value' => 'Text attribute value is required.']);
        }

        $text = trim((string) $raw);
        if (mb_strlen($text) > 5000) {
            throw ValidationException::withMessages(['value' => 'Text attribute value is too long.']);
        }

        return [
            'attribute_value_id' => null,
            'value_text' => $text,
            'value_number' => null,
            'value_boolean' => null,
        ];
    }

    /**
     * @return array{attribute_value_id: null, value_text: null, value_number: float, value_boolean: null}
     */
    private function number(mixed $raw): array
    {
        if (! is_numeric($raw)) {
            throw ValidationException::withMessages(['value' => 'Number attribute value must be numeric.']);
        }

        return [
            'attribute_value_id' => null,
            'value_text' => null,
            'value_number' => (float) $raw,
            'value_boolean' => null,
        ];
    }

    /**
     * @return array{attribute_value_id: null, value_text: null, value_number: null, value_boolean: bool}
     */
    private function boolean(mixed $raw): array
    {
        $normalized = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($normalized === null && ! in_array($raw, [0, 1, '0', '1', true, false], true)) {
            throw ValidationException::withMessages(['value' => 'Boolean attribute value must be true or false.']);
        }

        return [
            'attribute_value_id' => null,
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => (bool) ($normalized ?? $raw),
        ];
    }

    /**
     * @return array{attribute_value_id: string, value_text: null, value_number: null, value_boolean: null}
     */
    private function predefined(Attribute $attribute, mixed $raw): array
    {
        $value = null;

        if (is_string($raw) && $raw !== '') {
            $value = AttributeValue::query()
                ->where('attribute_id', $attribute->id)
                ->where(function ($query) use ($raw) {
                    $query->whereKey($raw)->orWhere('value', $raw);
                })
                ->active()
                ->first();
        }

        if (! $value) {
            throw ValidationException::withMessages([
                'value' => "Invalid value for attribute [{$attribute->code}].",
            ]);
        }

        if ($attribute->type === AttributeType::Color && ! preg_match('/^#?[0-9A-Fa-f]{3,8}$|^[a-z0-9\-]+$/i', $value->value)) {
            throw ValidationException::withMessages(['value' => 'Color attribute value is invalid.']);
        }

        return [
            'attribute_value_id' => $value->id,
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
        ];
    }
}
