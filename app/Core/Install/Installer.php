<?php

namespace App\Core\Install;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Configuration\StoreConfiguration;
use App\Core\Logging\ActivityLogger;
use App\Core\Version\ApplicationVersion;
use App\Models\User;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Services\MgOne\InstallationReport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Installer
{
    public function __construct(
        private readonly InstallationLock $lock,
        private readonly InstallationState $state,
        private readonly RequirementsChecker $requirements,
        private readonly ExtensionsChecker $extensions,
        private readonly PermissionsChecker $permissions,
        private readonly DatabaseConfigurator $database,
        private readonly EnvWriter $envWriter,
        private readonly StoreConfiguration $store,
        private readonly ApplicationVersion $version,
        private readonly ActivityLogger $activity,
        private readonly InstallationReport $installations,
    ) {}

    public function isInstalled(): bool
    {
        return $this->lock->installed();
    }

    public function assertNotInstalled(): void
    {
        if ($this->isInstalled()) {
            throw InstallException::alreadyInstalled();
        }
    }

    /**
     * @return array{passed: bool, checks: list<array<string, mixed>>}
     */
    public function serverRequirements(): array
    {
        return $this->requirements->check();
    }

    /**
     * @return array{passed: bool, checks: list<array<string, mixed>>}
     */
    public function extensionRequirements(): array
    {
        return $this->extensions->check();
    }

    /**
     * @return array{passed: bool, checks: list<array<string, mixed>>}
     */
    public function permissionRequirements(): array
    {
        return $this->permissions->check();
    }

    public function acceptWelcome(): void
    {
        $this->assertNotInstalled();
        $this->state->markCompleted(InstallSteps::WELCOME);
        $this->state->setStep(InstallSteps::REQUIREMENTS);
    }

    public function passRequirements(): void
    {
        $this->assertNotInstalled();
        $result = $this->requirements->check();

        if (! $result['passed']) {
            throw InstallException::requirementsFailed();
        }

        $this->state->markCompleted(InstallSteps::REQUIREMENTS);
        $this->state->setStep(InstallSteps::EXTENSIONS);
    }

    public function passExtensions(): void
    {
        $this->assertNotInstalled();
        $result = $this->extensions->check();

        if (! $result['passed']) {
            throw InstallException::requirementsFailed();
        }

        $this->state->markCompleted(InstallSteps::EXTENSIONS);
        $this->state->setStep(InstallSteps::PERMISSIONS);
    }

    public function passPermissions(): void
    {
        $this->assertNotInstalled();
        $result = $this->permissions->check();

        if (! $result['passed']) {
            throw InstallException::requirementsFailed();
        }

        $this->state->markCompleted(InstallSteps::PERMISSIONS);
        $this->state->setStep(InstallSteps::DATABASE);
    }

    /**
     * @param  array{connection: string, host?: string, port?: string, database: string, username?: string, password?: string}  $config
     */
    public function saveDatabaseConfig(array $config): void
    {
        $this->assertNotInstalled();

        // Keep credentials in encrypted session only until applied after a successful test.
        $this->state->put('database', [
            'connection' => $config['connection'],
            'host' => $config['host'] ?? '127.0.0.1',
            'port' => $config['port'] ?? '3306',
            'database' => $config['database'],
            'username' => $config['username'] ?? '',
            'password' => $config['password'] ?? '',
        ]);

        $this->state->markCompleted(InstallSteps::DATABASE);
        $this->state->setStep(InstallSteps::DATABASE_TEST);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testDatabaseConnection(): array
    {
        $this->assertNotInstalled();

        /** @var array<string, string>|null $config */
        $config = $this->state->get('database');

        if (! is_array($config) || ! isset($config['connection'], $config['database'])) {
            throw InstallException::stepNotReady(InstallSteps::DATABASE_TEST);
        }

        $result = $this->database->test($config);

        if ($result['ok']) {
            $this->database->apply($config);
            $this->state->put('database_tested', true);
            $this->state->markCompleted(InstallSteps::DATABASE_TEST);
            $this->state->setStep(InstallSteps::MIGRATE);
        }

        return $result;
    }

    public function runMigrations(): void
    {
        $this->assertNotInstalled();

        if (! $this->state->isCompleted(InstallSteps::DATABASE_TEST)) {
            throw InstallException::stepNotReady(InstallSteps::MIGRATE);
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            (new RolesAndPermissionsSeeder)->run();
        } catch (Throwable $exception) {
            throw InstallException::migrationFailed($exception->getMessage());
        }

        $this->state->markCompleted(InstallSteps::MIGRATE);
        $this->state->setStep(InstallSteps::STORE);
    }

    /**
     * @param  array{name: string, email: string, currency: string, locale: string, timezone: string, country: string}  $data
     */
    public function configureStore(array $data): void
    {
        $this->assertNotInstalled();

        $this->envWriter->set([
            'MGV_STORE_NAME' => $data['name'],
            'MGV_STORE_EMAIL' => $data['email'],
            'MGV_STORE_CURRENCY' => $data['currency'],
            'MGV_STORE_LOCALE' => $data['locale'],
            'MGV_STORE_TIMEZONE' => $data['timezone'],
            'MGV_STORE_COUNTRY' => $data['country'],
        ]);

        config([
            'mgv.store.name' => $data['name'],
            'mgv.store.email' => $data['email'],
            'mgv.store.currency' => $data['currency'],
            'mgv.store.locale' => $data['locale'],
            'mgv.store.timezone' => $data['timezone'],
            'mgv.store.country' => $data['country'],
        ]);

        $this->store->set('name', $data['name']);
        $this->store->set('email', $data['email']);
        $this->store->set('currency', $data['currency']);
        $this->store->set('locale', $data['locale']);
        $this->store->set('timezone', $data['timezone']);
        $this->store->set('country', $data['country']);

        if (Schema::hasTable('stores')) {
            app(StoreSettingsContract::class)->update([
                'name' => $data['name'],
                'contact_email' => $data['email'],
                'currency' => $data['currency'],
                'locale' => $data['locale'],
                'timezone' => $data['timezone'],
                'country' => $data['country'],
            ]);
        }

        $this->state->put('store', $data);
        $this->state->markCompleted(InstallSteps::STORE);
        $this->state->setStep(InstallSteps::ADMIN);
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createAdmin(array $data): void
    {
        $this->assertNotInstalled();

        if (! $this->state->isCompleted(InstallSteps::MIGRATE)) {
            throw InstallException::stepNotReady(InstallSteps::ADMIN);
        }

        $user = User::query()->updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => $data['password'], // hashed via User casts
                'is_active' => true,
            ]
        );

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('super_admin');

        $this->state->put('admin', [
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $this->state->markCompleted(InstallSteps::ADMIN);
        $this->state->setStep(InstallSteps::APPLICATION);
    }

    /**
     * @param  array{app_url: string, app_name?: string, debug?: bool}  $data
     */
    public function configureApplication(array $data): void
    {
        $this->assertNotInstalled();

        $appName = $data['app_name'] ?? 'MGV Commerce';
        $debug = (bool) ($data['debug'] ?? false);

        $this->envWriter->set([
            'APP_NAME' => $appName,
            'APP_URL' => $data['app_url'],
            'APP_DEBUG' => $debug ? 'true' : 'false',
            'APP_ENV' => 'production',
            'MGV_STORE_URL' => $data['app_url'],
            // Prefer durable file drivers that work on typical shared hosting.
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_SECURE_COOKIE' => str_starts_with(strtolower($data['app_url']), 'https://') ? 'true' : 'false',
        ]);

        if (empty(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
        }

        config([
            'app.name' => $appName,
            'app.url' => $data['app_url'],
            'app.debug' => $debug,
        ]);

        $this->state->put('application', [
            'app_name' => $appName,
            'app_url' => $data['app_url'],
            'debug' => $debug,
        ]);
        $this->state->markCompleted(InstallSteps::APPLICATION);
        $this->state->setStep(InstallSteps::COMPLETE);
    }

    /**
     * Finalize installation: write lock, clear sensitive session state.
     *
     * @return array{version: string, installed_at: string}
     */
    public function complete(): array
    {
        $this->assertNotInstalled();

        foreach ([
            InstallSteps::WELCOME,
            InstallSteps::REQUIREMENTS,
            InstallSteps::EXTENSIONS,
            InstallSteps::PERMISSIONS,
            InstallSteps::DATABASE,
            InstallSteps::DATABASE_TEST,
            InstallSteps::MIGRATE,
            InstallSteps::STORE,
            InstallSteps::ADMIN,
            InstallSteps::APPLICATION,
        ] as $step) {
            if (! $this->state->isCompleted($step)) {
                throw InstallException::stepNotReady($step);
            }
        }

        $token = $this->lock->create([
            'version' => $this->version->current(),
            'store' => $this->state->get('store.name'),
            'admin_email' => $this->state->get('admin.email'),
            'method' => 'web',
        ]);

        // Persist an irreversible marker that install finished; token itself is not stored in session.
        $this->envWriter->set([
            'MGV_INSTALLED' => 'true',
        ]);

        $this->activity->log('install.completed', [
            'version' => $this->version->current(),
            'store' => $this->state->get('store.name'),
        ], 'MGV Commerce installation completed');

        $summary = [
            'version' => $this->version->current(),
            'installed_at' => now()->toIso8601String(),
            'lock_issued' => true,
            // Deliberately do not return the raw lock token to the browser.
            'lock_fingerprint' => substr(hash('sha256', $token), 0, 12),
        ];

        $this->state->markCompleted(InstallSteps::COMPLETE);
        $this->state->clear();

        try {
            $this->installations->report();
        } catch (Throwable) {
            // Installation succeeds even if Madhuma Global cannot be reached.
        }

        return $summary;
    }
}
