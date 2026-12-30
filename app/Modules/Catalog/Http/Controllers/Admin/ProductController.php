<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Brands\Contracts\BrandRepositoryContract;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Contracts\ProductRepositoryContract;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Enums\SoldBy;
use App\Modules\Catalog\Http\Requests\BulkProductRequest;
use App\Modules\Catalog\Http\Requests\GenerateVariantsRequest;
use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\WeightUnitService;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductRepositoryContract $products,
        private readonly CategoryRepositoryContract $categories,
        private readonly BrandRepositoryContract $brands,
        private readonly AttributeRepositoryContract $attributes,
        private readonly TaxClassRepositoryContract $taxClasses,
        private readonly WeightUnitService $units,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('products.view'), 403);

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'type' => $request->string('type')->toString() ?: null,
            'brand_id' => $request->string('brand_id')->toString() ?: null,
            'category_id' => $request->string('category_id')->toString() ?: null,
            'featured' => $request->has('featured') ? $request->input('featured') : null,
            'sort' => $request->string('sort')->toString() ?: 'updated_at',
            'direction' => $request->string('direction')->toString() ?: 'desc',
        ];

        return view('admin.products.index', [
            'products' => $this->products->paginate($filters),
            'filters' => $filters,
            'statuses' => ProductStatus::cases(),
            'types' => ProductType::cases(),
            'brands' => $this->brands->allOrdered(),
            'categories' => $this->categories->flatOptions(),
            'breadcrumbs' => [['label' => 'Products']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        return view('admin.products.create', $this->formData() + [
            'breadcrumbs' => [
                ['label' => 'Products', 'url' => route('admin.products.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated() + [
            'images' => $request->file('images', []),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Product created.');
    }

    public function edit(Product $product): View
    {
        abort_unless(auth('web')->user()?->can('products.view'), 403);

        $product->load([
            'variants.attributeValues',
            'categories',
            'images',
            'brand',
            'relatedProducts',
            'attributes.values',
            'defaultVariant',
        ]);

        return view('admin.products.edit', $this->formData($product) + [
            'product' => $product,
            'breadcrumbs' => [
                ['label' => 'Products', 'url' => route('admin.products.index')],
                ['label' => $product->name],
            ],
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated() + [
            'images' => $request->file('images', []),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        $this->products->delete($product);

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Product archived or deleted.');
    }

    public function duplicate(Product $product): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        $copy = $this->products->duplicate($product);

        return redirect()
            ->route('admin.products.edit', $copy)
            ->with('status', 'Product duplicated as draft.');
    }

    public function archive(Product $product): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        $this->products->archive($product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Product archived.');
    }

    public function bulk(BulkProductRequest $request): RedirectResponse
    {
        $count = $this->products->bulk($request->string('action')->toString(), $request->input('ids', []));

        return back()->with('status', "Bulk action applied to {$count} product(s).");
    }

    public function generateVariants(GenerateVariantsRequest $request, Product $product): RedirectResponse
    {
        $created = $this->products->generateVariants($product, $request->input('axes', []), [
            'regular_price' => $request->input('regular_price'),
            'sale_price' => $request->input('sale_price'),
            'cost_price' => $request->input('cost_price'),
            'stock_reference' => $request->input('stock_reference'),
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', count($created).' variant(s) generated.');
    }

    public function destroyImage(Product $product, string $image): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);
        $this->products->deleteImage($product, $image);

        return back()->with('status', 'Image removed.');
    }

    public function primaryImage(Product $product, string $image): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);
        $this->products->setPrimaryImage($product, $image);

        return back()->with('status', 'Primary image updated.');
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless(auth('web')->user()?->can('products.view'), 403);

        return $this->products->exportCsv([
            'q' => $request->string('q')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'type' => $request->string('type')->toString() ?: null,
            'brand_id' => $request->string('brand_id')->toString() ?: null,
            'category_id' => $request->string('category_id')->toString() ?: null,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $result = $this->products->importCsv($request->file('csv'));

        $message = "Imported {$result['imported']} row(s), skipped {$result['skipped']}.";
        if ($result['errors'] !== []) {
            return back()->with('status', $message)->withErrors(['csv' => implode(' ', array_slice($result['errors'], 0, 5))]);
        }

        return back()->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Product $product = null): array
    {
        return [
            'types' => ProductType::cases(),
            'soldByOptions' => SoldBy::cases(),
            'weightUnits' => $this->units->selectable($product?->weight_unit),
            'statuses' => ProductStatus::cases(),
            'brands' => $this->brands->allOrdered(),
            'categoryOptions' => $this->categories->flatOptions(),
            'attributes' => $this->attributes->allOrdered()->load('values'),
            'taxClasses' => $this->taxClasses->allActive(),
            'relatedOptions' => Product::query()
                ->when($product, fn ($q) => $q->whereKeyNot($product->id))
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name']),
            'defaultVariant' => $product?->defaultVariant,
        ];
    }
}
