<?php

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Enums\HomepageSectionType;
use App\Modules\Content\Models\HomepageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomepageSection>
 */
class HomepageSectionFactory extends Factory
{
    protected $model = HomepageSection::class;

    public function definition(): array
    {
        $type = HomepageSectionType::CustomText;

        return [
            'type' => $type,
            'name' => $type->label(),
            'is_enabled' => true,
            'sort_order' => 0,
            'config' => $type->defaultConfig(),
        ];
    }

    public function type(HomepageSectionType $type): static
    {
        return $this->state(fn () => [
            'type' => $type,
            'name' => $type->label(),
            'config' => $type->defaultConfig(),
        ]);
    }
}
