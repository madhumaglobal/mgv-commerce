<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\WeightUnit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WeightUnitService
{
    /** @var array<string, WeightUnit>|null */
    private ?array $byCode = null;

    /**
     * @return Collection<int, WeightUnit>
     */
    public function all(): Collection
    {
        return WeightUnit::query()->ordered()->get();
    }

    /**
     * Units a product can be sold in. The current unit stays listed even if it was turned off.
     *
     * @return Collection<int, WeightUnit>
     */
    public function selectable(?string $currentCode = null): Collection
    {
        return WeightUnit::query()
            ->where(function ($query) use ($currentCode) {
                $query->where('is_active', true);
                if (filled($currentCode)) {
                    $query->orWhere('code', $currentCode);
                }
            })
            ->ordered()
            ->get();
    }

    public function findByCode(?string $code): ?WeightUnit
    {
        if (! filled($code)) {
            return null;
        }

        $this->load();

        return $this->byCode[$code] ?? null;
    }

    public function resolveCode(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $needle = Str::lower(trim($value));
        $this->load();

        if (isset($this->byCode[$needle])) {
            return $needle;
        }

        foreach ($this->byCode as $unit) {
            if (Str::lower($unit->code) === $needle || Str::lower($unit->symbol) === $needle || Str::lower($unit->name) === $needle) {
                return $unit->code;
            }
        }

        return null;
    }

    public function symbol(?string $code): ?string
    {
        if (! filled($code)) {
            return null;
        }

        return Quantity::unit($this->findByCode($code)?->symbol ?? $code);
    }

    public function kgFactor(?string $code): ?string
    {
        $unit = $this->findByCode($code ?: 'kg');

        return $unit?->kg_factor !== null ? (string) $unit->kg_factor : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): WeightUnit
    {
        $code = $this->uniqueCode((string) ($data['code'] ?? $data['symbol'] ?? $data['name']));

        $unit = WeightUnit::query()->create([
            'code' => $code,
            'name' => Quantity::unit((string) $data['name']),
            'symbol' => Quantity::unit((string) $data['symbol']),
            'kg_factor' => $data['kg_factor'],
            'is_system' => false,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 50),
        ]);

        $this->byCode = null;

        return $unit;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WeightUnit $unit, array $data): WeightUnit
    {
        $unit->fill([
            'name' => Quantity::unit((string) ($data['name'] ?? $unit->name)),
            'symbol' => Quantity::unit((string) ($data['symbol'] ?? $unit->symbol)),
            'kg_factor' => $data['kg_factor'] ?? $unit->kg_factor,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $unit->is_active,
            'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : $unit->sort_order,
        ]);
        $unit->save();
        $this->byCode = null;

        return $unit;
    }

    public function delete(WeightUnit $unit): void
    {
        if ($unit->is_system) {
            throw ValidationException::withMessages([
                'unit' => 'Built-in units cannot be deleted. Turn the unit off instead.',
            ]);
        }

        if (Product::query()->where('weight_unit', $unit->code)->exists()) {
            throw ValidationException::withMessages([
                'unit' => 'This unit is used by a product. Change those products first.',
            ]);
        }

        $unit->delete();
        $this->byCode = null;
    }

    private function uniqueCode(string $source): string
    {
        $base = Str::slug($source) ?: 'unit';
        $code = Str::limit($base, 32, '');
        $suffix = 2;

        while (WeightUnit::query()->where('code', $code)->exists()) {
            $code = Str::limit($base, 28, '').'-'.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function load(): void
    {
        if ($this->byCode !== null) {
            return;
        }

        $this->byCode = WeightUnit::query()
            ->get()
            ->keyBy('code')
            ->all();
    }
}
