<?php

namespace App\Core\Console\Commands;

use App\Core\Upgrade\UpgradeException;
use App\Core\Upgrade\UpgradeManager;
use Illuminate\Console\Command;

class UpgradeCommand extends Command
{
    protected $signature = 'mgv:upgrade
                            {--dry-run : Validate and report pending work without applying changes}
                            {--force : Run without interactive confirmation}
                            {--no-maintenance : Skip Laravel maintenance mode}';

    protected $description = 'Upgrade an installed MGV Commerce instance (migrations + version lock)';

    public function handle(UpgradeManager $upgrades): int
    {
        try {
            $status = $upgrades->validate();
        } catch (UpgradeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $status['installed']) {
            $this->error('MGV Commerce is not installed. Run the installer before upgrading.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Installed version: %s | Package version: %s',
            $status['installed_version'] ?? 'unknown',
            $status['package_version']
        ));

        foreach ($status['checks'] as $check) {
            $this->line(sprintf(
                '[%s] %s — %s',
                $check['passed'] ? 'OK' : 'FAIL',
                $check['name'],
                $check['message']
            ));
        }

        if ($status['pending_migrations'] !== []) {
            $this->newLine();
            $this->warn('Pending migrations ('.count($status['pending_migrations']).'):');
            foreach ($status['pending_migrations'] as $migration) {
                $this->line(' - '.$migration);
            }
        } else {
            $this->info('No pending migrations.');
        }

        if (! $status['passed']) {
            $this->error('Upgrade validation failed. Fix the FAIL checks above, then retry.');

            return self::FAILURE;
        }

        if (! $status['needs_upgrade'] && ! $this->option('dry-run')) {
            $this->info('Nothing to upgrade.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $result = $upgrades->run(dryRun: true, useMaintenance: false);
            $this->info('Dry-run complete. Log: '.$result['log_path']);

            return $status['passed'] ? self::SUCCESS : self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Create a backup before continuing, then run the upgrade now?', true)) {
            $this->warn('Upgrade cancelled.');

            return self::SUCCESS;
        }

        try {
            $result = $upgrades->run(
                dryRun: false,
                useMaintenance: ! $this->option('no-maintenance'),
            );
        } catch (UpgradeException $exception) {
            $this->error($exception->getMessage());
            $this->error('See '.$upgrades->logPath().' and restore from backup if the site is unhealthy.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Upgrade complete: %s → %s',
            $result['from_version'] ?? 'unknown',
            $result['to_version']
        ));
        $this->line('Log: '.$result['log_path']);

        return self::SUCCESS;
    }
}
