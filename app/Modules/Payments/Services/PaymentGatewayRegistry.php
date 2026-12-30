<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Exceptions\PaymentGatewayNotFoundException;
use Illuminate\Support\Collection;

class PaymentGatewayRegistry implements PaymentGatewayRegistryContract
{
    /** @var array<string, PaymentGatewayInterface> */
    private array $gateways = [];

    public function register(PaymentGatewayInterface $gateway): void
    {
        $identifier = $gateway->identifier();

        if ($identifier === '') {
            throw new \InvalidArgumentException('Payment gateway identifier cannot be empty.');
        }

        if (isset($this->gateways[$identifier])) {
            throw new \InvalidArgumentException("Payment gateway [{$identifier}] is already registered.");
        }

        $this->gateways[$identifier] = $gateway;
    }

    public function has(string $identifier): bool
    {
        return isset($this->gateways[$identifier]);
    }

    public function get(string $identifier): PaymentGatewayInterface
    {
        if (! $this->has($identifier)) {
            throw PaymentGatewayNotFoundException::forIdentifier($identifier);
        }

        return $this->gateways[$identifier];
    }

    public function all(): Collection
    {
        return collect($this->gateways);
    }

    public function enabled(): Collection
    {
        return $this->all()->filter(
            fn (PaymentGatewayInterface $gateway) => $gateway->status() === GatewayStatus::Available
        );
    }
}
