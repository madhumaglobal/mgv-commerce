<?php

namespace App\Modules\Categories\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Categories\Exceptions\CircularCategoryException;
use App\Modules\Categories\Http\Requests\StoreCategoryRequest;
use App\Modules\Categories\Http\Requests\UpdateCategoryRequest;
use App\Modules\Categories\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepositoryContract $categories,
        private readonly AttributeRepositoryContract $attributes,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('categories.view'), 403);

        return view('admin.categories.index', [
            'tree' => $this->categories->tree(activeOnly: false),
            'breadcrumbs' => [['label' => 'Categories']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('categories.manage'), 403);

        return view('admin.categories.create', [
            'parentOptions' => $this->categories->flatOptions(),
            'breadcrumbs' => [
                ['label' => 'Categories', 'url' => route('admin.categories.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->validated() + [
            'image' => $request->file('image'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        abort_unless(auth('web')->user()?->can('categories.view'), 403);

        $category->load('attributes');

        return view('admin.categories.edit', [
            'category' => $category,
            'parentOptions' => $this->categories->flatOptions($category->id),
            'attributes' => $this->attributes->allOrdered(),
            'selectedAttributeIds' => $category->attributes->pluck('id')->all(),
            'breadcrumbs' => [
                ['label' => 'Categories', 'url' => route('admin.categories.index')],
                ['label' => $category->name],
            ],
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $this->categories->update($category, $request->safe()->except(['attribute_ids', 'attribute_config']) + [
                'image' => $request->file('image'),
                'is_active' => $request->boolean('is_active'),
                'remove_image' => $request->boolean('remove_image'),
            ]);
        } catch (CircularCategoryException $e) {
            return back()->withInput()->withErrors(['parent_id' => $e->getMessage()]);
        }

        $ids = $request->input('attribute_ids', []);
        $config = [];
        foreach ($ids as $id) {
            $config[$id] = [
                'is_required' => (bool) data_get($request->input('attribute_config'), $id.'.is_required', false),
                'is_filterable' => (bool) data_get($request->input('attribute_config'), $id.'.is_filterable', true),
                'sort_order' => (int) data_get($request->input('attribute_config'), $id.'.sort_order', 0),
            ];
        }
        $this->categories->syncAttributes($category->fresh(), $ids, $config);

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('categories.manage'), 403);

        $this->categories->delete($category);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Category deleted.');
    }
}
