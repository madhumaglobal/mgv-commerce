<?php

namespace Tests\Feature\Inventory;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Contracts\InventoryReportContract;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryReservation;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(StoreSettingsContract::class)->update([
            'inventory_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->inventory,
                [
                    'track_inventory' => true,
                    'allow_backorders' => false,
                    'low_stock_threshold' => 5,
                    'stock_reduction_policy' => 'on_place',
                    'stock_restoration_policy' => 'on_cancel_or_refund',
                ]
            ),
        ]);
    }

    public function test_adjustment_records_reason_and_administrator(): void
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        $item = InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 4,
        ]);

        $adminId = (string) Str::ulid();

        $updated = app(InventoryAdjustmentContract::class)->adjust($variant, [
            'absolute' => 10,
            'reason' => 'Cycle count correction',
            'actor_type' => 'admin',
            'actor_id' => $adminId,
        ]);

        $this->assertSame('10.000', $updated->on_hand);

        $movement = InventoryMovement::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertSame(InventoryMovementType::Adjustment, $movement->type);
        $this->assertSame('Cycle count correction', $movement->reason);
        $this->assertSame('admin', $movement->actor_type);
        $this->assertSame($adminId, $movement->actor_id);
    }

    public function test_on_place_policy_reduces_stock_and_blocks_oversell(): void
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 2,
            'reserved' => 0,
        ]);

        $fulfillment = app(InventoryFulfillmentContract::class);
        $orderA = (string) Str::ulid();
        $orderB = (string) Str::ulid();
        $lines = [['variant_id' => $variant->id, 'quantity' => 2, 'name' => 'Widget']];

        $fulfillment->handleOrderPlaced($orderA, $lines);

        $item = InventoryItem::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame('0.000', $item->on_hand);

        $this->expectException(InventoryException::class);
        $fulfillment->handleOrderPlaced($orderB, $lines);
    }

    public function test_concurrent_reduce_attempts_do_not_oversell(): void
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 1,
            'reserved' => 0,
        ]);

        $fulfillment = app(InventoryFulfillmentContract::class);
        $orderA = (string) Str::ulid();
        $orderB = (string) Str::ulid();
        $lines = [['variant_id' => $variant->id, 'quantity' => 1]];

        $failures = 0;
        $successes = 0;

        // Simulate contested checkout under row locking: sequential callers still
        // serialize on lockForUpdate; exactly one sale must succeed.
        foreach ([$orderA, $orderB] as $orderId) {
            try {
                DB::transaction(function () use ($fulfillment, $orderId, $lines) {
                    $fulfillment->reduceForOrder($orderId, $lines);
                });
                $successes++;
            } catch (InventoryException) {
                $failures++;
            }
        }

        $this->assertSame(1, $successes);
        $this->assertSame(1, $failures);

        $item = InventoryItem::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame('0.000', $item->on_hand);
        $this->assertSame(1, InventoryMovement::query()->where('type', InventoryMovementType::Sale)->count());
    }

    public function test_on_payment_policy_reserves_then_commits(): void
    {
        app(StoreSettingsContract::class)->update([
            'inventory_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->inventory,
                ['stock_reduction_policy' => 'on_payment']
            ),
        ]);

        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 5,
            'reserved' => 0,
        ]);

        $fulfillment = app(InventoryFulfillmentContract::class);
        $orderId = (string) Str::ulid();

        $fulfillment->handleOrderPlaced($orderId, [
            ['variant_id' => $variant->id, 'quantity' => 2],
        ]);

        $item = InventoryItem::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame('5.000', $item->on_hand);
        $this->assertSame('2.000', $item->reserved);
        $this->assertSame('3.000', $item->availableQuantity());

        $fulfillment->handlePaymentCaptured($orderId);

        $item->refresh();
        $this->assertSame('3.000', $item->on_hand);
        $this->assertSame('0.000', $item->reserved);
        $this->assertSame(
            ReservationStatus::Committed,
            InventoryReservation::query()->where('reference_id', $orderId)->firstOrFail()->status
        );
    }

    public function test_restore_is_idempotent_across_cancel_and_refund(): void
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 5,
        ]);

        $fulfillment = app(InventoryFulfillmentContract::class);
        $orderId = (string) Str::ulid();

        $fulfillment->handleOrderPlaced($orderId, [
            ['variant_id' => $variant->id, 'quantity' => 2],
        ]);

        $fulfillment->handleOrderCancelled($orderId, (string) Str::ulid());
        $item = InventoryItem::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame('5.000', $item->on_hand);

        $fulfillment->handleOrderRefunded($orderId, (string) Str::ulid());
        $item->refresh();
        $this->assertSame('5.000', $item->on_hand);

        $restorations = InventoryMovement::query()
            ->where('reference_id', $orderId)
            ->where('type', InventoryMovementType::Restoration)
            ->where('quantity', '>', 0)
            ->count();

        $this->assertSame(1, $restorations);
    }

    public function test_reports_and_admin_inventory_screens(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $variant = Product::factory()->published()->create(['name' => 'Report Mug'])->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('9.0000')])->save();
        $location = InventoryLocation::factory()->default()->create();
        $item = InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 2,
            'reserved' => 0,
        ]);

        $summary = app(InventoryReportContract::class)->summary();
        $this->assertSame('2.000', $summary['on_hand']);
        $this->assertSame(1, $summary['low_stock']);

        $user = User::factory()->create();
        $user->assignRole('inventory_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.inventory.items.index'))
            ->assertOk()
            ->assertSee('Report Mug');

        $this->actingAs($user, 'web')
            ->post(route('admin.inventory.items.adjust', $item), [
                'mode' => 'absolute',
                'quantity' => 12,
                'reason' => 'Restock from warehouse intake',
            ])
            ->assertRedirect(route('admin.inventory.items.show', $item));

        $this->assertSame('12.000', $item->fresh()->on_hand);

        $this->actingAs($user, 'web')
            ->get(route('admin.inventory.reports.index'))
            ->assertOk();

        $this->actingAs($user, 'web')
            ->get(route('admin.inventory.movements.index'))
            ->assertOk()
            ->assertSee('Restock from warehouse intake');
    }
}
