<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductCsvService
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
        private readonly SkuGenerator $skus,
        private readonly WeightUnitService $units,
    ) {}

    public function export(Builder $query): StreamedResponse
    {
        $filename = 'products-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'name', 'slug', 'sku', 'barcode', 'type', 'status', 'brand_id',
                'short_description', 'regular_price', 'sale_price', 'cost_price',
                'tax_class', 'is_featured', 'seo_title', 'seo_description', 'online_price', 'sold_by', 'weight_unit',
            ]);

            (clone $query)
                ->with(['defaultVariant', 'variants'])
                ->orderBy('name')
                ->chunk(200, function ($products) use ($handle) {
                    foreach ($products as $product) {
                        $variant = $product->defaultVariant ?: $product->variants->first();
                        fputcsv($handle, [
                            $product->name,
                            $product->slug,
                            $variant?->sku ?? $product->sku,
                            $variant?->barcode ?? $product->barcode,
                            $product->type->value,
                            $product->status->value,
                            $product->brand_id,
                            $product->short_description,
                            $variant?->regular_price !== null ? Money::format($variant->regular_price) : null,
                            $variant?->sale_price !== null ? Money::format($variant->sale_price) : null,
                            $variant?->cost_price !== null ? Money::format($variant->cost_price) : null,
                            $product->tax_class,
                            $product->is_featured ? '1' : '0',
                            $product->seo_title,
                            $product->seo_description,
                            $variant?->online_price !== null ? Money::format($variant->online_price) : null,
                            $product->sold_by?->value ?? 'piece',
                            $product->soldByWeight() ? Quantity::unit($product->weight_unit ?: 'kg') : '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(UploadedFile $file): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Unable to read CSV file.']];
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return ['imported' => 0, 'skipped' => 0, 'errors' => ['CSV header is missing.']];
        }

        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), $header);
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if ($this->rowEmpty($row)) {
                continue;
            }

            $data = [];
            foreach ($header as $index => $key) {
                $data[$key] = $row[$index] ?? null;
            }

            try {
                DB::transaction(function () use ($data, &$imported) {
                    $name = trim((string) ($data['name'] ?? ''));
                    if ($name === '') {
                        throw new \InvalidArgumentException('Name is required.');
                    }

                    $type = ProductType::tryFrom((string) ($data['type'] ?? 'simple')) ?? ProductType::Simple;
                    $status = ProductStatus::tryFrom((string) ($data['status'] ?? 'draft')) ?? ProductStatus::Draft;
                    $sku = $this->skus->unique((string) ($data['sku'] ?? $name));
                    $soldBy = in_array((string) ($data['sold_by'] ?? 'piece'), ['piece', 'weight'], true)
                        ? (string) ($data['sold_by'] ?? 'piece')
                        : 'piece';
                    $weightUnit = null;
                    if ($soldBy === 'weight') {
                        $requested = trim((string) ($data['weight_unit'] ?? ''));
                        $weightUnit = $this->units->resolveCode($requested !== '' ? $requested : 'kg');
                        if ($weightUnit === null) {
                            throw new \InvalidArgumentException('Unknown weight unit '.$requested.'.');
                        }
                    }

                    $product = Product::query()->create([
                        'name' => $name,
                        'slug' => $this->slugs->generate(Product::class, (string) ($data['slug'] ?? $name)),
                        'type' => $type,
                        'status' => $status,
                        'sku' => $sku,
                        'barcode' => filled($data['barcode'] ?? null) ? (string) $data['barcode'] : null,
                        'short_description' => $data['short_description'] ?? null,
                        'brand_id' => filled($data['brand_id'] ?? null) ? (string) $data['brand_id'] : null,
                        'tax_class' => $data['tax_class'] ?? null,
                        'sold_by' => $soldBy,
                        'weight_unit' => $weightUnit,
                        'is_featured' => in_array((string) ($data['is_featured'] ?? '0'), ['1', 'true', 'yes'], true),
                        'seo_title' => $data['seo_title'] ?? null,
                        'seo_description' => $data['seo_description'] ?? null,
                        'published_at' => $status === ProductStatus::Published ? now() : null,
                    ]);

                    foreach (['regular_price', 'sale_price', 'online_price', 'cost_price'] as $priceField) {
                        $price = trim((string) ($data[$priceField] ?? ''));
                        if ($price !== '' && ! Money::accepts($price)) {
                            throw new \InvalidArgumentException(str_replace('_', ' ', $priceField).' must have at most 2 decimal places.');
                        }
                    }

                    $product->variants()->create([
                        'sku' => $sku,
                        'barcode' => $product->barcode,
                        'name' => $product->name,
                        'regular_price' => Money::of((string) ($data['regular_price'] ?? '0')),
                        'sale_price' => Money::normalize(isset($data['sale_price']) && $data['sale_price'] !== '' ? (string) $data['sale_price'] : null),
                        'online_price' => Money::normalize($data['online_price'] ?? null),
                        'cost_price' => Money::normalize(isset($data['cost_price']) && $data['cost_price'] !== '' ? (string) $data['cost_price'] : null),
                        'is_active' => true,
                        'is_default' => true,
                        'sort_order' => 0,
                    ]);

                    $imported++;
                });
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Row {$rowNumber}: ".$e->getMessage();
            }
        }

        fclose($handle);

        return compact('imported', 'skipped', 'errors');
    }

    /**
     * @param  list<null|string>  $row
     */
    private function rowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
