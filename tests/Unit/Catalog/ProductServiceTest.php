<?php

namespace Tests\Unit\Catalog;

use App\Core\Support\Money;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\AttributeService;
use App\Modules\Catalog\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_product_creates_default_purchasable_variant_with_decimal_prices(): void
    {
        $service = $this->app->make(ProductService::class);

        $product = $service->create([
            'name' => 'Classic Tee',
            'type' => ProductType::Simple->value,
            'status' => ProductStatus::Published->value,
            'sku' => 'TEE-001',
            'regular_price' => '29.99',
            'sale_price' => '19.9900',
            'cost_price' => '8.5',
        ]);

        $this->assertSame(ProductType::Simple, $product->type);
        $this->assertCount(1, $product->variants);
        $variant = $product->variants->first();
        $this->assertSame('TEE-001', $variant->sku);
        $this->assertSame('29.9900', $variant->regular_price);
        $this->assertSame('19.9900', $variant->sale_price);
        $this->assertSame('8.5000', $variant->cost_price);
        $this->assertSame('19.9900', $variant->effectivePrice());
        $this->assertTrue($variant->is_default);
    }

    public function test_rejects_sale_price_not_less_than_regular_using_decimal_math(): void
    {
        $service = $this->app->make(ProductService::class);

        $this->expectException(ValidationException::class);

        $service->create([
            'name' => 'Bad Price',
            'type' => 'simple',
            'status' => 'draft',
            'regular_price' => '10.00',
            'sale_price' => '10.00',
        ]);
    }

    public function test_money_helper_normalizes_string_and_integer_amounts(): void
    {
        $this->assertSame('10.5000', Money::of('10.5'));
        $this->assertSame('10.0000', Money::of(10));
        $this->assertTrue(Money::isLessThan('19.9900', '29.9900'));
    }

    public function test_sku_uniqueness_is_enforced_across_variants(): void
    {
        $service = $this->app->make(ProductService::class);

        $service->create([
            'name' => 'One',
            'type' => 'simple',
            'status' => 'draft',
            'sku' => 'SHARED-SKU',
            'regular_price' => '5.00',
        ]);

        $second = $service->create([
            'name' => 'Two',
            'type' => 'simple',
            'status' => 'draft',
            'sku' => 'SHARED-SKU',
            'regular_price' => '6.00',
        ]);

        $this->assertNotSame('SHARED-SKU', $second->sku);
        $this->assertStringStartsWith('SHARED-SKU', $second->sku);
    }

    public function test_variable_product_generates_independent_variant_skus(): void
    {
        $products = $this->app->make(ProductService::class);
        $attributes = $this->app->make(AttributeService::class);

        $product = $products->create([
            'name' => 'Hoodie',
            'type' => 'variable',
            'status' => 'draft',
            'sku' => 'HOODIE',
            'regular_price' => '40.00',
        ]);

        $size = $attributes->create(['name' => 'Size', 'type' => 'select', 'code' => 'size']);
        $s = $attributes->createValue($size, ['label' => 'S', 'value' => 's']);
        $m = $attributes->createValue($size, ['label' => 'M', 'value' => 'm']);

        $created = $products->generateVariants($product, [
            ['attribute_id' => $size->id, 'attribute_value_ids' => [$s->id, $m->id]],
        ], ['regular_price' => '42.00']);

        $this->assertCount(2, $created);
        $skus = collect($created)->pluck('sku')->all();
        $this->assertCount(2, array_unique($skus));
        $this->assertTrue(collect($created)->every(fn ($v) => $v->regular_price === '42.0000'));
    }

    public function test_duplicate_creates_draft_with_new_skus(): void
    {
        $service = $this->app->make(ProductService::class);
        $original = $service->create([
            'name' => 'Original',
            'type' => 'simple',
            'status' => 'published',
            'sku' => 'ORIG-1',
            'regular_price' => '12.00',
        ]);

        $copy = $service->duplicate($original);

        $this->assertSame(ProductStatus::Draft, $copy->status);
        $this->assertNotSame($original->sku, $copy->sku);
        $this->assertNotSame($original->variants->first()->sku, $copy->variants->first()->sku);
        $this->assertStringContainsString('(Copy)', $copy->name);
    }

    public function test_delete_archives_when_order_history_exists(): void
    {
        $service = $this->app->make(ProductService::class);
        $product = $service->create([
            'name' => 'Ordered',
            'type' => 'simple',
            'status' => 'published',
            'sku' => 'ORD-1',
            'regular_price' => '15.00',
        ]);

        $orderId = (string) Str::ulid();
        DB::table('orders')->insert([
            'id' => $orderId,
            'number' => 'MGV-TEST-1',
            'status' => 'pending',
            'currency' => 'USD',
            'subtotal' => '15.0000',
            'discount_total' => '0.0000',
            'tax_total' => '0.0000',
            'shipping_total' => '0.0000',
            'grand_total' => '15.0000',
            'prices_include_tax' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_items')->insert([
            'id' => (string) Str::ulid(),
            'order_id' => $orderId,
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()->id,
            'name' => 'Ordered',
            'sku' => 'ORD-1',
            'quantity' => 1,
            'unit_price' => '15.0000',
            'line_total' => '15.0000',
            'tax_amount' => '0.0000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service->delete($product);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSame(
            ProductStatus::Archived,
            Product::withTrashed()->findOrFail($product->id)->status
        );
    }

    public function test_stores_validated_product_images(): void
    {
        Storage::fake('public');
        $service = $this->app->make(ProductService::class);

        $product = $service->create([
            'name' => 'With Image',
            'type' => 'simple',
            'status' => 'draft',
            'sku' => 'IMG-1',
            'regular_price' => '9.00',
            'images' => [UploadedFile::fake()->image('hero.jpg', 200, 200)],
        ]);

        $this->assertCount(1, $product->images);
        $this->assertTrue($product->images->first()->is_primary);
        Storage::disk('public')->assertExists($product->images->first()->path);
    }

    public function test_csv_import_and_export_round_trip_counts(): void
    {
        $service = $this->app->make(ProductService::class);
        $service->create([
            'name' => 'Exportable',
            'type' => 'simple',
            'status' => 'draft',
            'sku' => 'CSV-1',
            'regular_price' => '11.00',
        ]);

        $response = $service->exportCsv();
        $this->assertSame(200, $response->getStatusCode());

        $path = storage_path('framework/testing/products-import.csv');
        file_put_contents($path, "name,sku,type,status,regular_price\nImported Item,CSV-IMP,simple,draft,7.50\n");
        $file = new UploadedFile($path, 'products.csv', 'text/csv', null, true);

        $result = $service->importCsv($file);

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('products', ['name' => 'Imported Item']);
        @unlink($path);
    }
}
