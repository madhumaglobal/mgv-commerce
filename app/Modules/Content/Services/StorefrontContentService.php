<?php

namespace App\Modules\Content\Services;

use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Contracts\ContentPageRepositoryContract;
use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Content\Enums\HomepageSectionType;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Models\HomepageSection;
use App\Modules\Content\Support\SafeHtml;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StorefrontContentService implements StorefrontContentContract
{
    public function __construct(
        private readonly HomepageSectionRepositoryContract $sections,
        private readonly BannerRepositoryContract $banners,
        private readonly ContentPageRepositoryContract $pages,
    ) {}

    public function homepageSections(): array
    {
        $rendered = [];

        foreach ($this->sections->enabledOrdered() as $section) {
            $payload = $this->payloadFor($section);

            if ($payload === null) {
                continue;
            }

            $rendered[] = [
                'section' => $section,
                'payload' => $payload,
            ];
        }

        return $rendered;
    }

    public function findPublishedPage(string $slug): ContentPage
    {
        return $this->pages->findPublishedBySlug($slug);
    }

    public function footerPages(): Collection
    {
        return $this->pages->publishedOrdered();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function payloadFor(HomepageSection $section): ?array
    {
        $config = $section->resolvedConfig();
        $limit = max(1, min(24, (int) ($config['limit'] ?? 8)));

        return match ($section->type) {
            HomepageSectionType::HeroBanner => $this->heroPayload($config),
            HomepageSectionType::FeaturedCategories => [
                'title' => $config['title'] ?? $section->name,
                'categories' => Category::query()->active()->roots()->ordered()->limit($limit)->with(['children' => fn ($q) => $q->active()->ordered()])->get(),
            ],
            HomepageSectionType::FeaturedProducts => [
                'title' => $config['title'] ?? $section->name,
                'products' => Product::query()->published()->featured()->latest('published_at')->with(['primaryImage', 'defaultVariant', 'variants', 'brand'])->limit($limit)->get(),
            ],
            HomepageSectionType::LatestProducts => [
                'title' => $config['title'] ?? $section->name,
                'products' => Product::query()->published()->latest('published_at')->with(['primaryImage', 'defaultVariant', 'variants', 'brand'])->limit($limit)->get(),
            ],
            HomepageSectionType::BestSellers => [
                'title' => $config['title'] ?? $section->name,
                'products' => $this->bestSellers($limit),
            ],
            HomepageSectionType::PromotionalBanner => $this->promoPayload($config),
            HomepageSectionType::BrandShowcase => [
                'title' => $config['title'] ?? $section->name,
                'brands' => Brand::query()->active()->ordered()->limit($limit)->get(),
            ],
            HomepageSectionType::CustomText => [
                'title' => $config['title'] ?? $section->name,
                'body' => SafeHtml::sanitize($config['body'] ?? ''),
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function heroPayload(array $config): array
    {
        $banner = null;
        if (! empty($config['banner_id'])) {
            $banner = $this->banners->findLive((string) $config['banner_id']);
        }

        return [
            'heading' => $config['heading'] ?: $banner?->title,
            'subheading' => $config['subheading'] ?: $banner?->subtitle,
            'cta_label' => $config['cta_label'] ?: ($banner?->link_label ?: 'Shop products'),
            'cta_url' => $config['cta_url'] ?: ($banner?->link_url ?: '/products'),
            'banner' => $banner,
            'image_url' => $banner?->imageUrl(),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>|null
     */
    private function promoPayload(array $config): ?array
    {
        if (empty($config['banner_id'])) {
            return null;
        }

        $banner = $this->banners->findLive((string) $config['banner_id']);

        if (! $banner) {
            return null;
        }

        return [
            'title' => $config['title'] ?: $banner->title,
            'banner' => $banner,
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    private function bestSellers(int $limit): Collection
    {
        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'product_id')) {
            $ids = DB::table('order_items')
                ->select('product_id', DB::raw('SUM(quantity) as qty'))
                ->groupBy('product_id')
                ->orderByDesc('qty')
                ->limit($limit)
                ->pluck('product_id');

            if ($ids->isNotEmpty()) {
                return Product::query()
                    ->published()
                    ->whereIn('id', $ids)
                    ->with(['primaryImage', 'defaultVariant', 'variants', 'brand'])
                    ->get()
                    ->sortBy(fn (Product $product) => $ids->search($product->id))
                    ->values();
            }
        }

        return Product::query()
            ->published()
            ->featured()
            ->latest('published_at')
            ->with(['primaryImage', 'defaultVariant', 'variants', 'brand'])
            ->limit($limit)
            ->get();
    }
}
