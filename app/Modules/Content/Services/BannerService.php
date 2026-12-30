<?php

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Models\Banner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BannerService implements BannerRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Banner::query()
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('title', 'like', $term);
                });
            })
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function publishedOptions(): Collection
    {
        return Banner::query()->currentlyActive()->ordered()->get();
    }

    public function findLive(string $id): ?Banner
    {
        $banner = Banner::query()->find($id);

        return ($banner && $banner->isLive()) ? $banner : null;
    }

    public function create(array $attributes): Banner
    {
        return DB::transaction(function () use ($attributes) {
            return Banner::query()->create($this->normalize($attributes));
        });
    }

    public function update(Banner $banner, array $attributes): Banner
    {
        return DB::transaction(function () use ($banner, $attributes) {
            $banner->fill($this->normalize($attributes, $banner));
            $banner->save();

            return $banner->fresh();
        });
    }

    public function delete(Banner $banner): void
    {
        $this->deleteImage($banner->image_path);
        $banner->delete();
    }

    public function reorder(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                Banner::query()->whereKey($id)->update(['sort_order' => $index]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalize(array $attributes, ?Banner $banner = null): array
    {
        if (! empty($attributes['remove_image'])) {
            $this->deleteImage($banner?->image_path);
            $attributes['image_path'] = null;
        }
        unset($attributes['remove_image']);

        if (isset($attributes['image']) && $attributes['image']) {
            $this->deleteImage($banner?->image_path);
            $attributes['image_path'] = $attributes['image']->store('content/banners', 'public');
        }
        unset($attributes['image']);

        $attributes['is_published'] = (bool) ($attributes['is_published'] ?? false);
        $attributes['sort_order'] = (int) ($attributes['sort_order'] ?? $banner?->sort_order ?? 0);
        $attributes['link_url'] = $this->sanitizeUrl($attributes['link_url'] ?? null);

        return $attributes;
    }

    private function sanitizeUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
