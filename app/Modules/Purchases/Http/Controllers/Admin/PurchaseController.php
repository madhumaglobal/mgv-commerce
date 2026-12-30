<?php

namespace App\Modules\Purchases\Http\Controllers\Admin;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Purchases\Exceptions\PurchaseException;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\Supplier;
use App\Modules\Purchases\Services\PurchaseService;
use App\Modules\Purchases\Services\SupplierService;
use App\Modules\Purchases\Support\UniqueSupplierPhone;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseService $purchases,
        private readonly VariantPickerService $variants,
        private readonly StoreSettingsContract $settings,
        private readonly SupplierService $suppliers,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'supplier_id' => $request->string('supplier_id')->toString(),
        ];

        return view('admin.purchases.index', [
            'purchases' => Purchase::query()
                ->withCount('items')
                ->when($filters['supplier_id'] !== '', fn ($query) => $query->where('supplier_id', $filters['supplier_id']))
                ->when($filters['q'] !== '', fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('number', 'like', "%{$filters['q']}%")
                    ->orWhere('reference', 'like', "%{$filters['q']}%")
                    ->orWhere('supplier_name', 'like', "%{$filters['q']}%")))
                ->latest('purchased_on')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'store' => $this->settings->current(),
            'filters' => $filters,
            'breadcrumbs' => [['label' => 'Purchases']],
        ]);
    }

    public function create(): View
    {
        $store = $this->settings->current();

        return view('admin.purchases.create', [
            'store' => $store,
            'suppliersWithoutMobile' => Supplier::query()->active()->whereNull('phone_normalized')->orderBy('name')->get(['id', 'name']),
            'entryKey' => old('entry_key', (string) Str::ulid()),
            'today' => now($store->timezone)->toDateString(),
            'lines' => $this->previousLines(),
            'breadcrumbs' => [
                ['label' => 'Purchases', 'url' => route('admin.purchases.index')],
                ['label' => 'New purchase'],
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

        return response()->json([
            'data' => $this->options($this->variants->search((string) ($validated['q'] ?? ''), publishedOnly: false)),
        ]);
    }

    public function supplier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:50', new UniqueSupplierPhone(mustBeUnique: false)],
        ]);

        $supplier = $this->suppliers->findByPhone($validated['phone']);

        return response()->json([
            'data' => $supplier?->only(['id', 'name', 'phone', 'email', 'tax_number', 'address', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $hasSupplierDetails = blank($request->input('supplier_id'))
            && $request->anyFilled(['supplier_name', 'supplier_email', 'supplier_tax_number', 'supplier_address']);
        $supplierPhone = $request->input('supplier_phone');
        $knownSupplier = is_string($supplierPhone) ? $this->suppliers->findByPhone($supplierPhone) : null;

        $validated = $request->validate([
            'entry_key' => ['required', 'ulid'],
            'supplier_id' => ['nullable', 'ulid', 'prohibits:supplier_phone', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'supplier_phone' => [
                Rule::requiredIf($hasSupplierDetails),
                'nullable',
                'string',
                'max:50',
                new UniqueSupplierPhone(mustBeUnique: false),
                function (string $attribute, mixed $value, \Closure $fail) use ($knownSupplier) {
                    if ($knownSupplier && ! $knownSupplier->is_active) {
                        $fail("{$knownSupplier->name} is inactive. Activate this supplier or use another one.");
                    }
                },
            ],
            'supplier_name' => [
                Rule::requiredIf(is_string($supplierPhone) && CustomerContactNormalizer::phoneKey($supplierPhone) !== null && $knownSupplier === null),
                'nullable',
                'string',
                'max:255',
            ],
            'supplier_email' => ['nullable', 'email', 'max:255'],
            'supplier_tax_number' => ['nullable', 'string', 'max:64'],
            'supplier_address' => ['nullable', 'string', 'max:1000'],
            'reference' => ['nullable', 'string', 'max:120'],
            'purchased_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now($this->settings->current()->timezone)->toDateString()],
            'notes' => ['nullable', 'string', 'max:2000'],
            'update_cost' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.variant_id' => ['required', 'ulid'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:1000000'],
            'items.*.unit_cost' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
        ], attributes: [
            'purchased_on' => 'purchase date',
            'supplier_id' => 'saved supplier',
            'supplier_phone' => 'supplier mobile number',
            'supplier_tax_number' => 'supplier tax or GST number',
            'items.*.quantity' => 'quantity',
            'items.*.unit_cost' => 'unit cost',
        ]);

        try {
            $purchase = $this->purchases->receive([
                ...$validated,
                'update_cost' => $request->boolean('update_cost'),
            ], auth('web')->id());
        } catch (PurchaseException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.purchases.show', $purchase)
            ->with('status', 'Purchase saved and stock added.');
    }

    public function show(Purchase $purchase): View
    {
        return view('admin.purchases.show', [
            'purchase' => $purchase->load('items.variant.product'),
            'store' => $this->settings->current(),
            'breadcrumbs' => [
                ['label' => 'Purchases', 'url' => route('admin.purchases.index')],
                ['label' => $purchase->number],
            ],
        ]);
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        try {
            $this->purchases->cancel($purchase, auth('web')->id());
        } catch (PurchaseException $exception) {
            return back()->withErrors(['cancel' => $exception->getMessage()]);
        }

        return back()->with('status', 'Purchase cancelled and stock removed.');
    }

    /**
     * @param  Collection<array-key, ProductVariant>  $variants
     * @return list<array<string, mixed>>
     */
    private function options(Collection $variants): array
    {
        return array_map(fn (array $option) => [
            ...$option,
            'cost' => $variants->firstWhere('id', $option['variant_id'])?->cost_price ?? '0.0000',
        ], $this->variants->options($variants));
    }

    /**
     * Items from a rejected submission, so they do not have to be entered again.
     *
     * @return list<array<string, mixed>>
     */
    private function previousLines(): array
    {
        $items = collect((array) old('items', []))
            ->filter(fn ($item) => is_array($item) && isset($item['variant_id']))
            ->keyBy('variant_id');
        $variants = $this->variants->find($items->keys()->map(fn ($id) => (string) $id)->all(), publishedOnly: false);

        return array_map(fn (array $option) => [
            ...$option,
            'quantity' => (string) ($items[$option['variant_id']]['quantity'] ?? '1'),
            'unit_cost' => Money::input((string) ($items[$option['variant_id']]['unit_cost'] ?? '')),
        ], $this->options($variants));
    }
}
