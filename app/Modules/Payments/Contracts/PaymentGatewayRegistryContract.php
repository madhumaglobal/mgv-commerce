<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Exceptions\PaymentGatewayNotFoundException;
use Illuminate\Support\Collection;

interface PaymentGatewayRegistryContract
{
    public function register(PaymentGatewayInterface $gateway): void;

    public function has(string $identifier): bool;

    /**
     * @throws PaymentGatewayNotFoundException
     */
    public function get(string $identifier): PaymentGatewayInterface;

    /**
     * @return Collection<string, PaymentGatewayInterface>
     */
    public function all(): Collection;

    /**
     * Enabled and usable gateways only.
     *
     * @return Collection<string, PaymentGatewayInterface>
     */
    public function enabled(): Collection;
}
