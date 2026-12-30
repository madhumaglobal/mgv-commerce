<?php

namespace App\Modules\Categories\Contracts;

use App\Modules\Categories\Models\Category;
use Illuminate\Support\Collection;

interface CategoryRepositoryContract
{
    public function find(string $id): ?Category;

    /**
     * @return Collection<int, Category>
     */
    public function allOrdered(): Collection;

    /**
     * Nested tree nodes: id, name, slug, is_active, sort_order, children[].
     *
     * @return list<array<string, mixed>>
     */
    public function tree(bool $activeOnly = false): array;

    /**
     * Flat indented options for parent selects.
     *
     * @return list<array{id: string, label: string, depth: int}>
     */
    public function flatOptions(?string $excludeId = null): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Category;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Category $category, array $attributes): Category;

    public function delete(Category $category): void;

    /**
     * @param  list<string>  $attributeIds
     * @param  array<string, array{is_required?: bool, is_filterable?: bool, sort_order?: int}>  $config
     */
    public function syncAttributes(Category $category, array $attributeIds, array $config = []): void;
}
