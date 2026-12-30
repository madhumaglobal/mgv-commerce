<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductImageService
{
    /**
     * @param  list<UploadedFile>  $files
     */
    public function storeMany(Product $product, array $files, bool $setPrimaryIfEmpty = true): void
    {
        if ($files === []) {
            return;
        }

        DB::transaction(function () use ($product, $files, $setPrimaryIfEmpty) {
            $sort = (int) $product->images()->max('sort_order');
            $hasPrimary = $product->images()->where('is_primary', true)->exists();

            foreach ($files as $index => $file) {
                $this->assertSecureImage($file);

                $path = $file->store('products/'.$product->id, 'public');
                $isPrimary = $setPrimaryIfEmpty && ! $hasPrimary && $index === 0;

                $product->images()->create([
                    'path' => $path,
                    'disk' => 'public',
                    'alt' => $product->name,
                    'is_primary' => $isPrimary,
                    'sort_order' => ++$sort,
                ]);

                if ($isPrimary) {
                    $hasPrimary = true;
                }
            }
        });
    }

    public function delete(Product $product, string $imageId): void
    {
        /** @var ProductImage $image */
        $image = $product->images()->whereKey($imageId)->firstOrFail();

        DB::transaction(function () use ($product, $image) {
            $wasPrimary = $image->is_primary;
            Storage::disk($image->disk)->delete($image->path);
            $image->delete();

            if ($wasPrimary) {
                $next = $product->images()->orderBy('sort_order')->first();
                $next?->update(['is_primary' => true]);
            }
        });
    }

    public function setPrimary(Product $product, string $imageId): void
    {
        DB::transaction(function () use ($product, $imageId) {
            $image = $product->images()->whereKey($imageId)->firstOrFail();
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    private function assertSecureImage(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['images' => 'One or more images failed to upload.']);
        }

        $mime = (string) $file->getMimeType();
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages(['images' => 'Images must be JPEG, PNG, WebP, or GIF.']);
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['images' => 'Each image must be 5MB or smaller.']);
        }
    }
}
