<?php

namespace Mgv\SamplePayment;

use App\Extensions\ExtensionServiceProvider;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;

class SamplePaymentServiceProvider extends ExtensionServiceProvider
{
    public function extensionId(): string
    {
        return 'mgv/sample-payment';
    }

    public function register(): void
    {
        $configPath = dirname(__DIR__).'/config/sample-payment.php';

        if (is_file($configPath)) {
            /** @var array<string, mixed> $config */
            $config = require $configPath;
            $this->mergeExtensionConfig($config);
        }

        $this->safeSingleton(OfflineInvoiceGateway::class, OfflineInvoiceGateway::class);
    }

    public function boot(): void
    {
        if (! $this->extensionIsActive()) {
            return;
        }

        $settings = $this->app->make(PaymentGatewaySettingsService::class);

        if (! $settings->isEnabled(OfflineInvoiceGateway::IDENTIFIER)) {
            $settings->update(OfflineInvoiceGateway::IDENTIFIER, ['is_enabled' => true]);
        }

        $this->app->make(PaymentGatewayRegistryContract::class)
            ->register($this->app->make(OfflineInvoiceGateway::class));
    }
}
