<?php

namespace App\Modules\Orders\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderNote;
use App\Modules\Orders\Services\OrderManagementService;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderManagementService $orders,
        private readonly ShipmentManagementContract $shipments,
        private readonly ShippingProviderRegistryContract $shippingProviders,
        private readonly VariantPickerService $variants,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('orders.view'), 403);

        $orders = Order::query()
            ->with(['customer', 'latestPayment'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('number', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('invoice_number', 'like', $term);
                });
            })
            ->latest('placed_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'filters' => $request->only(['status', 'payment_status', 'q']),
            'breadcrumbs' => [['label' => 'Orders']],
        ]);
    }

    public function create(StoreSettingsContract $settings): View
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        return view('admin.orders.create', [
            'store' => $settings->current(),
            'lines' => $this->variants->previousSaleLines((array) old('items', [])),
            'paymentMethods' => PaymentMethod::cases(),
            'breadcrumbs' => [
                ['label' => 'Orders', 'url' => route('admin.orders.index')],
                ['label' => 'Create order'],
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        $validated = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

        return response()->json([
            'data' => $this->variants->options($this->variants->search((string) ($validated['q'] ?? ''))),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'currency' => ['required', 'string', 'size:3'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount_total' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'tax_total' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'shipping_total' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'billing_address.name' => ['required', 'string', 'max:255'],
            'billing_address.line1' => ['required', 'string', 'max:255'],
            'billing_address.city' => ['required', 'string', 'max:120'],
            'billing_address.postal_code' => ['required', 'string', 'max:32'],
            'billing_address.country_code' => ['required', 'string', 'size:2'],
            'billing_address.state' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.variant_id' => ['nullable', 'ulid'],
            'items.*.name' => ['required_without:items.*.variant_id', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.sku' => ['nullable', 'string', 'max:120'],
        ], attributes: [
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'price per unit',
        ]);

        try {
            $order = $this->orders->createManual($validated, auth('web')->id());
        } catch (OrderException $exception) {
            return back()->withInput()->withErrors(['order' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Order created.');
    }

    public function show(Order $order): View
    {
        abort_unless(auth('web')->user()?->can('orders.view'), 403);

        $order->load([
            'items',
            'payments.events',
            'shipments.items.orderItem',
            'shipments.statusHistories',
            'statusHistories',
            'orderNotes',
            'customer',
            'latestPayment',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => OrderStatus::cases(),
            'shipmentStatuses' => ShipmentStatus::cases(),
            'shippingProviders' => $this->shippingProviders->all(),
            'shippingMethods' => ShippingMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'remainingShipmentQuantities' => $this->shipments->remainingQuantities($order),
            'breadcrumbs' => [
                ['label' => 'Orders', 'url' => route('admin.orders.index')],
                ['label' => $order->number],
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->orders->updateStatus(
                $order,
                OrderStatus::from($validated['status']),
                $validated['note'] ?? null,
                auth('web')->id(),
            );
        } catch (OrderException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', 'Order status updated.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->orders->cancel($order, $validated['reason'] ?? null, 'admin', auth('web')->id());
        } catch (OrderException $exception) {
            return back()->withErrors(['cancel' => $exception->getMessage()]);
        }

        return back()->with('status', 'Order cancelled.');
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('orders.refund'), 403);

        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01', 'decimal:0,2'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->orders->refund(
                $order,
                isset($validated['amount']) ? (string) $validated['amount'] : null,
                $validated['reason'] ?? null,
                auth('web')->id(),
            );
        } catch (OrderException $exception) {
            return back()->withErrors(['refund' => $exception->getMessage()]);
        }

        return back()->with('status', 'Refund processed.');
    }

    public function storeNote(Request $request, Order $order): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('orders.manage'), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'visibility' => ['required', Rule::in([OrderNote::VISIBILITY_ADMIN, OrderNote::VISIBILITY_CUSTOMER])],
        ]);

        try {
            $this->orders->addNote(
                $order,
                $validated['body'],
                $validated['visibility'],
                'admin',
                auth('web')->id(),
            );
        } catch (OrderException $exception) {
            return back()->withErrors(['note' => $exception->getMessage()]);
        }

        return back()->with('status', 'Note added.');
    }

    public function invoice(Order $order): RedirectResponse|View
    {
        abort_unless(auth('web')->user()?->can('orders.view'), 403);

        if (! $order->invoice_number) {
            abort_unless(auth('web')->user()?->can('orders.manage'), 403);

            try {
                $order = $this->orders->generateInvoice($order, auth('web')->id());
            } catch (OrderException $exception) {
                return back()->withErrors(['invoice' => $exception->getMessage()]);
            }
        }

        $order->load(['items', 'customer']);

        return view('admin.orders.invoice', [
            'order' => $order,
        ]);
    }
}
