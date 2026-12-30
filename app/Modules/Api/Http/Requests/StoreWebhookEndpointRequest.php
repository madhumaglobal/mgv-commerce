<?php

namespace App\Modules\Api\Http\Requests;

use App\Modules\Api\Enums\WebhookEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebhookEndpointRequest extends FormRequest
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
        $eventValues = array_map(fn (WebhookEventType $type) => $type->value, WebhookEventType::cases());

        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'secret' => ['required', 'string', 'min:16', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in([...$eventValues, '*'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
