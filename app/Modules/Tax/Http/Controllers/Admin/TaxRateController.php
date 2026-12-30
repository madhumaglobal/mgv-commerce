<?php

namespace App\Modules\Tax\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use App\Modules\Tax\Contracts\TaxRateRepositoryContract;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxRateController extends Controller
{
    public function __construct(
        private readonly TaxRateRepositoryContract $rates,
        private readonly TaxClassRepositoryContract $classes,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('tax.view'), 403);

        return view('admin.tax.rates.index', [
            'rates' => $this->rates->paginate(
                $request->string('q')->toString() ?: null,
                $request->string('tax_class_id')->toString() ?: null,
            ),
            'classes' => $this->classes->allActive(),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'tax_class_id' => $request->string('tax_class_id')->toString(),
            ],
            'breadcrumbs' => [['label' => 'Tax rates']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        return view('admin.tax.rates.create', [
            'classes' => $this->classes->allActive(),
            'breadcrumbs' => [
                ['label' => 'Tax rates', 'url' => route('admin.tax.rates.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        $validated = $this->validated($request);
        $rate = $this->rates->create($validated);

        return redirect()->route('admin.tax.rates.edit', $rate)->with('status', 'Tax rate created.');
    }

    public function edit(TaxRate $rate): View
    {
        abort_unless(auth('web')->user()?->can('tax.view'), 403);

        return view('admin.tax.rates.edit', [
            'rate' => $rate->load('taxClass'),
            'classes' => $this->classes->allActive(),
            'breadcrumbs' => [
                ['label' => 'Tax rates', 'url' => route('admin.tax.rates.index')],
                ['label' => $rate->name],
            ],
        ]);
    }

    public function update(Request $request, TaxRate $rate): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        $this->rates->update($rate, $this->validated($request));

        return redirect()->route('admin.tax.rates.edit', $rate)->with('status', 'Tax rate updated.');
    }

    public function destroy(TaxRate $rate): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);
        $this->rates->delete($rate);

        return redirect()->route('admin.tax.rates.index')->with('status', 'Tax rate deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'tax_class_id' => ['required', 'ulid', 'exists:tax_classes,id'],
            'name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
