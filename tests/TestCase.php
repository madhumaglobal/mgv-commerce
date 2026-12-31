<?php

namespace Tests;

use App\Core\Install\EnvWriter;
use App\Core\Install\InstallationLock;
use App\Core\Install\Installer;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Most feature tests assume the application is already installed.
     * Installer-focused tests should set this to false.
     */
    protected bool $withInstallationLock = true;

    protected ?string $testingLockPath = null;

    protected ?string $testingEnvPath = null;

    protected ?string $testingInstallationPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->testingLockPath = storage_path('framework/testing/mgv-lock-'.uniqid('', true).'.lock');
        $this->testingEnvPath = storage_path('framework/testing/mgv-env-'.uniqid('', true));
        $this->testingInstallationPath = storage_path('framework/testing/mgv-installation-'.uniqid('', true).'.json');

        if (! is_dir(dirname($this->testingLockPath))) {
            mkdir(dirname($this->testingLockPath), 0755, true);
        }

        copy(base_path('.env.example'), $this->testingEnvPath);

        config([
            'mgv.install.lock_path' => $this->testingLockPath,
            'mgone.installation_store_path' => $this->testingInstallationPath,
        ]);

        $this->app->forgetInstance(InstallationLock::class);
        $this->app->forgetInstance(Installer::class);
        $this->app->forgetInstance(EnvWriter::class);

        $this->app->singleton(InstallationLock::class, fn () => new InstallationLock($this->testingLockPath));
        $this->app->singleton(EnvWriter::class, fn () => new EnvWriter($this->testingEnvPath));

        if ($this->withInstallationLock) {
            $this->app->make(InstallationLock::class)->create(['testing' => true]);
        }
    }

    protected function tearDown(): void
    {
        if (is_string($this->testingLockPath) && file_exists($this->testingLockPath)) {
            @unlink($this->testingLockPath);
        }

        if (is_string($this->testingEnvPath) && file_exists($this->testingEnvPath)) {
            @unlink($this->testingEnvPath);
        }

        if (is_string($this->testingInstallationPath) && file_exists($this->testingInstallationPath)) {
            @unlink($this->testingInstallationPath);
        }

        parent::tearDown();
    }
}
