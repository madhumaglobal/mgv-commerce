<?php

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Enums\HomepageSectionType;
use App\Modules\Content\Models\HomepageSection;
use App\Modules\Content\Support\SafeHtml;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HomepageSectionService implements HomepageSectionRepositoryContract
{
    public function allOrdered(): Collection
    {
        $this->ensureDefaults();

        return HomepageSection::query()->ordered()->get();
    }

    public function enabledOrdered(): Collection
    {
        $this->ensureDefaults();

        return HomepageSection::query()->enabled()->ordered()->get();
    }

    public function ensureDefaults(): void
    {
        foreach (HomepageSectionType::cases() as $index => $type) {
            HomepageSection::query()->firstOrCreate(
                ['type' => $type->value],
                [
                    'name' => $type->label(),
                    'is_enabled' => in_array($type, [
                        HomepageSectionType::HeroBanner,
                        HomepageSectionType::FeaturedProducts,
                        HomepageSectionType::LatestProducts,
                        HomepageSectionType::FeaturedCategories,
                    ], true),
                    'sort_order' => $index,
                    'config' => $type->defaultConfig(),
                ]
            );
        }
    }

    public function update(HomepageSection $section, array $attributes): HomepageSection
    {
        return DB::transaction(function () use ($section, $attributes) {
            $config = array_replace($section->type->defaultConfig(), (array) ($attributes['config'] ?? []));

            if ($section->type === HomepageSectionType::CustomText) {
                $config['body'] = SafeHtml::sanitize($config['body'] ?? null);
            }

            if (isset($config['limit'])) {
                $config['limit'] = max(1, min(24, (int) $config['limit']));
            }

            if (array_key_exists('banner_id', $config) && blank($config['banner_id'])) {
                $config['banner_id'] = null;
            }

            $section->fill([
                'name' => $attributes['name'] ?? $section->name,
                'is_enabled' => (bool) ($attributes['is_enabled'] ?? $section->is_enabled),
                'sort_order' => (int) ($attributes['sort_order'] ?? $section->sort_order),
                'config' => $config,
            ]);
            $section->save();

            return $section->fresh();
        });
    }

    public function reorder(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                HomepageSection::query()->whereKey($id)->update(['sort_order' => $index]);
            }
        });
    }
}
