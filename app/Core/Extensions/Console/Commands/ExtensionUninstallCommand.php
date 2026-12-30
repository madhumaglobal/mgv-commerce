<?php

namespace App\Core\Extensions\Console\Commands;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Console\Command;

class ExtensionUninstallCommand extends Command
{
    protected $signature = 'extension:uninstall {identifier : Extension id (vendor/package)} {--force : Skip confirmation}';

    protected $description = 'Uninstall an MGV extension (deactivate, roll back extension migrations, remove registry row)';

    public function handle(ExtensionManagerContract $extensions): int
    {
        $identifier = (string) $this->argument('identifier');

        if (! $this->option('force') && ! $this->confirm("Uninstall [{$identifier}]? This rolls back extension migrations.")) {
            return self::SUCCESS;
        }

        try {
            $extensions->uninstall($identifier);
        } catch (ExtensionException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Uninstalled [{$identifier}]. Remove the Composer package separately if desired.");

        return self::SUCCESS;
    }
}
