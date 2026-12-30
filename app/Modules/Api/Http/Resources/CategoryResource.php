<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Categories\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'parent_id' => $this->parent_id,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'depth' => (int) $this->depth,
        ];

        if ($this->description !== null && $this->description !== '') {
            $payload['description'] = $this->description;
        }

        return $payload;
    }
}
