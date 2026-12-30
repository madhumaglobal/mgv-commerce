<?php

namespace App\Modules\Tax\Data;

final class TaxBreakdown
{
    /**
     * @param  list<TaxLineResult>  $lines
     */
    public function __construct(
        public readonly string $total,
        public readonly array $lines,
        public readonly bool $pricesIncludeTax,
        public readonly string $label,
        public readonly bool $enabled,
    ) {}

    /**
     * Immutable snapshot suitable for persisting on orders.
     *
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return [
            'total' => $this->total,
            'label' => $this->label,
            'enabled' => $this->enabled,
            'prices_include_tax' => $this->pricesIncludeTax,
            'lines' => array_map(fn (TaxLineResult $line) => $line->toArray(), $this->lines),
            'calculated_at' => now()->toIso8601String(),
        ];
    }
}
