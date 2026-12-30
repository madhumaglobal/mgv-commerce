<?php

namespace App\Modules\Reports\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class ReportPeriod
{
    public const GRANULARITY_DAY = 'day';

    public const GRANULARITY_WEEK = 'week';

    public const GRANULARITY_MONTH = 'month';

    public function __construct(
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
        public readonly string $granularity = self::GRANULARITY_DAY,
    ) {
        if ($this->from->greaterThan($this->to)) {
            throw new InvalidArgumentException('Report period start must be before end.');
        }

        if (! in_array($this->granularity, [self::GRANULARITY_DAY, self::GRANULARITY_WEEK, self::GRANULARITY_MONTH], true)) {
            throw new InvalidArgumentException('Invalid report granularity.');
        }
    }

    /**
     * @param  array{from?: string|null, to?: string|null, granularity?: string|null}  $input
     */
    public static function fromRequest(array $input, int $defaultDays = 30): self
    {
        $to = filled($input['to'] ?? null)
            ? Carbon::parse((string) $input['to'])->endOfDay()
            : now()->endOfDay();

        $from = filled($input['from'] ?? null)
            ? Carbon::parse((string) $input['from'])->startOfDay()
            : $to->copy()->subDays($defaultDays - 1)->startOfDay();

        $granularity = (string) ($input['granularity'] ?? self::GRANULARITY_DAY);

        return new self($from, $to, $granularity);
    }

    /**
     * @return array{from: string, to: string, granularity: string}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'granularity' => $this->granularity,
        ];
    }
}
