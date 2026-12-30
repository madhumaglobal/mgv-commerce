<?php

namespace App\Modules\Catalog\Models;

use App\Core\Support\Quantity;
use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Database\Factories\ProductFactory;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Enums\SoldBy;
use App\Modules\Catalog\Services\WeightUnitService;
use App\Modules\Categories\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'sold_by',
        'weight_unit',
        'status',
        'sku',
        'barcode',
        'short_description',
        'description',
        'brand_id',
        'tax_class',
        'weight',
        'length',
        'width',
        'height',
        'is_featured',
        'seo_title',
        'seo_description',
        'published_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'sold_by' => SoldBy::class,
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'weight' => 'decimal:4',
            'length' => 'decimal:4',
            'width' => 'decimal:4',
            'height' => 'decimal:4',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('sku');
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ProductVariant::class)->where('is_default', true);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'product_attribute')
            ->withPivot(['used_for_variations', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_products', 'product_id', 'related_product_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published);
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->where('status', '!=', ProductStatus::Archived);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function soldByWeight(): bool
    {
        return $this->sold_by === SoldBy::Weight;
    }

    public function quantityUnit(): ?string
    {
        if (! $this->soldByWeight()) {
            return null;
        }

        return app(WeightUnitService::class)
            ->symbol($this->weight_unit ?: 'kg');
    }

    public function isSimple(): bool
    {
        return $this->type === ProductType::Simple;
    }

    public function isVariable(): bool
    {
        return $this->type === ProductType::Variable;
    }

    public function hasOrderHistory(): bool
    {
        if (! Schema::hasTable('order_items')) {
            return false;
        }

        $variantIds = $this->variants()->pluck('id');

        if ($variantIds->isEmpty()) {
            return false;
        }

        return DB::table('order_items')
            ->where(function ($query) use ($variantIds) {
                if (Schema::hasColumn('order_items', 'product_variant_id')) {
                    $query->whereIn('product_variant_id', $variantIds);
                }

                if (Schema::hasColumn('order_items', 'product_id')) {
                    $query->orWhere('product_id', $this->id);
                }
            })
            ->exists();
    }

    public function displayPrice(): ?string
    {
        return $this->displayVariant()?->effectivePrice();
    }

    public function displayVariant(): ?ProductVariant
    {
        $variant = $this->relationLoaded('defaultVariant')
            ? $this->defaultVariant
            : $this->defaultVariant()->first();

        return $variant ?? $this->variants->first();
    }

    /**
     * Readable specifications from non-variation attributes and optional dimensions.
     *
     * @return array<string, string>
     */
    public function specifications(bool $includeDimensions = true): array
    {
        $specifications = [];

        $this->attributeValues
            ->filter(fn (ProductAttributeValue $value): bool => (bool) $value->attribute?->is_active)
            ->groupBy('attribute_id')
            ->each(function ($values) use (&$specifications): void {
                $labels = $values->map(fn (ProductAttributeValue $value): ?string => match (true) {
                    $value->attributeValue !== null => $value->attributeValue->label,
                    filled($value->value_text) => (string) $value->value_text,
                    $value->value_number !== null => Quantity::format($value->value_number, true),
                    $value->value_boolean !== null => $value->value_boolean ? 'Yes' : 'No',
                    default => null,
                })->filter();

                if ($labels->isNotEmpty()) {
                    $specifications[$values->first()->attribute->name] = $labels->implode(', ');
                }
            });

        if ($includeDimensions) {
            foreach (['weight' => 'Weight', 'length' => 'Length', 'width' => 'Width', 'height' => 'Height'] as $column => $label) {
                $amount = $this->getAttribute($column);

                if ($amount !== null && Quantity::isPositive((string) $amount)) {
                    $specifications[$label] ??= Quantity::format((string) $amount, true);
                }
            }
        }

        return $specifications;
    }
}
