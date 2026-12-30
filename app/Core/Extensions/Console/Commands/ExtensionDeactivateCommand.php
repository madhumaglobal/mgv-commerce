<?php

namespace App\Core\Extensions\Console\Commands;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Console\Command;

class ExtensionDeactivateCommand extends Command
{
    protected $signature = 'extension:deactivate {identifier : Extension id (vendor/package)}';

    protected $description = 'Deactivate an active MGV extension';

    public function handle(ExtensionManagerContract $extensions): int
    {
        try {
            $record = $extensions->deactivate((string) $this->argument('identifier'));
        } catch (ExtensionException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Deactivated [{$record->identifier}].");

        return self::SUCCESS;
    }
}
