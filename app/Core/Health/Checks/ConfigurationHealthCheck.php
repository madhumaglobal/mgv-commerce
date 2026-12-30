<?php

namespace App\Core\Health\Checks;

use App\Core\Configuration\ConfigurationManager;
use App\Core\Configuration\StoreConfiguration;
use App\Core\Contracts\HealthCheck;
use App\Core\Health\HealthCheckResult;

class ConfigurationHealthCheck implements HealthCheck
{
    public function __construct(
        private readonly ConfigurationManager $configuration,
        private readonly StoreConfiguration $store,
    ) {}

    public function name(): string
    {
        return 'configuration';
    }

    public function check(): HealthCheckResult
    {
        $storeName = $this->store->name();
        $currency = $this->store->currency();

        if ($storeName === '' || $currency === '') {
            return HealthCheckResult::failed(
                $this->name(),
                'Store name and currency must be configured.'
            );
        }

        return HealthCheckResult::ok(
            $this->name(),
            'Configuration is available.',
            [
                'store' => $storeName,
                'currency' => $currency,
                'runtime_overrides' => count($this->configuration->runtimeOverrides(), COUNT_RECURSIVE),
            ]
        );
    }
}
