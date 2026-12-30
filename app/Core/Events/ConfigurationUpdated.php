<?php

namespace App\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConfigurationUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $key,
        public readonly mixed $value,
    ) {}
}
