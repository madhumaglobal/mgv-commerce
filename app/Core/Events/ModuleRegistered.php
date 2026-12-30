<?php

namespace App\Core\Events;

use App\Core\Modules\ModuleDefinition;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModuleRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ModuleDefinition $module,
    ) {}
}
