<?php

namespace App\Modules\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Customers\Services\CustomerService;
use App\Modules\Customers\Support\UniqueCustomerPhone;
use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CounterSaleService;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Data\StoreSettingsData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CounterSaleController extends Controller
{
    public function __construct(
        private readonly CounterSaleService $sales,
        private readonly VariantPickerService $variants,
        private readonly StoreSettingsContract $settings,
        private readonly CustomerService $customers,
    ) {}

    public function create(): View
    {
        return view('admin.counter-sale.create', [
            'store' => $this->settings->current(),
            'saleKey' => old('sale_key', (string) Str::ulid()),
            'lines' => $this->variants->previousSaleLines((array) old('items', [])),
            'paymentMethods' => PaymentMethod::counter(),
            'breadcrumbs' => [['label' => 'Counter sale']],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

        return response()->json([
            'data' => $this->variants->options($this->variants->search((string) ($validated['q'] ?? ''))),
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate($this->itemRules(), attributes: $this->itemAttributes());

        try {
            $quote = $this->sales->quote($validated['items'], (string) ($validated['discount_total'] ?? '0'));
        } catch (OrderException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'data' => collect($quote)->only(['subtotal', 'discount_total', 'tax_total', 'grand_total']),
        ]);
    }

    public function customer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:50', new UniqueCustomerPhone(mustBeUnique: false)],
        ]);

        $customer = $this->customers->findByPhone($validated['phone']);

        return response()->json([
            'data' => $customer ? [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            ...$this->itemRules(),
            'sale_key' => ['required', 'ulid'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::counter())],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone(mustBeUnique: false)],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], attributes: $this->itemAttributes());

        try {
            $order = $this->sales->sell($validated, auth('web')->id());
        } catch (OrderException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.counter-sale.receipt', $order)
            ->with('status', 'Sale saved.');
    }

    public function receipt(Order $order): View
    {
        return view('admin.counter-sale.receipt', $this->receiptData($order));
    }

    /**
     * @return array{order: Order, store: StoreSettingsData, sharePayload: array{title: string, filename: string}}
     */
    private function receiptData(Order $order): array
    {
        abort_unless(str_starts_with((string) $order->placement_key, CounterSaleService::PLACEMENT_PREFIX), 404);

        $order->load('items');

        return [
            'order' => $order,
            'store' => $this->settings->current(),
            'sharePayload' => [
                'title' => 'Receipt '.$order->number,
                'filename' => 'receipt-'.$order->number.'.png',
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.variant_id' => ['required', 'ulid'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:100000'],
            'items.*.unit_price' => ['sometimes', 'required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'discount_total' => ['nullable', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function itemAttributes(): array
    {
        return [
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'price per unit',
        ];
    }
}
