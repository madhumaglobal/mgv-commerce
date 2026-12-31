<?php

namespace App\Modules\Catalog\Models;

use App\Core\Media\PublicUploads;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasUlids;

    protected $fillable = [
        'product_id',
        'product_variant_id',
        'path',
        'disk',
        'alt',
        'is_primary',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function url(): string
    {
        if ($this->disk === 'public') {
            return (string) PublicUploads::url($this->path);
        }

        return Storage::disk($this->disk)->url($this->path);
    }
}
