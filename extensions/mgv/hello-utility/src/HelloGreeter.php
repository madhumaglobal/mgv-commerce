<?php

namespace Mgv\HelloUtility;

final class HelloGreeter
{
    public function __construct(private readonly string $greeting) {}

    public function greet(): string
    {
        return $this->greeting;
    }
}
