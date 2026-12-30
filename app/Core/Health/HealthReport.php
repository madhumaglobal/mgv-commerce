<?php

namespace App\Core\Health;

final class HealthReport
{
    /**
     * @param  list<HealthCheckResult>  $results
     */
    public function __construct(
        public readonly string $status,
        public readonly array $results,
        public readonly array $application = [],
    ) {}

    public function healthy(): bool
    {
        return $this->status === 'ok';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'application' => $this->application,
            'checks' => array_map(
                static fn (HealthCheckResult $result): array => $result->toArray(),
                $this->results
            ),
        ];
    }
}
