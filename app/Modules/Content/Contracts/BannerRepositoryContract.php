<?php

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Models\Banner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface BannerRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @return Collection<int, Banner>
     */
    public function publishedOptions(): Collection;

    public function findLive(string $id): ?Banner;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Banner;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Banner $banner, array $attributes): Banner;

    public function delete(Banner $banner): void;

    /**
     * @param  list<string>  $orderedIds
     */
    public function reorder(array $orderedIds): void;
}
