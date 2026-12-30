<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Purchases\Exceptions\PurchaseException;
use App\Modules\Purchases\Models\Supplier;
use Illuminate\Database\UniqueConstraintViolationException;

class SupplierService
{
    public function findByPhone(?string $phone): ?Supplier
    {
        $key = CustomerContactNormalizer::phoneKey($phone);

        if ($key === null) {
            return null;
        }

        return Supplier::query()->where('phone_normalized', $key)->first();
    }

    /**
     * The supplier for a purchase: chosen directly, matched by mobile, or newly created from the entered details.
     *
     * @param  array<string, mixed>  $payload
     */
    public function resolveForPurchase(array $payload): ?Supplier
    {
        if (filled($payload['supplier_id'] ?? null)) {
            return Supplier::query()->findOrFail($payload['supplier_id']);
        }

        $phone = CustomerContactNormalizer::phone($payload['supplier_phone'] ?? null);

        if (CustomerContactNormalizer::phoneKey($phone) === null) {
            return null;
        }

        $supplier = $this->findByPhone($phone) ?? $this->create($phone, $payload);

        if (! $supplier->is_active) {
            throw new PurchaseException("{$supplier->name} is inactive. Activate this supplier or use another one.");
        }

        return $supplier;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function create(string $phone, array $payload): Supplier
    {
        if (blank($payload['supplier_name'] ?? null)) {
            throw new PurchaseException('Enter the supplier name for a new supplier.');
        }

        try {
            return Supplier::query()->create([
                'name' => CustomerContactNormalizer::name((string) $payload['supplier_name']),
                'phone' => $phone,
                'email' => filled($payload['supplier_email'] ?? null) ? CustomerContactNormalizer::email((string) $payload['supplier_email']) : null,
                'tax_number' => $payload['supplier_tax_number'] ?? null,
                'address' => $payload['supplier_address'] ?? null,
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->findByPhone($phone) ?? throw $exception;
        }
    }
}
