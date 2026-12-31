<?php

namespace Tests\Feature\Core;

use App\Core\Configuration\StoreConfiguration;
use App\Core\Health\HealthCheckManager;
use App\Core\Logging\ActivityLogger;
use App\Core\Models\ActivityLog;
use App\Core\Modules\ModuleRegistry;
use App\Core\Version\ApplicationVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_is_branded_as_mgv_commerce(): void
    {
        $version = $this->app->make(ApplicationVersion::class);

        $this->assertSame('MGV Commerce', config('app.name'));
        $this->assertSame('MGV Commerce', $version->name());
        $this->assertSame('Madhuma Global Ventures Pvt. Ltd.', $version->vendor());
        $this->assertSame('0.6.0', $version->current());
        $this->assertSame('0.6.0', trim((string) file_get_contents(base_path('VERSION'))));
    }

    public function test_store_configuration_is_centralized(): void
    {
        $store = $this->app->make(StoreConfiguration::class);

        $this->assertSame('MGV Store', $store->name());
        $this->assertSame('USD', $store->currency());

        $store->set('name', 'Demo Merchant');

        $this->assertSame('Demo Merchant', $store->name());
        $this->assertSame('Demo Merchant', config('mgv.store.name'));
    }

    public function test_module_service_providers_are_registered_for_enabled_modules(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        foreach ($registry->enabled() as $module) {
            $this->assertTrue(
                class_exists($module->provider),
                "Provider missing for [{$module->identifier}]"
            );
            $this->assertContains(
                $module->provider,
                array_keys($this->app->getLoadedProviders()),
                "Provider not loaded for [{$module->identifier}]"
            );
        }
    }

    public function test_health_endpoint_returns_ok_payload(): void
    {
        $response = $this->getJson('/mgv/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('application.name', 'MGV Commerce')
            ->assertJsonStructure([
                'status',
                'application' => ['name', 'version', 'vendor'],
                'checks',
            ]);
    }

    public function test_health_manager_passes_core_checks(): void
    {
        $report = $this->app->make(HealthCheckManager::class)->run();

        $this->assertTrue($report->healthy());
        $this->assertNotEmpty($report->results);
    }

    public function test_activity_logger_persists_to_database(): void
    {
        $this->app->make(ActivityLogger::class)->log('foundation.tested', [
            'suite' => 'feature',
        ], 'Foundation activity log smoke test');

        $this->assertDatabaseHas('mgv_activity_logs', [
            'action' => 'foundation.tested',
        ]);

        $log = ActivityLog::query()->where('action', 'foundation.tested')->first();

        $this->assertNotNull($log);
        $this->assertSame('feature', $log->context['suite']);
    }
}
