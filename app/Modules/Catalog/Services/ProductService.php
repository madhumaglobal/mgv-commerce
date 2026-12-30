<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\Money;
use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Catalog\Contracts\ProductRepositoryContract;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductService implements ProductRepositoryContract
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
        private readonly SkuGenerator $skus,
        private readonly ProductImageService $images,
        private readonly ProductVariantGenerator $variantGenerator,
        private readonly ProductCsvService $csv,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters = []): Builder
    {
        return Product::query()
            ->with(['brand', 'primaryImage', 'defaultVariant', 'categories'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.$term.'%';
                $query->where(function (Builder $inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('barcode', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', $like));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['brand_id'] ?? null, fn (Builder $q, string $brandId) => $q->where('brand_id', $brandId))
            ->when($filters['category_id'] ?? null, function (Builder $q, string $categoryId) {
                $q->whereHas('categories', fn (Builder $c) => $c->whereKey($categoryId));
            })
            ->when(array_key_exists('featured', $filters) && $filters['featured'] !== null && $filters['featured'] !== '', function (Builder $q) use ($filters) {
                $q->where('is_featured', filter_var($filters['featured'], FILTER_VALIDATE_BOOLEAN));
            })
            ->when(($filters['trashed'] ?? null) === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->when(($filters['trashed'] ?? null) === 'with', fn (Builder $q) => $q->withTrashed());
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $sort = (string) ($filters['sort'] ?? 'updated_at');
        $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['name', 'sku', 'status', 'type', 'updated_at', 'created_at', 'is_featured'];

        if (! in_array($sort, $allowed, true)) {
            $sort = 'updated_at';
        }

        return $this->query($filters)
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $type = ProductType::from($data['type']);
            $status = ProductStatus::from($data['status'] ?? ProductStatus::Draft->value);
            $sku = $this->skus->unique($data['sku'] ?? $data['name']);

            $product = Product::query()->create([
                'name' => $data['name'],
                'slug' => $this->slugs->generate(Product::class, $data['slug'] ?? $data['name']),
                'type' => $type,
                'sold_by' => $data['sold_by'] ?? 'piece',
                'weight_unit' => ($data['sold_by'] ?? 'piece') === 'weight' ? ($data['weight_unit'] ?? 'kg') : null,
                'status' => $status,
                'sku' => $sku,
                'barcode' => $data['barcode'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'tax_class' => $data['tax_class'] ?? null,
                'weight' => $data['weight'] ?? null,
                'length' => $data['length'] ?? null,
                'width' => $data['width'] ?? null,
                'height' => $data['height'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'published_at' => $status === ProductStatus::Published ? now() : null,
                'archived_at' => $status === ProductStatus::Archived ? now() : null,
            ]);

            $this->syncRelations($product, $data);

            $regular = Money::of((string) ($data['regular_price'] ?? '0'));
            $this->assertSalePrice($regular, $data['sale_price'] ?? null);

            $product->variants()->create([
                'sku' => $sku,
                'barcode' => $product->barcode,
                'name' => $product->name,
                'regular_price' => $regular,
                'sale_price' => Money::normalize(isset($data['sale_price']) ? (string) $data['sale_price'] : null),
                'online_price' => Money::normalize(isset($data['online_price']) ? (string) $data['online_price'] : null),
                'cost_price' => Money::normalize(isset($data['cost_price']) ? (string) $data['cost_price'] : null),
                'weight' => $data['weight'] ?? null,
                'length' => $data['length'] ?? null,
                'width' => $data['width'] ?? null,
                'height' => $data['height'] ?? null,
                'stock_reference' => $data['stock_reference'] ?? null,
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 0,
            ]);

            if (! empty($data['images'])) {
                $this->images->storeMany($product, $data['images']);
            }

            return $product->fresh(['variants', 'categories', 'images', 'brand']);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            if (isset($data['type']) && $data['type'] !== $product->type->value) {
                throw ValidationException::withMessages([
                    'type' => 'Product type cannot be changed after creation.',
                ]);
            }

            $status = isset($data['status'])
                ? ProductStatus::from($data['status'])
                : $product->status;

            if (array_key_exists('sku', $data) && filled($data['sku']) && $data['sku'] !== $product->sku) {
                if ($this->skus->exists((string) $data['sku'], $product->defaultVariant?->id, $product->id)) {
                    throw ValidationException::withMessages(['sku' => 'SKU must be unique.']);
                }
                $product->sku = (string) $data['sku'];
            }

            $product->fill([
                'name' => $data['name'] ?? $product->name,
                'slug' => $this->slugs->generate(
                    Product::class,
                    $data['slug'] ?? ($data['name'] ?? $product->name),
                    $product->id
                ),
                'status' => $status,
                'barcode' => array_key_exists('barcode', $data) ? $data['barcode'] : $product->barcode,
                'short_description' => array_key_exists('short_description', $data) ? $data['short_description'] : $product->short_description,
                'description' => array_key_exists('description', $data) ? $data['description'] : $product->description,
                'brand_id' => array_key_exists('brand_id', $data) ? $data['brand_id'] : $product->brand_id,
                'tax_class' => array_key_exists('tax_class', $data) ? $data['tax_class'] : $product->tax_class,
                'weight' => array_key_exists('weight', $data) ? $data['weight'] : $product->weight,
                'length' => array_key_exists('length', $data) ? $data['length'] : $product->length,
                'width' => array_key_exists('width', $data) ? $data['width'] : $product->width,
                'height' => array_key_exists('height', $data) ? $data['height'] : $product->height,
                'sold_by' => array_key_exists('sold_by', $data) ? $data['sold_by'] : $product->sold_by,
                'weight_unit' => $this->weightUnitFor($product, $data),
                'is_featured' => array_key_exists('is_featured', $data) ? (bool) $data['is_featured'] : $product->is_featured,
                'seo_title' => array_key_exists('seo_title', $data) ? $data['seo_title'] : $product->seo_title,
                'seo_description' => array_key_exists('seo_description', $data) ? $data['seo_description'] : $product->seo_description,
                'published_at' => $status === ProductStatus::Published
                    ? ($product->published_at ?? now())
                    : $product->published_at,
                'archived_at' => $status === ProductStatus::Archived ? ($product->archived_at ?? now()) : null,
            ]);
            $product->save();

            $this->syncRelations($product, $data);

            if ($product->isSimple() || array_key_exists('regular_price', $data)) {
                $this->syncDefaultVariantPricing($product, $data);
            }

            if (! empty($data['variants']) && is_array($data['variants'])) {
                $this->syncVariants($product, $data['variants']);
            }

            if (! empty($data['images'])) {
                $this->images->storeMany($product, $data['images'], false);
            }

            return $product->fresh(['variants.attributeValues', 'categories', 'images', 'brand', 'relatedProducts', 'attributes']);
        });
    }

    public function duplicate(Product $product): Product
    {
        return DB::transaction(function () use ($product) {
            $product->load(['variants.attributeValues', 'categories', 'attributes', 'relatedProducts', 'images']);

            $copy = $product->replicate(['sku', 'slug', 'published_at', 'archived_at', 'deleted_at']);
            $copy->name = $product->name.' (Copy)';
            $copy->slug = $this->slugs->generate(Product::class, $copy->name);
            $copy->sku = $this->skus->unique(($product->sku ?: Str::slug($product->name)).'-copy');
            $copy->status = ProductStatus::Draft;
            $copy->published_at = null;
            $copy->archived_at = null;
            $copy->save();

            $copy->categories()->sync(
                $product->categories->mapWithKeys(fn ($c, $i) => [$c->id => ['sort_order' => $i]])->all()
            );
            $copy->attributes()->sync(
                $product->attributes->mapWithKeys(fn ($a) => [
                    $a->id => [
                        'used_for_variations' => (bool) $a->pivot->used_for_variations,
                        'sort_order' => (int) $a->pivot->sort_order,
                    ],
                ])->all()
            );
            $copy->relatedProducts()->sync(
                $product->relatedProducts->mapWithKeys(fn ($r, $i) => [$r->id => ['sort_order' => $i]])->all()
            );

            foreach ($product->variants as $index => $variant) {
                $newVariant = $copy->variants()->create([
                    'sku' => $this->skus->unique($variant->sku.'-copy'),
                    'barcode' => $variant->barcode,
                    'name' => $variant->name,
                    'regular_price' => Money::of($variant->regular_price),
                    'sale_price' => Money::normalize($variant->sale_price),
                    'online_price' => Money::normalize($variant->online_price),
                    'cost_price' => Money::normalize($variant->cost_price),
                    'weight' => $variant->weight,
                    'length' => $variant->length,
                    'width' => $variant->width,
                    'height' => $variant->height,
                    'stock_reference' => $variant->stock_reference,
                    'is_active' => $variant->is_active,
                    'is_default' => $variant->is_default,
                    'sort_order' => $index,
                ]);

                foreach ($variant->attributeValues as $value) {
                    DB::table('product_variant_attribute_values')->insert([
                        'product_variant_id' => $newVariant->id,
                        'attribute_id' => $value->pivot->attribute_id,
                        'attribute_value_id' => $value->id,
                    ]);
                }
            }

            return $copy->fresh(['variants']);
        });
    }

    public function archive(Product $product): Product
    {
        $product->update([
            'status' => ProductStatus::Archived,
            'archived_at' => now(),
        ]);

        return $product->fresh();
    }

    public function delete(Product $product): void
    {
        if ($product->hasOrderHistory()) {
            $this->archive($product);
            $product->delete();

            return;
        }

        $product->delete();
    }

    public function bulk(string $action, array $ids): int
    {
        $products = Product::query()->whereIn('id', $ids)->get();
        $count = 0;

        foreach ($products as $product) {
            match ($action) {
                'publish' => $product->update([
                    'status' => ProductStatus::Published,
                    'published_at' => $product->published_at ?? now(),
                    'archived_at' => null,
                ]),
                'draft' => $product->update(['status' => ProductStatus::Draft, 'archived_at' => null]),
                'archive' => $this->archive($product),
                'feature' => $product->update(['is_featured' => true]),
                'unfeature' => $product->update(['is_featured' => false]),
                'delete' => $this->delete($product),
                default => throw ValidationException::withMessages(['action' => 'Unknown bulk action.']),
            };
            $count++;
        }

        return $count;
    }

    public function storeImages(Product $product, array $files, bool $setPrimaryIfEmpty = true): void
    {
        $this->images->storeMany($product, $files, $setPrimaryIfEmpty);
    }

    public function deleteImage(Product $product, string $imageId): void
    {
        $this->images->delete($product, $imageId);
    }

    public function setPrimaryImage(Product $product, string $imageId): void
    {
        $this->images->setPrimary($product, $imageId);
    }

    public function generateVariants(Product $product, array $axes, array $defaults = []): array
    {
        if (! $product->isVariable()) {
            throw ValidationException::withMessages([
                'type' => 'Variant generation is only available for variable products.',
            ]);
        }

        $attributeIds = collect($axes)->pluck('attribute_id')->filter()->all();
        $sync = [];
        foreach ($attributeIds as $i => $attributeId) {
            $sync[$attributeId] = ['used_for_variations' => true, 'sort_order' => $i];
        }
        $product->attributes()->syncWithoutDetaching($sync);

        return $this->variantGenerator->generate($product, $axes, $defaults);
    }

    public function exportCsv(array $filters = []): StreamedResponse
    {
        return $this->csv->export($this->query($filters));
    }

    public function importCsv(UploadedFile $file): array
    {
        return $this->csv->import($file);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRelations(Product $product, array $data): void
    {
        if (array_key_exists('category_ids', $data)) {
            $sync = [];
            foreach (array_values(array_filter((array) $data['category_ids'])) as $i => $id) {
                $sync[$id] = ['sort_order' => $i];
            }
            $product->categories()->sync($sync);
        }

        if (array_key_exists('related_product_ids', $data)) {
            $sync = [];
            foreach (array_values(array_filter((array) $data['related_product_ids'])) as $i => $id) {
                if ($id === $product->id) {
                    continue;
                }
                $sync[$id] = ['sort_order' => $i];
            }
            $product->relatedProducts()->sync($sync);
        }

        if (array_key_exists('attribute_ids', $data)) {
            $sync = [];
            foreach (array_values(array_filter((array) $data['attribute_ids'])) as $i => $id) {
                $sync[$id] = [
                    'used_for_variations' => in_array($id, (array) ($data['variation_attribute_ids'] ?? []), true),
                    'sort_order' => $i,
                ];
            }
            $product->attributes()->sync($sync);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncDefaultVariantPricing(Product $product, array $data): void
    {
        $variant = $product->defaultVariant()->first() ?: $product->variants()->orderBy('sort_order')->first();

        if (! $variant) {
            return;
        }

        $regular = array_key_exists('regular_price', $data)
            ? Money::of((string) $data['regular_price'])
            : Money::of($variant->regular_price);

        $sale = array_key_exists('sale_price', $data)
            ? Money::normalize($data['sale_price'] !== null && $data['sale_price'] !== '' ? (string) $data['sale_price'] : null)
            : Money::normalize($variant->sale_price);

        $this->assertSalePrice($regular, $sale);

        $variant->fill([
            'sku' => $product->sku ?: $variant->sku,
            'barcode' => $product->barcode,
            'name' => $product->isSimple() ? $product->name : $variant->name,
            'regular_price' => $regular,
            'sale_price' => $sale,
            'online_price' => array_key_exists('online_price', $data)
                ? Money::normalize($data['online_price'] !== null ? (string) $data['online_price'] : null)
                : Money::normalize($variant->online_price),
            'cost_price' => array_key_exists('cost_price', $data)
                ? Money::normalize($data['cost_price'] !== null && $data['cost_price'] !== '' ? (string) $data['cost_price'] : null)
                : Money::normalize($variant->cost_price),
            'stock_reference' => array_key_exists('stock_reference', $data) ? $data['stock_reference'] : $variant->stock_reference,
            'weight' => array_key_exists('weight', $data) ? $data['weight'] : $variant->weight,
            'length' => array_key_exists('length', $data) ? $data['length'] : $variant->length,
            'width' => array_key_exists('width', $data) ? $data['width'] : $variant->width,
            'height' => array_key_exists('height', $data) ? $data['height'] : $variant->height,
        ]);
        $variant->save();
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $seen = [];

        foreach ($variants as $index => $row) {
            $id = $row['id'] ?? null;
            $sku = (string) ($row['sku'] ?? '');
            if ($sku === '') {
                throw ValidationException::withMessages(["variants.{$index}.sku" => 'Variant SKU is required.']);
            }

            if ($this->skus->exists($sku, $id, $product->id)) {
                throw ValidationException::withMessages(["variants.{$index}.sku" => 'Variant SKU must be unique.']);
            }

            $regular = Money::of((string) ($row['regular_price'] ?? '0'));
            $sale = Money::normalize(isset($row['sale_price']) && $row['sale_price'] !== '' ? (string) $row['sale_price'] : null);
            $this->assertSalePrice($regular, $sale);

            $payload = [
                'sku' => $sku,
                'barcode' => $row['barcode'] ?? null,
                'name' => $row['name'] ?? null,
                'regular_price' => $regular,
                'sale_price' => $sale,
                'cost_price' => Money::normalize(isset($row['cost_price']) && $row['cost_price'] !== '' ? (string) $row['cost_price'] : null),
                'stock_reference' => $row['stock_reference'] ?? null,
                'is_active' => (bool) ($row['is_active'] ?? true),
                'is_default' => (bool) ($row['is_default'] ?? false),
                'sort_order' => (int) ($row['sort_order'] ?? $index),
            ];

            if (array_key_exists('online_price', $row)) {
                $payload['online_price'] = Money::normalize($row['online_price'] !== null ? (string) $row['online_price'] : null);
            }

            if ($id) {
                /** @var ProductVariant $variant */
                $variant = $product->variants()->whereKey($id)->firstOrFail();
                $variant->update($payload);
            } else {
                $variant = $product->variants()->create($payload);
            }

            $seen[] = $variant->id;
        }

        if ($seen !== []) {
            $product->variants()->whereNotIn('id', $seen)->where('is_default', false)->delete();
        }

        if (! $product->variants()->where('is_default', true)->exists()) {
            $product->variants()->orderBy('sort_order')->first()?->update(['is_default' => true]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function weightUnitFor(Product $product, array $data): ?string
    {
        $soldBy = array_key_exists('sold_by', $data)
            ? (string) $data['sold_by']
            : ($product->sold_by?->value ?? 'piece');

        if ($soldBy !== 'weight') {
            return null;
        }

        if (array_key_exists('weight_unit', $data) && filled($data['weight_unit'])) {
            return (string) $data['weight_unit'];
        }

        return $product->weight_unit ?: 'kg';
    }

    private function assertSalePrice(string $regular, mixed $sale): void
    {
        if ($sale === null || $sale === '') {
            return;
        }

        $saleMoney = Money::of((string) $sale);
        if (! Money::isLessThan($saleMoney, $regular)) {
            throw ValidationException::withMessages([
                'sale_price' => 'Sale price must be less than regular price.',
            ]);
        }
    }
}
