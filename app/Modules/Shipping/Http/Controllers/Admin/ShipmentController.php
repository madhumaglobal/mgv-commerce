<?php

namespace App\Modules\Shipping\Http\Controllers\Admin;

use App\Core\Support\Quantity;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Exceptions\ShipmentException;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentManagementContract $shipments,
        private readonly ShippingProviderRegistryContract $providers,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('shipping.view'), 403);

        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        $shipments = Shipment::query()
            ->with(['order:id,number,email', 'items'])
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('tracking_number', 'like', $term)
                        ->orWhere('method_name', 'like', $term)
                        ->orWhere('provider_name', 'like', $term)
                        ->orWhereHas('order', fn ($order) => $order->where('number', 'like', $term));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.shipping.shipments.index', [
            'shipments' => $shipments,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $status,
            ],
            'statuses' => ShipmentStatus::cases(),
            'breadcrumbs' => [['label' => 'Shipments']],
        ]);
    }

    public function show(Shipment $shipment): View
    {
        abort_unless(auth('web')->user()?->can('shipping.view'), 403);

        $shipment->load(['order.items', 'items.orderItem', 'statusHistories', 'method']);

        return view('admin.shipping.shipments.show', [
            'shipment' => $shipment,
            'statuses' => ShipmentStatus::cases(),
            'providers' => $this->providers->all(),
            'methods' => ShippingMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'breadcrumbs' => [
                ['label' => 'Shipments', 'url' => route('admin.shipping.shipments.index')],
                ['label' => 'Shipment #'.$shipment->sequence],
            ],
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);
        abort_unless(config('mgv.store.shipments_enabled', true), 404);

        $validated = $this->validatedCreate($request);

        try {
            $shipment = $this->shipments->createForOrder($order, $validated, auth('web')->id());
        } catch (ShipmentException $exception) {
            return back()->withInput()->withErrors(['shipment' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Shipment #'.$shipment->sequence.' created.');
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);

        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'tracking_url' => ['nullable', 'url', 'max:2048'],
            'provider_key' => ['nullable', 'string', 'max:64'],
            'provider_name' => ['nullable', 'string', 'max:255'],
            'shipping_method_id' => ['nullable', 'string', 'max:64'],
            'method_name' => ['nullable', 'string', 'max:255'],
            'shipment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'notify_customer' => ['sometimes', 'boolean'],
            'history_note' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['notify_customer'] = $request->boolean('notify_customer');

        try {
            $this->shipments->update($shipment, $validated, auth('web')->id());
        } catch (ShipmentException $exception) {
            return back()->withInput()->withErrors(['shipment' => $exception->getMessage()]);
        }

        return back()->with('status', 'Shipment updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCreate(Request $request): array
    {
        $validated = $request->validate([
            'shipping_method_id' => ['nullable', 'string', 'max:64'],
            'method_name' => ['nullable', 'string', 'max:255'],
            'provider_key' => ['nullable', 'string', 'max:64'],
            'provider_name' => ['nullable', 'string', 'max:255'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'tracking_url' => ['nullable', 'url', 'max:2048'],
            'shipment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'notify_customer' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'ulid'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['notify_customer'] = $request->boolean('notify_customer');
        $validated['items'] = collect($validated['items'])
            ->filter(fn (array $row) => Quantity::isPositive($row['quantity'] ?? 0))
            ->values()
            ->all();

        return $validated;
    }
}
