<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Contracts\InventoryReportContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function __construct(
        private readonly InventoryReportContract $reports,
        private readonly InventoryStockContract $stock,
        private readonly InventoryAdjustmentContract $adjustments,
        private readonly InventoryLocationResolverContract $locations,
        private readonly InventoryPolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('inventory.view'), 403);

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'location_id' => $request->string('location_id')->toString() ?: null,
        ];

        return view('admin.inventory.items.index', [
            'items' => $this->reports->items($filters),
            'summary' => $this->reports->summary($filters['location_id']),
            'location' => $this->locations->find($filters['location_id']),
            'threshold' => $this->policy->lowStockThreshold(),
            'filters' => $filters,
            'breadcrumbs' => [['label' => 'Inventory']],
        ]);
    }

    public function show(InventoryItem $item): View
    {
        abort_unless(auth('web')->user()?->can('inventory.view'), 403);

        $item->load(['variant.product', 'location', 'movements' => fn ($q) => $q->orderByDesc('created_at')->limit(50)]);

        return view('admin.inventory.items.show', [
            'item' => $item,
            'threshold' => $this->policy->lowStockThreshold(),
            'breadcrumbs' => [
                ['label' => 'Inventory', 'url' => route('admin.inventory.items.index')],
                ['label' => $item->sku ?? $item->id],
            ],
        ]);
    }

    public function adjust(Request $request, InventoryItem $item): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('inventory.manage'), 403);

        $validated = $request->validate([
            'mode' => ['required', 'in:absolute,delta'],
            'quantity' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $payload = [
            'reason' => $validated['reason'],
            'actor_type' => 'admin',
            'actor_id' => auth('web')->id(),
            'location_id' => $item->inventory_location_id,
        ];

        if ($validated['mode'] === 'absolute') {
            $payload['absolute'] = (string) $validated['quantity'];
        } else {
            $payload['delta'] = (string) $validated['quantity'];
        }

        try {
            $this->adjustments->adjust($item->product_variant_id, $payload);
        } catch (InventoryException $exception) {
            return back()->withErrors(['quantity' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('admin.inventory.items.show', $item)
            ->with('status', 'Stock adjusted.');
    }

    public function ensure(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('inventory.manage'), 403);

        $validated = $request->validate([
            'product_variant_id' => ['required', 'ulid', 'exists:product_variants,id'],
            'on_hand' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $variant = ProductVariant::query()->findOrFail($validated['product_variant_id']);
        $item = $this->stock->ensureItem($variant);

        if (array_key_exists('on_hand', $validated) && $validated['on_hand'] !== null) {
            try {
                $this->adjustments->adjust($variant, [
                    'absolute' => (string) $validated['on_hand'],
                    'reason' => $validated['reason'] ?: 'Initial stock level',
                    'actor_type' => 'admin',
                    'actor_id' => auth('web')->id(),
                ]);
            } catch (InventoryException $exception) {
                return back()->withErrors(['on_hand' => $exception->getMessage()])->withInput();
            }
        }

        return redirect()
            ->route('admin.inventory.items.show', $item->fresh() ?? $item)
            ->with('status', 'Inventory tracking enabled for variant.');
    }
}
