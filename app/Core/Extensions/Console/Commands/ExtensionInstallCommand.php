<?php

namespace App\Core\Extensions\Console\Commands;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Console\Command;

class ExtensionInstallCommand extends Command
{
    protected $signature = 'extension:install {identifier : Extension id (vendor/package)}';

    protected $description = 'Install a trusted Composer-backed MGV extension (migrations + registry)';

    public function handle(ExtensionManagerContract $extensions): int
    {
        try {
            $record = $extensions->install((string) $this->argument('identifier'));
        } catch (ExtensionException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Installed [{$record->identifier}] v{$record->version} ({$record->status->value}).");

        return self::SUCCESS;
    }
}
