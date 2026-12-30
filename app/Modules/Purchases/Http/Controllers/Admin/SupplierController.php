<?php

namespace App\Modules\Purchases\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Models\Supplier;
use App\Modules\Purchases\Support\UniqueSupplierPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('admin.suppliers.index', [
            'suppliers' => Supplier::query()
                ->withCount('purchases')
                ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['q' => $search],
            'breadcrumbs' => [['label' => 'Suppliers']],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Supplier, 'Add supplier');
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::query()->create($this->validated($request));

        return redirect()->route('admin.suppliers.index')->with('status', 'Supplier added.');
    }

    public function edit(Supplier $supplier): View
    {
        return $this->form($supplier, $supplier->name);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));

        return redirect()->route('admin.suppliers.index')->with('status', 'Supplier saved.');
    }

    private function form(Supplier $supplier, string $title): View
    {
        return view('admin.suppliers.form', [
            'supplier' => $supplier,
            'title' => $title,
            'breadcrumbs' => [
                ['label' => 'Suppliers', 'url' => route('admin.suppliers.index')],
                ['label' => $title],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        return [
            ...$request->validate([
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50', new UniqueSupplierPhone($supplier?->id)],
                'email' => ['nullable', 'email', 'max:255'],
                'tax_number' => ['nullable', 'string', 'max:64'],
                'address' => ['nullable', 'string', 'max:1000'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ]),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
