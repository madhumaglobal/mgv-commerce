<?php

namespace Tests\Feature\Upgrade;

use App\Core\Install\InstallationLock;
use App\Core\Upgrade\UpgradeManager;
use App\Core\Version\ApplicationVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UpgradeCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_version_command_shows_package_and_lock_versions(): void
    {
        $lock = app(InstallationLock::class);
        $lock->updateMeta([
            'version' => '0.9.0',
        ]);

        $this->artisan('mgv:version')
            ->assertSuccessful()
            ->expectsOutputToContain(app(ApplicationVersion::class)->current())
            ->expectsOutputToContain('0.9.0');
    }

    public function test_upgrade_dry_run_does_not_change_lock_version(): void
    {
        $lock = app(InstallationLock::class);
        $lock->updateMeta(['version' => '0.9.0']);

        $log = storage_path('logs/mgv-upgrade-test-'.uniqid('', true).'.log');
        config(['mgv.upgrade.log_path' => $log]);

        $this->artisan('mgv:upgrade', ['--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame('0.9.0', app(UpgradeManager::class)->installedVersion());
        $this->assertTrue(File::exists($log));
        $this->assertStringContainsString('Dry-run', File::get($log));
    }

    public function test_upgrade_updates_lock_to_package_version(): void
    {
        $lock = app(InstallationLock::class);
        $lock->updateMeta(['version' => '0.9.0']);

        $log = storage_path('logs/mgv-upgrade-test-'.uniqid('', true).'.log');
        config(['mgv.upgrade.log_path' => $log]);

        $package = app(ApplicationVersion::class)->current();

        $this->artisan('mgv:upgrade', [
            '--force' => true,
            '--no-maintenance' => true,
        ])->assertSuccessful();

        $this->assertSame($package, app(UpgradeManager::class)->installedVersion());
        $payload = $lock->read();
        $this->assertSame('0.9.0', $payload['previous_version'] ?? null);
        $this->assertNotEmpty($payload['upgraded_at'] ?? null);
        $this->assertStringContainsString('Installation lock version updated to '.$package, File::get($log));
    }

    public function test_upgrade_fails_when_not_installed(): void
    {
        app(InstallationLock::class)->remove();

        $this->artisan('mgv:upgrade', ['--force' => true])
            ->assertFailed();
    }
}
