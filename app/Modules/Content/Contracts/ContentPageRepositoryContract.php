<?php

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Models\ContentPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ContentPageRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @return Collection<int, ContentPage>
     */
    public function publishedOrdered(): Collection;

    public function findPublishedBySlug(string $slug): ContentPage;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ContentPage;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ContentPage $page, array $attributes): ContentPage;

    public function delete(ContentPage $page): void;

    /**
     * @param  list<string>  $orderedIds
     */
    public function reorder(array $orderedIds): void;
}
