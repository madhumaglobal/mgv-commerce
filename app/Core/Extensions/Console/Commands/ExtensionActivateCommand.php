<?php

namespace App\Core\Extensions\Console\Commands;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Console\Command;

class ExtensionActivateCommand extends Command
{
    protected $signature = 'extension:activate {identifier : Extension id (vendor/package)}';

    protected $description = 'Activate an installed MGV extension';

    public function handle(ExtensionManagerContract $extensions): int
    {
        try {
            $record = $extensions->activate((string) $this->argument('identifier'));
        } catch (ExtensionException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Activated [{$record->identifier}].");

        return self::SUCCESS;
    }
}
