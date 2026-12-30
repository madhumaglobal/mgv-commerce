<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AttributeRepositoryContract
{
    public function find(string $id): ?Attribute;

    /**
     * @return Collection<int, Attribute>
     */
    public function allOrdered(bool $activeOnly = false): Collection;

    public function paginate(?string $search = null, ?string $type = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Attribute;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Attribute $attribute, array $attributes): Attribute;

    public function delete(Attribute $attribute): void;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createValue(Attribute $attribute, array $data): AttributeValue;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateValue(AttributeValue $value, array $data): AttributeValue;

    public function deleteValue(AttributeValue $value): void;
}
