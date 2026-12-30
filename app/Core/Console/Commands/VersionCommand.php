<?php

namespace App\Core\Console\Commands;

use App\Core\Install\InstallationLock;
use App\Core\Upgrade\UpgradeManager;
use App\Core\Version\ApplicationVersion;
use Illuminate\Console\Command;

class VersionCommand extends Command
{
    protected $signature = 'mgv:version';

    protected $description = 'Show MGV Commerce package and installed versions';

    public function handle(
        ApplicationVersion $version,
        InstallationLock $lock,
        UpgradeManager $upgrades,
    ): int {
        $this->table(['Key', 'Value'], [
            ['Application', $version->name()],
            ['Vendor', $version->vendor()],
            ['Package version (VERSION file)', $version->current()],
            ['Installed version (lock)', $upgrades->installedVersion() ?? ($lock->installed() ? 'unknown' : 'not installed')],
            ['Installed?', $lock->installed() ? 'yes' : 'no'],
            ['Pending migrations', (string) count($upgrades->pendingMigrations())],
        ]);

        return self::SUCCESS;
    }
}
