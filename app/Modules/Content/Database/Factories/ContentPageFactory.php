<?php

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Models\ContentPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContentPage>
 */
class ContentPageFactory extends Factory
{
    protected $model = ContentPage::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'seo_title' => null,
            'seo_description' => null,
            'is_published' => false,
            'is_system' => false,
            'sort_order' => 0,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function system(string $slug, string $title): static
    {
        return $this->state(fn () => [
            'slug' => $slug,
            'title' => $title,
            'is_system' => true,
            'is_published' => true,
            'published_at' => now(),
        ]);
    }
}
