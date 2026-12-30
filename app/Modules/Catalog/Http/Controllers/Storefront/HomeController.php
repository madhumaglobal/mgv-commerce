<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Controllers\Storefront\Concerns\RendersTheme;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StorefrontContentContract $content,
    ) {}

    public function __invoke(): View
    {
        $storeSeo = null;

        try {
            $storeSeo = app(StoreSettingsContract::class)->current()->seo;
        } catch (\Throwable) {
            //
        }

        return $this->themeView('pages.home', [
            'sections' => $this->content->homepageSections(),
            'seo' => [
                'title' => $storeSeo['meta_title'] ?? null,
                'description' => $storeSeo['meta_description'] ?? null,
                'canonical' => route('storefront.home'),
            ],
        ]);
    }
}
