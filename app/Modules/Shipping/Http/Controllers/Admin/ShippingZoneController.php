<?php

namespace App\Modules\Shipping\Http\Controllers\Admin;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Shipping\Contracts\ShippingZoneRepositoryContract;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShippingZoneController extends Controller
{
    public function __construct(
        private readonly ShippingZoneRepositoryContract $zones,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('shipping.view'), 403);

        return view('admin.shipping.zones.index', [
            'zones' => $this->zones->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [['label' => 'Shipping zones']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);

        return view('admin.shipping.zones.create', [
            'breadcrumbs' => [
                ['label' => 'Shipping zones', 'url' => route('admin.shipping.zones.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'locations_text' => ['nullable', 'string'],
        ]);

        $zone = $this->zones->createZone([
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
            'locations' => $this->parseLocations($validated['locations_text'] ?? ''),
        ]);

        return redirect()->route('admin.shipping.zones.edit', $zone)->with('status', 'Shipping zone created.');
    }

    public function edit(ShippingZone $zone): View
    {
        abort_unless(auth('web')->user()?->can('shipping.view'), 403);

        return view('admin.shipping.zones.edit', [
            'zone' => $zone->load(['locations', 'methods.weightRates']),
            'types' => ShippingMethodType::cases(),
            'breadcrumbs' => [
                ['label' => 'Shipping zones', 'url' => route('admin.shipping.zones.index')],
                ['label' => $zone->name],
            ],
        ]);
    }

    public function update(Request $request, ShippingZone $zone): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'locations_text' => ['nullable', 'string'],
        ]);

        $this->zones->updateZone($zone, [
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
            'locations' => $this->parseLocations($validated['locations_text'] ?? ''),
        ]);

        return redirect()->route('admin.shipping.zones.edit', $zone)->with('status', 'Shipping zone updated.');
    }

    public function destroy(ShippingZone $zone): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);
        $this->zones->deleteZone($zone);

        return redirect()->route('admin.shipping.zones.index')->with('status', 'Shipping zone deleted.');
    }

    public function storeMethod(Request $request, ShippingZone $zone): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);

        $this->zones->createMethod($zone, $this->validatedMethod($request));

        return redirect()->route('admin.shipping.zones.edit', $zone)->with('status', 'Shipping method added.');
    }

    public function updateMethod(Request $request, ShippingZone $zone, ShippingMethod $method): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);
        abort_unless($method->shipping_zone_id === $zone->id, 404);

        $this->zones->updateMethod($method, $this->validatedMethod($request));

        return redirect()->route('admin.shipping.zones.edit', $zone)->with('status', 'Shipping method updated.');
    }

    public function destroyMethod(ShippingZone $zone, ShippingMethod $method): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('shipping.manage'), 403);
        abort_unless($method->shipping_zone_id === $zone->id, 404);

        $this->zones->deleteMethod($method);

        return redirect()->route('admin.shipping.zones.edit', $zone)->with('status', 'Shipping method removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedMethod(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:64', 'alpha_dash'],
            'type' => ['required', Rule::enum(ShippingMethodType::class)],
            'flat_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'free_over_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'weight_rate_per_unit' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'weight_rates_text' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['weight_rates'] = $this->parseWeightRates($validated['weight_rates_text'] ?? '');
        unset($validated['weight_rates_text']);

        return $validated;
    }

    /**
     * @return list<string>
     */
    private function parseLocations(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{min_weight: string, max_weight: ?string, amount: string}>
     */
    private function parseWeightRates(string $text): array
    {
        $rates = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // format: min-max:amount  or min-:amount
            if (! preg_match('/^([\d.]+)\s*-\s*([\d.]*)\s*:\s*([\d.]+)$/', $line, $matches)) {
                continue;
            }
            if (! Money::accepts($matches[3])) {
                continue;
            }
            $rates[] = [
                'min_weight' => $matches[1],
                'max_weight' => $matches[2] !== '' ? $matches[2] : null,
                'amount' => $matches[3],
            ];
        }

        return $rates;
    }
}
