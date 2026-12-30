<?php

namespace App\Modules\Brands\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Brands\Contracts\BrandRepositoryContract;
use App\Modules\Brands\Http\Requests\StoreBrandRequest;
use App\Modules\Brands\Http\Requests\UpdateBrandRequest;
use App\Modules\Brands\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        private readonly BrandRepositoryContract $brands,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('brands.view'), 403);

        return view('admin.brands.index', [
            'brands' => $this->brands->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [['label' => 'Brands']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('brands.manage'), 403);

        return view('admin.brands.create', [
            'breadcrumbs' => [
                ['label' => 'Brands', 'url' => route('admin.brands.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $brand = $this->brands->create($request->validated() + [
            'image' => $request->file('image'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.brands.edit', $brand)
            ->with('status', 'Brand created.');
    }

    public function edit(Brand $brand): View
    {
        abort_unless(auth('web')->user()?->can('brands.view'), 403);

        return view('admin.brands.edit', [
            'brand' => $brand,
            'breadcrumbs' => [
                ['label' => 'Brands', 'url' => route('admin.brands.index')],
                ['label' => $brand->name],
            ],
        ]);
    }

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->update($brand, $request->validated() + [
            'image' => $request->file('image'),
            'is_active' => $request->boolean('is_active'),
            'remove_image' => $request->boolean('remove_image'),
        ]);

        return redirect()
            ->route('admin.brands.edit', $brand)
            ->with('status', 'Brand updated.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('brands.manage'), 403);

        $this->brands->delete($brand);

        return redirect()
            ->route('admin.brands.index')
            ->with('status', 'Brand deleted.');
    }
}
