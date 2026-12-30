<?php

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Services\ContentPageService;
use Illuminate\Database\Seeder;

class ContentDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        app(HomepageSectionRepositoryContract::class)->ensureDefaults();

        $pages = [
            'about' => [
                'title' => 'About us',
                'body' => '<p>Tell customers about your store, what you offer and why they can trust you.</p>',
                'sort_order' => 0,
            ],
            'contact' => [
                'title' => 'Contact',
                'body' => '<p>Send us a message and our store team will get back to you.</p>',
                'sort_order' => 1,
            ],
            'privacy' => [
                'title' => 'Privacy policy',
                'body' => '<p>Describe how customer data is collected, used, and protected.</p>',
                'sort_order' => 2,
            ],
            'terms' => [
                'title' => 'Terms and conditions',
                'body' => '<p>Outline the terms that govern use of this store.</p>',
                'sort_order' => 3,
            ],
            'shipping' => [
                'title' => 'Shipping policy',
                'body' => '<p>Explain shipping methods, timelines, and costs.</p>',
                'sort_order' => 4,
            ],
            'returns' => [
                'title' => 'Return and refund policy',
                'body' => '<p>Describe eligibility, windows, and refund handling for returns.</p>',
                'sort_order' => 5,
            ],
        ];

        foreach ($pages as $slug => $data) {
            ContentPage::query()->updateOrCreate(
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

        // Ensure reserved slug list stays aligned with service constant.
        foreach (ContentPageService::SYSTEM_SLUGS as $slug) {
            ContentPage::query()->where('slug', $slug)->update(['is_system' => true]);
        }
    }
}
