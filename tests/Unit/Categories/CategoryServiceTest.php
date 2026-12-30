<?php

namespace Tests\Unit\Categories;

use App\Modules\Categories\Exceptions\CircularCategoryException;
use App\Modules\Categories\Models\Category;
use App\Modules\Categories\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_nested_categories_with_paths_and_unique_slugs(): void
    {
        $service = $this->app->make(CategoryService::class);

        $root = $service->create(['name' => 'Apparel', 'slug' => 'apparel']);
        $child = $service->create(['name' => 'Shirts', 'parent_id' => $root->id]);
        $grand = $service->create(['name' => 'Casual', 'parent_id' => $child->id]);
        $dup = $service->create(['name' => 'Apparel']);

        $this->assertSame($root->id, $root->path);
        $this->assertSame($root->id.'/'.$child->id, $child->fresh()->path);
        $this->assertSame(2, $grand->fresh()->depth);
        $this->assertNotSame('apparel', $dup->slug);
        $this->assertStringStartsWith('apparel', $dup->slug);
    }

    public function test_prevents_circular_parent_assignment(): void
    {
        $service = $this->app->make(CategoryService::class);

        $root = $service->create(['name' => 'Root']);
        $child = $service->create(['name' => 'Child', 'parent_id' => $root->id]);

        $this->expectException(CircularCategoryException::class);
        $service->update($root, ['name' => 'Root', 'parent_id' => $child->id]);
    }

    public function test_tree_retrieval_is_nested_and_ordered(): void
    {
        $service = $this->app->make(CategoryService::class);

        $a = $service->create(['name' => 'A', 'sort_order' => 2]);
        $b = $service->create(['name' => 'B', 'sort_order' => 1]);
        $service->create(['name' => 'A1', 'parent_id' => $a->id, 'sort_order' => 0]);

        $tree = $service->tree();

        $this->assertSame('B', $tree[0]['name']);
        $this->assertSame('A', $tree[1]['name']);
        $this->assertCount(1, $tree[1]['children']);
        $this->assertSame('A1', $tree[1]['children'][0]['name']);
    }

    public function test_moving_category_rebuilds_descendant_paths(): void
    {
        $service = $this->app->make(CategoryService::class);

        $root = $service->create(['name' => 'Root']);
        $branch = $service->create(['name' => 'Branch']);
        $child = $service->create(['name' => 'Child', 'parent_id' => $root->id]);
        $grand = $service->create(['name' => 'Grand', 'parent_id' => $child->id]);

        $service->update($child, ['name' => 'Child', 'parent_id' => $branch->id]);

        $this->assertSame($branch->id.'/'.$child->id, $child->fresh()->path);
        $this->assertSame($branch->id.'/'.$child->id.'/'.$grand->id, $grand->fresh()->path);
        $this->assertSame(2, $grand->fresh()->depth);
    }

    public function test_factory_builds_valid_category(): void
    {
        $category = Category::factory()->create();
        $child = Category::factory()->childOf($category)->create();

        $this->assertTrue($child->isDescendantOf($category));
        $this->assertSame(1, $child->depth);
    }
}
