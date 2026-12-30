<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreWeightUnitRequest;
use App\Modules\Catalog\Http\Requests\UpdateWeightUnitRequest;
use App\Modules\Catalog\Models\WeightUnit;
use App\Modules\Catalog\Services\WeightUnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WeightUnitController extends Controller
{
    public function __construct(
        private readonly WeightUnitService $units,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('products.view'), 403);

        return view('admin.weight-units.index', [
            'units' => $this->units->all(),
            'breadcrumbs' => [['label' => 'Units']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        return view('admin.weight-units.create', [
            'breadcrumbs' => [
                ['label' => 'Units', 'url' => route('admin.weight-units.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreWeightUnitRequest $request): RedirectResponse
    {
        $unit = $this->units->create($request->validated() + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.weight-units.edit', $unit)
            ->with('status', 'Unit created.');
    }

    public function edit(WeightUnit $weightUnit): View
    {
        abort_unless(auth('web')->user()?->can('products.view'), 403);

        return view('admin.weight-units.edit', [
            'unit' => $weightUnit,
            'breadcrumbs' => [
                ['label' => 'Units', 'url' => route('admin.weight-units.index')],
                ['label' => $weightUnit->displayName()],
            ],
        ]);
    }

    public function update(UpdateWeightUnitRequest $request, WeightUnit $weightUnit): RedirectResponse
    {
        $this->units->update($weightUnit, $request->validated() + [
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.weight-units.edit', $weightUnit)
            ->with('status', 'Unit updated.');
    }

    public function destroy(WeightUnit $weightUnit): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('products.manage'), 403);

        $this->units->delete($weightUnit);

        return redirect()
            ->route('admin.weight-units.index')
            ->with('status', 'Unit deleted.');
    }
}
