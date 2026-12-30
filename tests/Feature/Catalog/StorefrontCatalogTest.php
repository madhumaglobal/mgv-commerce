<?php

namespace Tests\Feature\Catalog;

use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_featured_and_latest_published_products(): void
    {
        $featured = Product::factory()->published()->create([
            'name' => 'Featured Lantern',
            'is_featured' => true,
            'published_at' => now()->subDay(),
        ]);
        $latest = Product::factory()->published()->create([
            'name' => 'Newest Kettle',
            'published_at' => now(),
        ]);
        Product::factory()->create([
            'name' => 'Hidden Draft',
            'status' => ProductStatus::Draft,
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Featured Lantern')
            ->assertSee('Newest Kettle')
            ->assertDontSee('Hidden Draft')
            ->assertSee($featured->name)
            ->assertSee('rel="canonical"', false);
    }

    public function test_product_listing_excludes_unpublished_products(): void
    {
        Product::factory()->published()->create(['name' => 'Public Mug']);
        Product::factory()->create([
            'name' => 'Draft Mug',
            'status' => ProductStatus::Draft,
        ]);
        Product::factory()->archived()->create(['name' => 'Archived Mug']);

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('Public Mug')
            ->assertDontSee('Draft Mug')
            ->assertDontSee('Archived Mug');
    }

    public function test_product_detail_shows_price_stock_gallery_and_related_products(): void
    {
        $related = Product::factory()->published()->create(['name' => 'Related Bowl']);
        $product = Product::factory()->published()->create([
            'name' => 'Ceramic Plate',
            'seo_title' => 'Ceramic Plate SEO',
            'seo_description' => 'A sturdy plate.',
            'short_description' => 'Everyday dinnerware.',
        ]);
        $product->relatedProducts()->attach($related->id, ['sort_order' => 0]);
        $product->images()->create([
            'path' => 'products/plate.jpg',
            'disk' => 'public',
            'alt' => 'Plate front',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $product->images()->create([
            'path' => 'products/plate-side.jpg',
            'disk' => 'public',
            'alt' => 'Plate side',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('storefront.products.show', $product->slug));

        $response->assertOk()
            ->assertSee('Ceramic Plate')
            ->assertSee('Everyday dinnerware.')
            ->assertSee('In stock')
            ->assertSee('Related Bowl')
            ->assertSee('Plate front', false)
            ->assertSee('application/ld+json', false)
            ->assertSee(route('storefront.products.show', $product->slug), false)
            ->assertSee('Ceramic Plate SEO');
    }

    public function test_unpublished_product_detail_returns_not_found(): void
    {
        $product = Product::factory()->create([
            'name' => 'Secret Item',
            'status' => ProductStatus::Draft,
            'slug' => 'secret-item',
        ]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertNotFound();
    }

    public function test_variable_product_hides_inactive_variants_from_selector(): void
    {
        $product = Product::factory()->variable()->published()->create(['name' => 'Trail Jacket']);
        $product->variants()->delete();

        $active = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'JACKET-S',
            'name' => 'Small',
            'is_active' => true,
            'is_default' => true,
            'regular_price' => '49.9900',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'JACKET-XL-DISCONTINUED',
            'name' => 'Extra Large Discontinued',
            'is_active' => false,
            'is_default' => false,
            'regular_price' => '59.9900',
        ]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('JACKET-S')
            ->assertSee('49.99')
            ->assertDontSee('JACKET-XL-DISCONTINUED')
            ->assertDontSee('Extra Large Discontinued')
            ->assertSee('temporarily unavailable');

        $this->assertTrue($active->is_active);
    }

    public function test_category_listing_and_subcategory_navigation(): void
    {
        $parent = Category::factory()->create(['name' => 'Outdoor', 'slug' => 'outdoor']);
        $child = Category::factory()->childOf($parent)->create(['name' => 'Camping', 'slug' => 'camping']);
        Category::factory()->inactive()->create(['name' => 'Hidden Category']);

        $product = Product::factory()->published()->create(['name' => 'Camp Stove']);
        $product->categories()->attach($child->id);

        $this->get(route('storefront.categories.index'))
            ->assertOk()
            ->assertSee('Outdoor')
            ->assertSee('Camping')
            ->assertDontSee('Hidden Category');

        $this->get(route('storefront.categories.show', $parent->slug))
            ->assertOk()
            ->assertSee('Camping')
            ->assertSee('Camp Stove');

        $this->get(route('storefront.categories.show', $child->slug))
            ->assertOk()
            ->assertSee('Camp Stove');

        $this->get(route('storefront.categories.show', 'missing-category'))
            ->assertNotFound();
    }

    public function test_brand_listing_and_detail_pages(): void
    {
        $brand = Brand::factory()->create(['name' => 'Northwind', 'slug' => 'northwind']);
        Brand::factory()->inactive()->create(['name' => 'Inactive Brand']);
        $product = Product::factory()->published()->create([
            'name' => 'Northwind Bottle',
            'brand_id' => $brand->id,
        ]);

        $this->get(route('storefront.brands.index'))
            ->assertOk()
            ->assertSee('Northwind')
            ->assertDontSee('Inactive Brand');

        $this->get(route('storefront.brands.show', $brand->slug))
            ->assertOk()
            ->assertSee('Northwind Bottle')
            ->assertSee($product->name);

        $this->get(route('storefront.brands.show', 'missing-brand'))
            ->assertNotFound();
    }

    public function test_search_filters_sorting_and_pagination(): void
    {
        Product::factory()->published()->create([
            'name' => 'Alpha Mug',
            'published_at' => now()->subDays(2),
        ]);
        Product::factory()->published()->create([
            'name' => 'Beta Mug',
            'published_at' => now()->subDay(),
        ]);
        Product::factory()->published()->create([
            'name' => 'Gamma Bottle',
            'published_at' => now(),
        ]);

        $this->get(route('storefront.search', ['q' => 'Mug']))
            ->assertOk()
            ->assertSee('Alpha Mug')
            ->assertSee('Beta Mug')
            ->assertDontSee('Gamma Bottle')
            ->assertSee('Search results');

        $this->get(route('storefront.products.index', ['sort' => 'name_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Mug', 'Beta Mug', 'Gamma Bottle']);

        Product::factory()->published()->count(15)->create();

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('rel="next"', false);

        $this->get(route('storefront.products.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('rel="prev"', false);
    }

    public function test_category_brand_attribute_and_price_filters(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen', 'slug' => 'kitchen']);
        $otherCategory = Category::factory()->create(['name' => 'Office', 'slug' => 'office']);
        $brand = Brand::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
        $otherBrand = Brand::factory()->create(['name' => 'Zenith', 'slug' => 'zenith']);

        $attribute = Attribute::factory()->create([
            'name' => 'Material',
            'code' => 'material',
            'type' => AttributeType::Select,
            'is_filterable' => true,
            'is_active' => true,
        ]);
        $steel = AttributeValue::factory()->create([
            'attribute_id' => $attribute->id,
            'label' => 'Steel',
            'value' => 'steel',
        ]);
        AttributeValue::factory()->create([
            'attribute_id' => $attribute->id,
            'label' => 'Plastic',
            'value' => 'plastic',
        ]);

        $match = Product::factory()->published()->create([
            'name' => 'Steel Pan',
            'brand_id' => $brand->id,
        ]);
        $match->categories()->attach($category->id);
        $match->variants()->update(['regular_price' => '25.0000', 'sale_price' => null]);
        ProductAttributeValue::query()->create([
            'product_id' => $match->id,
            'attribute_id' => $attribute->id,
            'attribute_value_id' => $steel->id,
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
        ]);

        $miss = Product::factory()->published()->create([
            'name' => 'Plastic Tray',
            'brand_id' => $otherBrand->id,
        ]);
        $miss->categories()->attach($otherCategory->id);
        $miss->variants()->update(['regular_price' => '80.0000', 'sale_price' => null]);

        $this->get(route('storefront.products.index', [
            'category' => $category->id,
            'brand' => $brand->id,
            'price_min' => '10',
            'price_max' => '40',
            'attrs' => ['material' => ['steel']],
        ]))
            ->assertOk()
            ->assertSee('Steel Pan')
            ->assertDontSee('Plastic Tray');
    }

    public function test_seo_metadata_and_canonical_urls_are_present(): void
    {
        $product = Product::factory()->published()->create([
            'name' => 'SEO Chair',
            'seo_title' => 'Best SEO Chair',
            'seo_description' => 'Chair meta description',
        ]);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('storefront.products.show', $product->slug).'">', false)
            ->assertSee('<meta name="description" content="Chair meta description">', false)
            ->assertSee('"@type":"Product"', false);
    }
}
