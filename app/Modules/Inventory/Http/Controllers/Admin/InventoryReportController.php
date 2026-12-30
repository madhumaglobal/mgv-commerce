<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Contracts\InventoryReportContract;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Services\InventoryPolicy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryReportController extends Controller
{
    public function __construct(
        private readonly InventoryReportContract $reports,
        private readonly InventoryLocationResolverContract $locations,
        private readonly InventoryPolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('inventory.view'), 403);

        $locationId = $request->string('location_id')->toString() ?: null;

        return view('admin.inventory.reports.index', [
            'summary' => $this->reports->summary($locationId),
            'alerts' => $this->reports->alerts(['location_id' => $locationId]),
            'location' => $this->locations->find($locationId),
            'threshold' => $this->policy->lowStockThreshold(),
            'filters' => ['location_id' => $locationId],
            'breadcrumbs' => [
                ['label' => 'Inventory', 'url' => route('admin.inventory.items.index')],
                ['label' => 'Reports'],
            ],
        ]);
    }

    public function movements(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('inventory.view'), 403);

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'type' => $request->string('type')->toString() ?: null,
            'location_id' => $request->string('location_id')->toString() ?: null,
            'variant_id' => $request->string('variant_id')->toString() ?: null,
        ];

        return view('admin.inventory.reports.movements', [
            'movements' => $this->reports->movements($filters),
            'types' => InventoryMovementType::cases(),
            'location' => $this->locations->find($filters['location_id']),
            'filters' => $filters,
            'breadcrumbs' => [
                ['label' => 'Inventory', 'url' => route('admin.inventory.items.index')],
                ['label' => 'Movements'],
            ],
        ]);
    }
}
