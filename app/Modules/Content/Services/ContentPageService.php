<?php

namespace App\Modules\Content\Services;

use App\Core\Support\UniqueSlugGenerator;
use App\Modules\Content\Contracts\ContentPageRepositoryContract;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Support\SafeHtml;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContentPageService implements ContentPageRepositoryContract
{
    /**
     * @var list<string>
     */
    public const SYSTEM_SLUGS = [
        'about',
        'contact',
        'privacy',
        'terms',
        'shipping',
        'returns',
    ];

    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $this->ensureSystemPages();

        return ContentPage::query()
            ->when($search, function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function publishedOrdered(): Collection
    {
        $this->ensureSystemPages();

        return ContentPage::query()->published()->ordered()->get();
    }

    public function findPublishedBySlug(string $slug): ContentPage
    {
        $this->ensureSystemPages();

        return ContentPage::query()->published()->where('slug', $slug)->firstOrFail();
    }

    public function ensureSystemPages(): void
    {
        $defaults = [
            'about' => ['title' => 'About us', 'body' => '<p>Tell customers about your store, what you offer and why they can trust you.</p>', 'sort_order' => 0],
            'contact' => ['title' => 'Contact', 'body' => '<p>Send us a message and our store team will get back to you.</p>', 'sort_order' => 1],
            'privacy' => ['title' => 'Privacy policy', 'body' => '<p>Describe how customer data is collected, used, and protected.</p>', 'sort_order' => 2],
            'terms' => ['title' => 'Terms and conditions', 'body' => '<p>Outline the terms that govern use of this store.</p>', 'sort_order' => 3],
            'shipping' => ['title' => 'Shipping policy', 'body' => '<p>Explain shipping methods, timelines, and costs.</p>', 'sort_order' => 4],
            'returns' => ['title' => 'Return and refund policy', 'body' => '<p>Describe eligibility, windows, and refund handling for returns.</p>', 'sort_order' => 5],
        ];

        $existing = ContentPage::query()->whereIn('slug', array_keys($defaults))->pluck('slug')->all();

        foreach (array_diff_key($defaults, array_flip($existing)) as $slug => $data) {
            ContentPage::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $data['title'],
                    'body' => $data['body'],
                    'seo_title' => $data['title'],
                    'seo_description' => strip_tags($data['body']),
                    'is_published' => true,
                    'is_system' => true,
                    'sort_order' => $data['sort_order'],
                    'published_at' => now(),
                ]
            );
        }
    }

    public function create(array $attributes): ContentPage
    {
        return DB::transaction(function () use ($attributes) {
            $attributes = $this->normalize($attributes);

            if (($attributes['is_system'] ?? false) === true) {
                throw new InvalidArgumentException('System pages cannot be created through the admin form.');
            }

            if (in_array($attributes['slug'], self::SYSTEM_SLUGS, true)) {
                throw new InvalidArgumentException('That slug is reserved for a system page.');
            }

            return ContentPage::query()->create($attributes);
        });
    }

    public function update(ContentPage $page, array $attributes): ContentPage
    {
        return DB::transaction(function () use ($page, $attributes) {
            $attributes = $this->normalize($attributes, $page);

            if ($page->is_system) {
                unset($attributes['slug'], $attributes['is_system']);
            } elseif (in_array(($attributes['slug'] ?? ''), self::SYSTEM_SLUGS, true)) {
                throw new InvalidArgumentException('That slug is reserved for a system page.');
            }

            $page->fill($attributes);
            $page->save();

            return $page->fresh();
        });
    }

    public function delete(ContentPage $page): void
    {
        if ($page->is_system) {
            throw new InvalidArgumentException('System pages cannot be deleted.');
        }

        $page->delete();
    }

    public function reorder(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                ContentPage::query()->whereKey($id)->update(['sort_order' => $index]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalize(array $attributes, ?ContentPage $page = null): array
    {
        $attributes['body'] = SafeHtml::sanitize($attributes['body'] ?? null);
        $attributes['is_published'] = (bool) ($attributes['is_published'] ?? false);
        $attributes['sort_order'] = (int) ($attributes['sort_order'] ?? $page?->sort_order ?? 0);
        $attributes['slug'] = $this->slugs->generate(
            ContentPage::class,
            $attributes['slug'] ?? $attributes['title'] ?? 'page',
            $page?->id
        );

        if ($attributes['is_published']) {
            $attributes['published_at'] = $page?->published_at ?? now();
        } else {
            $attributes['published_at'] = null;
        }

        unset($attributes['is_system']);

        return $attributes;
    }
}
