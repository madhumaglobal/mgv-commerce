<?php

namespace Tests\Feature\Install;

use App\Core\Install\InstallationLock;
use App\Core\Upgrade\UpgradeManager;
use App\Core\Version\ApplicationVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Simulates a clean hosting environment: migrate from empty schema, lock install,
 * then run upgrade validation/apply. Uses the test sqlite :memory: DB.
 */
class CleanEnvironmentHostingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withInstallationLock = false;

    public function test_clean_migrate_install_lock_and_upgrade_cycle(): void
    {
        $this->assertFalse(app(InstallationLock::class)->installed());

        // RefreshDatabase already migrated; assert commerce tables exist as a clean install would.
        $this->assertTrue(Schema::hasTable('migrations'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('products'));
        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasTable('payments'));

        $version = app(ApplicationVersion::class)->current();
        $token = app(InstallationLock::class)->create([
            'method' => 'clean-environment-test',
            'version' => '0.9.0',
        ]);
        $this->assertNotSame('', $token);
        $this->assertTrue(app(InstallationLock::class)->installed());
        $this->assertSame('0.9.0', app(UpgradeManager::class)->installedVersion());

        $status = app(UpgradeManager::class)->validate();
        $this->assertTrue($status['installed']);
        $this->assertTrue($status['passed']);
        $this->assertTrue($status['needs_upgrade']);
        $this->assertSame($version, $status['package_version']);

        $log = storage_path('logs/mgv-clean-upgrade-'.uniqid('', true).'.log');
        config(['mgv.upgrade.log_path' => $log]);

        $dry = app(UpgradeManager::class)->run(dryRun: true, useMaintenance: false);
        $this->assertTrue($dry['dry_run']);
        $this->assertSame('0.9.0', app(UpgradeManager::class)->installedVersion());

        $result = app(UpgradeManager::class)->run(dryRun: false, useMaintenance: false);
        $this->assertFalse($result['dry_run']);
        $this->assertSame($version, $result['to_version']);
        $this->assertSame($version, app(UpgradeManager::class)->installedVersion());
        $this->assertTrue(File::exists($log));

        $this->artisan('mgv:health')->assertSuccessful();
        $this->artisan('mgv:version')->assertSuccessful();

        // Second upgrade with nothing pending should be a no-op success path via command.
        $this->artisan('mgv:upgrade', ['--force' => true, '--no-maintenance' => true])
            ->assertSuccessful();
    }

    public function test_artisan_migrate_status_succeeds_on_clean_schema(): void
    {
        $exit = Artisan::call('migrate:status');
        $this->assertSame(0, $exit);
        $this->assertNotSame('', Artisan::output());
    }
}
