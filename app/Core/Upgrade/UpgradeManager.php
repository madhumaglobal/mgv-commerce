<?php

namespace App\Core\Upgrade;

use App\Core\Install\InstallationLock;
use App\Core\Install\PermissionsChecker;
use App\Core\Install\RequirementsChecker;
use App\Core\Logging\ActivityLogger;
use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class UpgradeManager
{
    public function __construct(
        private readonly InstallationLock $lock,
        private readonly ApplicationVersion $version,
        private readonly RequirementsChecker $requirements,
        private readonly PermissionsChecker $permissions,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return array{
     *     installed: bool,
     *     installed_version: string|null,
     *     package_version: string,
     *     needs_upgrade: bool,
     *     pending_migrations: list<string>,
     *     checks: list<array{name: string, passed: bool, message: string}>,
     *     passed: bool
     * }
     */
    public function validate(): array
    {
        $checks = [];
        $installed = $this->lock->installed();

        $checks[] = [
            'name' => 'installation_lock',
            'passed' => $installed,
            'message' => $installed ? 'Installation lock present.' : 'Not installed.',
        ];

        $req = $this->requirements->check();
        $checks[] = [
            'name' => 'php_requirements',
            'passed' => (bool) $req['passed'],
            'message' => $req['passed'] ? 'PHP requirements satisfied.' : 'PHP requirements failed.',
        ];

        $perms = $this->permissions->check();
        $checks[] = [
            'name' => 'writable_paths',
            'passed' => (bool) $perms['passed'],
            'message' => $perms['passed'] ? 'Required paths are writable.' : 'One or more paths are not writable.',
        ];

        $dbOk = false;
        $dbMessage = 'Database connection failed.';
        try {
            DB::connection()->getPdo();
            $dbOk = Schema::hasTable('migrations');
            $dbMessage = $dbOk ? 'Database reachable; migrations table present.' : 'Database reachable but migrations table missing.';
        } catch (Throwable $exception) {
            $dbMessage = $exception->getMessage();
        }

        $checks[] = [
            'name' => 'database',
            'passed' => $dbOk,
            'message' => $dbMessage,
        ];

        $packageVersion = $this->version->current();
        $installedVersion = $this->installedVersion();
        $pending = $this->pendingMigrations();

        $needsUpgrade = $installed && (
            $pending !== []
            || ($installedVersion !== null && version_compare($this->normalize($installedVersion), $this->normalize($packageVersion), '<'))
        );

        $passed = $installed && collect($checks)->every(fn (array $check) => $check['passed']);

        return [
            'installed' => $installed,
            'installed_version' => $installedVersion,
            'package_version' => $packageVersion,
            'needs_upgrade' => $needsUpgrade,
            'pending_migrations' => $pending,
            'checks' => $checks,
            'passed' => $passed,
        ];
    }

    /**
     * @return array{
     *     dry_run: bool,
     *     from_version: string|null,
     *     to_version: string,
     *     migrations_ran: bool,
     *     pending_before: list<string>,
     *     log_path: string
     * }
     */
    public function run(bool $dryRun = false, bool $useMaintenance = true): array
    {
        $status = $this->validate();

        if (! $status['installed']) {
            throw UpgradeException::notInstalled();
        }

        if (! $status['passed']) {
            $failed = collect($status['checks'])->first(fn (array $check) => ! $check['passed']);
            throw UpgradeException::validationFailed($failed['message'] ?? 'Unknown validation error.');
        }

        $from = $status['installed_version'];
        $to = $status['package_version'];
        $pending = $status['pending_migrations'];
        $logPath = $this->logPath();

        $this->writeLog($logPath, sprintf(
            '[%s] Upgrade %s → %s (dry_run=%s, pending=%d)',
            now()->toIso8601String(),
            $from ?? 'unknown',
            $to,
            $dryRun ? 'yes' : 'no',
            count($pending)
        ));

        if ($dryRun) {
            $this->writeLog($logPath, 'Dry-run complete; no changes applied.');

            return [
                'dry_run' => true,
                'from_version' => $from,
                'to_version' => $to,
                'migrations_ran' => false,
                'pending_before' => $pending,
                'log_path' => $logPath,
            ];
        }

        $maintenanceEnabled = false;

        try {
            if ($useMaintenance) {
                Artisan::call('down', [
                    '--retry' => 60,
                    '--secret' => 'mgv-upgrade-'.substr(hash('sha256', (string) config('app.key')), 0, 16),
                    '--render' => 'errors::503',
                ]);
                $maintenanceEnabled = true;
                $this->writeLog($logPath, 'Maintenance mode enabled.');
            }

            $exit = Artisan::call('migrate', ['--force' => true]);
            if ($exit !== 0) {
                throw UpgradeException::failed('migrate exited with code '.$exit);
            }
            $this->writeLog($logPath, 'Migrations completed.'."\n".Artisan::output());

            $this->lock->updateMeta([
                'version' => $to,
                'upgraded_at' => now()->toIso8601String(),
                'previous_version' => $from,
            ]);
            $this->writeLog($logPath, 'Installation lock version updated to '.$to);

            $this->activity->log('upgrade.completed', [
                'from' => $from,
                'to' => $to,
                'pending_migrations' => count($pending),
            ], 'MGV Commerce upgrade completed');

            return [
                'dry_run' => false,
                'from_version' => $from,
                'to_version' => $to,
                'migrations_ran' => true,
                'pending_before' => $pending,
                'log_path' => $logPath,
            ];
        } catch (Throwable $exception) {
            $this->writeLog($logPath, 'ERROR: '.$exception->getMessage());
            $this->activity->log('upgrade.failed', [
                'from' => $from,
                'to' => $to,
                'error' => $exception->getMessage(),
            ], 'MGV Commerce upgrade failed');

            throw UpgradeException::failed($exception->getMessage(), $exception);
        } finally {
            if ($maintenanceEnabled) {
                try {
                    Artisan::call('up');
                    $this->writeLog($logPath, 'Maintenance mode disabled.');
                } catch (Throwable $exception) {
                    $this->writeLog($logPath, 'WARNING: failed to disable maintenance mode: '.$exception->getMessage());
                }
            }
        }
    }

    public function installedVersion(): ?string
    {
        $payload = $this->lock->read();
        $version = $payload['version'] ?? null;

        return is_string($version) && $version !== '' ? $version : null;
    }

    /**
     * @return list<string>
     */
    public function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            if (! $migrator->repositoryExists()) {
                return [];
            }

            $paths = array_values(array_unique(array_filter([
                database_path('migrations'),
                ...$migrator->paths(),
            ])));

            $files = $migrator->getMigrationFiles($paths);
            $ran = $migrator->getRepository()->getRan();

            return array_values(array_diff(array_keys($files), $ran));
        } catch (Throwable) {
            return [];
        }
    }

    public function logPath(): string
    {
        return (string) config('mgv.upgrade.log_path', storage_path('logs/mgv-upgrade.log'));
    }

    private function writeLog(string $path, string $message): void
    {
        $directory = dirname($path);
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::append($path, $message.PHP_EOL);
    }

    private function normalize(string $version): string
    {
        return ltrim(trim($version), 'v');
    }
}
