<?php

namespace App\Core\Health;

final class HealthCheckResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $name,
        public readonly string $status,
        public readonly string $message,
        public readonly array $meta = [],
    ) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function ok(string $name, string $message = 'OK', array $meta = []): self
    {
        return new self($name, 'ok', $message, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function failed(string $name, string $message, array $meta = []): self
    {
        return new self($name, 'failed', $message, $meta);
    }

    public function passed(): bool
    {
        return $this->status === 'ok';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'status' => $this->status,
            'message' => $this->message,
            'meta' => $this->meta,
        ];
    }
}
