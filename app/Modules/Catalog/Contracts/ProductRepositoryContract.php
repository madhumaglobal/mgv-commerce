<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ProductRepositoryContract
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product;

    public function duplicate(Product $product): Product;

    public function archive(Product $product): Product;

    public function delete(Product $product): void;

    /**
     * @param  list<string>  $ids
     */
    public function bulk(string $action, array $ids): int;

    /**
     * @param  list<UploadedFile>  $files
     */
    public function storeImages(Product $product, array $files, bool $setPrimaryIfEmpty = true): void;

    public function deleteImage(Product $product, string $imageId): void;

    public function setPrimaryImage(Product $product, string $imageId): void;

    /**
     * @param  list<array{attribute_id: string, attribute_value_ids: list<string>}>  $axes
     * @param  array<string, mixed>  $defaults
     * @return list<ProductVariant>
     */
    public function generateVariants(Product $product, array $axes, array $defaults = []): array;

    public function exportCsv(array $filters = []): StreamedResponse;

    public function importCsv(UploadedFile $file): array;
}
