<?php

namespace App\Modules\Catalog\Models;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Database\Factories\WeightUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeightUnit extends Model
{
    /** @use HasFactory<WeightUnitFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'kg_factor',
        'is_system',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'kg_factor' => 'decimal:6',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): WeightUnitFactory
    {
        return WeightUnitFactory::new();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'weight_unit', 'code');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('kg_factor')->orderBy('sort_order')->orderBy('name');
    }

    public function displayName(): string
    {
        if ($this->code === 'kg' && strcasecmp($this->name, 'Kilogram') === 0) {
            return 'Kg';
        }

        return Quantity::unit((string) $this->name);
    }

    public function displaySymbol(): string
    {
        return Quantity::unit((string) $this->symbol);
    }

    public function dropdownLabel(): string
    {
        $name = $this->displayName();
        $symbol = $this->displaySymbol();

        if (strcasecmp($name, $symbol) === 0) {
            return $name;
        }

        return $name.' ('.$symbol.')';
    }
}
