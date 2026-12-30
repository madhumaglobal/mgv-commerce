<?php

namespace App\Modules\Orders\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Customers\Services\CustomerService;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Services\InventoryPolicy;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Exceptions\OrderException;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\CounterPaymentGateway;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Data\TaxBreakdown;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

/**
 * In-person sales: priced per unit as entered or at the shop price, paid immediately, and handed over on the spot.
 */
class CounterSaleService
{
    public const PLACEMENT_PREFIX = 'counter-';

    public function __construct(
        private readonly VariantPickerService $variants,
        private readonly TaxCalculatorContract $taxes,
        private readonly StoreSettingsContract $settings,
        private readonly OrderNumberGenerator $numbers,
        private readonly OrderStatusService $statuses,
        private readonly PaymentProcessorContract $payments,
        private readonly InventoryFulfillmentContract $inventory,
        private readonly InventoryStockContract $stock,
        private readonly InventoryPolicy $inventoryPolicy,
        private readonly CustomerService $customers,
    ) {}

    /**
     * Totals for the current items, exactly as they will be charged.
     *
     * @param  list<array{variant_id: string, quantity: int|string, unit_price?: string|int|null}>  $items
     * @return array{lines: list<array{variant: ProductVariant, quantity: string, unit_price: string, line_total: string}>, subtotal: string, discount_total: string, tax_total: string, grand_total: string, tax: TaxBreakdown}
     */
    public function quote(array $items, string $discount = '0'): array
    {
        $quantities = [];
        $unitPrices = [];
        foreach ($items as $item) {
            $id = (string) $item['variant_id'];
            $quantities[$id] = Quantity::add($quantities[$id] ?? 0, $item['quantity']);

            if (filled($item['unit_price'] ?? null)) {
                $unitPrice = Money::of((string) $item['unit_price']);

                if (isset($unitPrices[$id]) && ! Money::equals($unitPrices[$id], $unitPrice)) {
                    throw new OrderException('Use one price per unit for each product.');
                }

                $unitPrices[$id] = $unitPrice;
            }
        }

        if ($quantities === []) {
            throw new OrderException('Add at least one item.');
        }

        $variants = $this->variants->find(array_map('strval', array_keys($quantities)));
        $available = $this->inventoryPolicy->allowsBackorders()
            ? []
            : $this->stock->availableQuantities(array_map('strval', array_keys($quantities)));
        $lines = [];
        $subtotal = Money::zero();

        foreach ($quantities as $id => $quantity) {
            $variant = $variants->get($id);

            if (! $variant) {
                throw new OrderException('One of the items is no longer for sale. Remove it and try again.');
            }

            try {
                $quantity = $variant->normalizedQuantity($quantity);
            } catch (\InvalidArgumentException $exception) {
                throw new OrderException($exception->getMessage(), 0, $exception);
            }

            if (isset($available[$id]) && Quantity::isLessThan($available[$id], $quantity)) {
                throw new OrderException(Quantity::isPositive($available[$id])
                    ? sprintf('Only %s of "%s" in stock.', Quantity::label($available[$id], $variant->quantityUnit()), $this->variants->label($variant))
                    : sprintf('"%s" is out of stock.', $this->variants->label($variant)));
            }

            $unitPrice = $unitPrices[$id] ?? $variant->shopPrice();
            $lineTotal = Money::multiply($unitPrice, $quantity);
            $subtotal = Money::add($subtotal, $lineTotal);
            $lines[] = ['variant' => $variant, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $lineTotal];
        }

        $discount = Money::of($discount);

        if (Money::compare($discount, $subtotal) > 0) {
            throw new OrderException('The discount is more than the sale total.');
        }

        $store = $this->settings->current();
        $tax = $this->taxes->calculate(
            $this->taxableLines($lines, $subtotal, $discount),
            new TaxAddress($store->country, $store->state),
        );
        $afterDiscount = Money::subtract($subtotal, $discount);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'tax_total' => $tax->total,
            'grand_total' => $tax->pricesIncludeTax ? $afterDiscount : Money::add($afterDiscount, $tax->total),
            'tax' => $tax,
        ];
    }

    /**
     * Save the sale, take the stock, and record the payment. Submitting the same sale key twice returns the first sale.
     *
     * @param  array{sale_key: string, items: list<array{variant_id: string, quantity: int|string, unit_price?: string|int|null}>, payment_method: string, discount_total?: string|null, customer_name?: string|null, phone?: string|null, email?: string|null, payment_reference?: string|null, notes?: string|null}  $payload
     */
    public function sell(array $payload, ?string $adminId = null): Order
    {
        $placementKey = self::PLACEMENT_PREFIX.$payload['sale_key'];
        $existing = Order::query()->where('placement_key', $placementKey)->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(fn () => $this->record($payload, $placementKey, $adminId));
        } catch (InventoryException|PaymentProcessingException $exception) {
            throw new OrderException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(array $payload, string $placementKey, ?string $adminId): Order
    {
        $quote = $this->quote($payload['items'], (string) ($payload['discount_total'] ?? '0'));
        $store = $this->settings->current();
        $customer = $this->customers->resolveForCounterSale($payload);
        $customerName = filled($payload['customer_name'] ?? null)
            ? trim((string) $payload['customer_name'])
            : ($customer?->name ?: 'Walk-in customer');
        $phone = CustomerContactNormalizer::phone($payload['phone'] ?? null) ?? $customer?->phone;
        $email = filled($payload['email'] ?? null)
            ? CustomerContactNormalizer::email((string) $payload['email'])
            : $customer?->email;

        $order = Order::query()->create([
            'number' => $this->numbers->next(),
            'placement_key' => $placementKey,
            'customer_id' => $customer?->id,
            'email' => $email,
            'phone' => $phone,
            'customer_name' => $customerName,
            'customer_snapshot' => [
                'name' => $customerName,
                'email' => $email,
                'phone' => $phone,
                'customer_id' => $customer?->id,
                'captured_at' => now()->toIso8601String(),
            ],
            'status' => OrderStatus::Completed,
            'currency' => $store->currency,
            'subtotal' => $quote['subtotal'],
            'discount_total' => $quote['discount_total'],
            'tax_total' => $quote['tax_total'],
            'shipping_total' => Money::zero(),
            'grand_total' => $quote['grand_total'],
            'prices_include_tax' => $quote['tax']->pricesIncludeTax,
            'tax_breakdown' => [...$quote['tax']->toSnapshot(), 'frozen' => true],
            'shipping_method_name' => 'Counter sale',
            'shipping_snapshot' => ['amount' => Money::zero(), 'label' => 'Counter sale', 'source' => 'counter'],
            'payment_method' => PaymentMethod::from($payload['payment_method']),
            'payment_status' => PaymentStatus::Pending,
            'notes' => $payload['notes'] ?? null,
            'placed_at' => now(),
            'completed_at' => now(),
        ]);

        $this->createItems($order, $quote['lines'], $quote['tax']);
        $this->statuses->recordInitial($order, 'admin', $adminId);

        $this->inventory->handleOrderPlaced($order->id, array_map(fn (array $line) => [
            'variant_id' => (string) $line['variant']->id,
            'quantity' => $line['quantity'],
            'name' => $this->variants->label($line['variant']),
        ], $quote['lines']));

        $payment = $this->payments->initiate(
            order: $order,
            gateway: CounterPaymentGateway::IDENTIFIER,
            idempotencyKey: 'order-'.$order->id.'-'.CounterPaymentGateway::IDENTIFIER,
            metadata: ['source' => 'counter', 'reference' => $payload['payment_reference'] ?? null],
        );
        $this->payments->verify($payment, ['received_by' => $adminId]);
        $this->inventory->handlePaymentCaptured($order->id);

        return $order->fresh(['items', 'payments']) ?? $order;
    }

    /**
     * @param  list<array{variant: ProductVariant, quantity: string, unit_price: string, line_total: string}>  $lines
     */
    private function createItems(Order $order, array $lines, TaxBreakdown $tax): void
    {
        $taxByClass = collect($tax->lines)->keyBy('taxClassCode');

        foreach ($lines as $line) {
            $variant = $line['variant'];
            $taxClass = $this->taxClass($variant);
            $taxLine = $taxByClass->get($taxClass);

            $order->items()->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'name' => $variant->product->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
                'tax_class' => $taxClass,
                'tax_rate' => $taxLine?->rate,
                'tax_amount' => Money::zero(),
                'tax_snapshot' => $taxLine?->toArray(),
                'product_snapshot' => [
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'unit' => $variant->quantityUnit(),
                    'line_total' => $line['line_total'],
                    'tax_class' => $taxClass,
                    'source' => 'counter',
                    'snapshotted_at' => now()->toIso8601String(),
                ],
            ]);
        }
    }

    /**
     * Spread the discount across lines by value, so each tax class is charged on what was actually paid.
     *
     * @param  list<array{variant: ProductVariant, quantity: string, unit_price: string, line_total: string}>  $lines
     * @return list<array{taxable_amount: string, tax_class: string}>
     */
    private function taxableLines(array $lines, string $subtotal, string $discount): array
    {
        $remaining = $discount;
        $last = array_key_last($lines);
        $taxable = [];

        foreach ($lines as $index => $line) {
            $share = match (true) {
                $index === $last => $remaining,
                Money::equals($subtotal, Money::zero()) => Money::zero(),
                default => Money::of((string) BigDecimal::of($line['line_total'])
                    ->multipliedBy($discount)
                    ->dividedBy($subtotal, Money::SCALE, RoundingMode::HalfUp)),
            };
            $remaining = Money::max(Money::subtract($remaining, $share), Money::zero());

            $taxable[] = [
                'taxable_amount' => Money::max(Money::subtract($line['line_total'], $share), Money::zero()),
                'tax_class' => $this->taxClass($line['variant']),
            ];
        }

        return $taxable;
    }

    private function taxClass(ProductVariant $variant): string
    {
        return strtolower(trim((string) $variant->product?->tax_class)) ?: 'standard';
    }
}
