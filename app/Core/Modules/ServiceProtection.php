<?php

namespace App\Core\Modules;

use App\Core\Exceptions\CoreServiceOverrideException;

class ServiceProtection
{
    /** @var array<string, true> */
    private array $protected = [];

    public function protect(string $abstract): void
    {
        $this->protected[$abstract] = true;
    }

    /**
     * @param  iterable<string>  $abstracts
     */
    public function protectMany(iterable $abstracts): void
    {
        foreach ($abstracts as $abstract) {
            $this->protect($abstract);
        }
    }

    public function isProtected(string $abstract): bool
    {
        return isset($this->protected[$abstract]);
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->protected);
    }

    public function assertCanBind(string $abstract): void
    {
        if ($this->isProtected($abstract)) {
            throw CoreServiceOverrideException::forAbstract($abstract);
        }
    }
}
