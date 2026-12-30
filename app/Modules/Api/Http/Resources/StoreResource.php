<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Store\Data\StoreSettingsData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StoreSettingsData
 */
class StoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var StoreSettingsData $settings */
        $settings = $this->resource;
        $maintenance = $settings->maintenance;

        return [
            'name' => $settings->name,
            'currency' => $settings->currency,
            'locale' => $settings->locale,
            'timezone' => $settings->timezone,
            'country' => $settings->country,
            'contact' => [
                'email' => $settings->contactEmail,
                'phone' => $settings->contactPhone,
                'address_line1' => $settings->addressLine1,
                'address_line2' => $settings->addressLine2,
                'city' => $settings->city,
                'state' => $settings->state,
                'postal_code' => $settings->postalCode,
            ],
            'store_type' => $settings->storeType,
            'online_ordering' => $settings->sellsOnline(),
            'maintenance_mode' => (bool) ($maintenance['enabled'] ?? false),
        ];
    }
}
