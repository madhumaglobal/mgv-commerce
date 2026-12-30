<?php

namespace App\Core\Extensions\Console\Commands;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Models\InstalledExtension;
use Illuminate\Console\Command;

class ExtensionListCommand extends Command
{
    protected $signature = 'extension:list';

    protected $description = 'List discovered MGV Commerce extensions';

    public function handle(ExtensionManagerContract $extensions): int
    {
        $rows = $extensions->discover()->map(function ($manifest) use ($extensions) {
            $record = InstalledExtension::query()->where('identifier', $manifest->id)->first();
            $validation = $extensions->validate($manifest->id);

            return [
                $manifest->id,
                $manifest->type->value,
                $manifest->version,
                $record?->status->value ?? 'discovered',
                $validation->compatible ? 'yes' : 'no',
                $validation->trusted ? 'yes' : 'no',
            ];
        })->values()->all();

        $this->table(['ID', 'Type', 'Version', 'Status', 'Compatible', 'Trusted'], $rows);

        return self::SUCCESS;
    }
}
