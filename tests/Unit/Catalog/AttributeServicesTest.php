<?php

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Services\AttributeFilterService;
use App\Modules\Catalog\Services\AttributeService;
use App\Modules\Catalog\Services\AttributeValueValidator;
use App\Modules\Categories\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttributeServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_validates_attribute_value_types(): void
    {
        $validator = $this->app->make(AttributeValueValidator::class);
        $service = $this->app->make(AttributeService::class);

        $text = $service->create(['name' => 'Material', 'type' => 'text']);
        $number = $service->create(['name' => 'Weight', 'type' => 'number']);
        $bool = $service->create(['name' => 'Organic', 'type' => 'boolean']);
        $select = $service->create(['name' => 'Size', 'type' => 'select']);
        $option = $service->createValue($select, ['label' => 'Large', 'value' => 'large']);

        $this->assertSame('Cotton', $validator->validate($text, 'Cotton')['value_text']);
        $this->assertSame(12.5, $validator->validate($number, '12.5')['value_number']);
        $this->assertTrue($validator->validate($bool, '1')['value_boolean']);
        $this->assertSame($option->id, $validator->validate($select, 'large')['attribute_value_id']);

        $this->expectException(ValidationException::class);
        $validator->validate($number, 'heavy');
    }

    public function test_category_attribute_configuration_is_relational(): void
    {
        $categories = $this->app->make(CategoryService::class);
        $attributes = $this->app->make(AttributeService::class);

        $category = $categories->create(['name' => 'Shoes']);
        $color = $attributes->create(['name' => 'Color', 'type' => 'color']);
        $size = $attributes->create(['name' => 'Size', 'type' => 'select']);

        $categories->syncAttributes($category, [$color->id, $size->id], [
            $color->id => ['is_required' => true, 'is_filterable' => true, 'sort_order' => 1],
            $size->id => ['is_required' => false, 'is_filterable' => true, 'sort_order' => 2],
        ]);

        $category->load('attributes');

        $this->assertCount(2, $category->attributes);
        $this->assertTrue((bool) $category->attributes->firstWhere('id', $color->id)->pivot->is_required);
        $this->assertFalse((bool) $category->attributes->firstWhere('id', $size->id)->pivot->is_required);
    }

    public function test_attribute_filter_applies_to_product_query(): void
    {
        $attributes = $this->app->make(AttributeService::class);
        $filter = $this->app->make(AttributeFilterService::class);

        $color = $attributes->create(['name' => 'Color', 'type' => 'color', 'code' => 'color']);
        $red = $attributes->createValue($color, ['label' => 'Red', 'value' => '#FF0000']);
        $blue = $attributes->createValue($color, ['label' => 'Blue', 'value' => '#0000FF']);

        $weight = $attributes->create(['name' => 'Weight', 'type' => 'number', 'code' => 'weight']);
        $organic = $attributes->create(['name' => 'Organic', 'type' => 'boolean', 'code' => 'organic']);

        $p1 = Product::factory()->create(['name' => 'Red organic']);
        $p2 = Product::factory()->create(['name' => 'Blue heavy']);
        $p3 = Product::factory()->create(['name' => 'Red non-organic']);

        ProductAttributeValue::query()->create([
            'product_id' => $p1->id,
            'attribute_id' => $color->id,
            'attribute_value_id' => $red->id,
        ]);
        ProductAttributeValue::query()->create([
            'product_id' => $p1->id,
            'attribute_id' => $organic->id,
            'value_boolean' => true,
        ]);
        ProductAttributeValue::query()->create([
            'product_id' => $p1->id,
            'attribute_id' => $weight->id,
            'value_number' => 2,
        ]);

        ProductAttributeValue::query()->create([
            'product_id' => $p2->id,
            'attribute_id' => $color->id,
            'attribute_value_id' => $blue->id,
        ]);
        ProductAttributeValue::query()->create([
            'product_id' => $p2->id,
            'attribute_id' => $weight->id,
            'value_number' => 20,
        ]);

        ProductAttributeValue::query()->create([
            'product_id' => $p3->id,
            'attribute_id' => $color->id,
            'attribute_value_id' => $red->id,
        ]);
        ProductAttributeValue::query()->create([
            'product_id' => $p3->id,
            'attribute_id' => $organic->id,
            'value_boolean' => false,
        ]);

        $query = $filter->apply(Product::query(), [
            'color' => ['#FF0000'],
            'organic' => true,
            'weight' => ['min' => 1, 'max' => 5],
        ]);

        $ids = $query->pluck('id')->all();

        $this->assertSame([$p1->id], $ids);
    }

    public function test_cannot_change_type_after_values_exist(): void
    {
        $service = $this->app->make(AttributeService::class);
        $attribute = $service->create(['name' => 'Finish', 'type' => 'select']);
        $service->createValue($attribute, ['label' => 'Matte']);

        $this->expectException(ValidationException::class);
        $service->update($attribute, ['name' => 'Finish', 'type' => 'text']);
    }
}
