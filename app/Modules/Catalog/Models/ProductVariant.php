<?php

namespace App\Modules\Catalog\Models;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'name',
        'regular_price',
        'sale_price',
        'online_price',
        'cost_price',
        'weight',
        'length',
        'width',
        'height',
        'stock_reference',
        'is_active',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:4',
            'sale_price' => 'decimal:4',
            'online_price' => 'decimal:4',
            'cost_price' => 'decimal:4',
            'weight' => 'decimal:4',
            'length' => 'decimal:4',
            'width' => 'decimal:4',
            'height' => 'decimal:4',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): ProductVariantFactory
    {
        return ProductVariantFactory::new();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function soldByWeight(): bool
    {
        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();

        return (bool) $product?->soldByWeight();
    }

    public function quantityUnit(): ?string
    {
        if (! $this->soldByWeight()) {
            return null;
        }

        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();

        return $product?->quantityUnit() ?? Quantity::unit('kg');
    }

    /**
     * Normalise a sellable quantity for this variant. Piece products reject fractions.
     */
    public function normalizedQuantity(string|int $quantity): string
    {
        $normalized = Quantity::of($quantity);

        if (! $this->soldByWeight() && ! Quantity::isWhole($normalized)) {
            throw new InvalidArgumentException('Quantity must be a whole number for this product.');
        }

        return $normalized;
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variant_attribute_values', 'product_variant_id', 'attribute_value_id')
            ->withPivot('attribute_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Price charged on the website and API: the online price when set, otherwise the shop price.
     */
    public function effectivePrice(): string
    {
        if ($this->soldByWeight()) {
            return $this->shopPrice();
        }

        if ($this->online_price !== null && config('mgv.store.online_pricing', true)) {
            return Money::of($this->online_price);
        }

        return $this->shopPrice();
    }

    /**
     * The regular price when the website charges less than it.
     */
    public function compareAtPrice(): ?string
    {
        if ($this->regular_price === null) {
            return null;
        }

        return Money::isLessThan($this->effectivePrice(), $this->regular_price) ? Money::of($this->regular_price) : null;
    }

    /**
     * SQL equivalent of effectivePrice() for filtering and sorting.
     */
    public static function effectivePriceSql(): string
    {
        $piece = config('mgv.store.online_pricing', true)
            ? 'COALESCE(product_variants.online_price, product_variants.sale_price, product_variants.regular_price)'
            : 'COALESCE(product_variants.sale_price, product_variants.regular_price)';

        return "CASE WHEN EXISTS (select 1 from products where products.id = product_variants.product_id and products.sold_by = 'weight') THEN product_variants.regular_price ELSE {$piece} END";
    }

    /**
     * Price charged at the counter: the sale price when it is a valid discount, otherwise the regular price.
     */
    public function shopPrice(): string
    {
        if ($this->soldByWeight()) {
            return Money::of($this->regular_price);
        }

        if ($this->sale_price !== null && Money::isGreaterThanOrEqual($this->sale_price, Money::zero())
            && Money::isLessThan($this->sale_price, $this->regular_price)) {
            return Money::of($this->sale_price);
        }

        return Money::of($this->regular_price);
    }
}
