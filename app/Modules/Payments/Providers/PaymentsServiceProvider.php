<?php

namespace App\Modules\Payments\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Contracts\RazorpayClientContract;
use App\Modules\Payments\Contracts\StripeClientContract;
use App\Modules\Payments\Gateways\CodPaymentGateway;
use App\Modules\Payments\Gateways\CounterPaymentGateway;
use App\Modules\Payments\Gateways\RazorpayPaymentGateway;
use App\Modules\Payments\Gateways\SimulatedCardGateway;
use App\Modules\Payments\Gateways\StripePaymentGateway;
use App\Modules\Payments\Gateways\TestPaymentGateway;
use App\Modules\Payments\Http\Controllers\WebhookController;
use App\Modules\Payments\Services\CodCollectionService;
use App\Modules\Payments\Services\PaymentGatewayRegistry;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use App\Modules\Payments\Services\PaymentHistoryRecorder;
use App\Modules\Payments\Services\PaymentOrchestrator;
use App\Modules\Payments\Services\PaymentProcessor;
use App\Modules\Payments\Services\RazorpayApiClient;
use App\Modules\Payments\Services\StripeApiClient;
use Illuminate\Support\Facades\Route;

class PaymentsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(PaymentGatewayRegistry::class, PaymentGatewayRegistry::class);
        $this->safeSingleton(PaymentGatewayRegistryContract::class, fn ($app) => $app->make(PaymentGatewayRegistry::class));

        $this->safeSingleton(PaymentGatewaySettingsService::class, PaymentGatewaySettingsService::class);
        $this->safeSingleton(PaymentHistoryRecorder::class, PaymentHistoryRecorder::class);

        $this->safeSingleton(RazorpayApiClient::class, RazorpayApiClient::class);
        $this->safeSingleton(RazorpayClientContract::class, fn ($app) => $app->make(RazorpayApiClient::class));

        $this->safeSingleton(StripeApiClient::class, StripeApiClient::class);
        $this->safeSingleton(StripeClientContract::class, fn ($app) => $app->make(StripeApiClient::class));

        $this->safeSingleton(CodPaymentGateway::class, CodPaymentGateway::class);
        $this->safeSingleton(CounterPaymentGateway::class, CounterPaymentGateway::class);
        $this->safeSingleton(SimulatedCardGateway::class, SimulatedCardGateway::class);
        $this->safeSingleton(TestPaymentGateway::class, TestPaymentGateway::class);
        $this->safeSingleton(RazorpayPaymentGateway::class, RazorpayPaymentGateway::class);
        $this->safeSingleton(StripePaymentGateway::class, StripePaymentGateway::class);

        $this->safeSingleton(PaymentProcessor::class, PaymentProcessor::class);
        $this->safeSingleton(PaymentProcessorContract::class, fn ($app) => $app->make(PaymentProcessor::class));

        $this->safeSingleton(CodCollectionService::class, CodCollectionService::class);

        $this->safeSingleton(PaymentOrchestrator::class, PaymentOrchestrator::class);
        $this->safeSingleton(PaymentOrchestratorContract::class, fn ($app) => $app->make(PaymentOrchestrator::class));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Payments/Database/Migrations'));

        $registry = $this->app->make(PaymentGatewayRegistryContract::class);
        $registry->register($this->app->make(CodPaymentGateway::class));
        $registry->register($this->app->make(CounterPaymentGateway::class));
        $registry->register($this->app->make(SimulatedCardGateway::class));
        $registry->register($this->app->make(RazorpayPaymentGateway::class));
        $registry->register($this->app->make(StripePaymentGateway::class));

        if ($this->app->environment(['local', 'testing'])) {
            $registry->register($this->app->make(TestPaymentGateway::class));
        }

        Route::middleware('api')
            ->post('/payments/webhooks/{gateway}', WebhookController::class)
            ->name('payments.webhooks');
    }
}
