<?php

namespace App\Modules\Content\Enums;

enum HomepageSectionType: string
{
    case HeroBanner = 'hero_banner';
    case FeaturedCategories = 'featured_categories';
    case FeaturedProducts = 'featured_products';
    case LatestProducts = 'latest_products';
    case BestSellers = 'best_sellers';
    case PromotionalBanner = 'promotional_banner';
    case BrandShowcase = 'brand_showcase';
    case CustomText = 'custom_text';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::HeroBanner => 'Hero banner',
            self::FeaturedCategories => 'Featured categories',
            self::FeaturedProducts => 'Featured products',
            self::LatestProducts => 'Latest products',
            self::BestSellers => 'Best sellers',
            self::PromotionalBanner => 'Promotional banner',
            self::BrandShowcase => 'Brand showcase',
            self::CustomText => 'Custom text section',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultConfig(): array
    {
        return match ($this) {
            self::HeroBanner => [
                'heading' => null,
                'subheading' => null,
                'cta_label' => 'Shop products',
                'cta_url' => '/products',
                'banner_id' => null,
            ],
            self::FeaturedCategories,
            self::FeaturedProducts,
            self::LatestProducts,
            self::BestSellers,
            self::BrandShowcase => [
                'title' => $this->label(),
                'limit' => 8,
            ],
            self::PromotionalBanner => [
                'banner_id' => null,
                'title' => null,
            ],
            self::CustomText => [
                'title' => 'About our store',
                'body' => '',
            ],
        };
    }
}
