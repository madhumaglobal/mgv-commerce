<?php

namespace App\Modules\Content\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Contracts\ContentPageRepositoryContract;
use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Content\Services\BannerService;
use App\Modules\Content\Services\ContentPageService;
use App\Modules\Content\Services\HomepageSectionService;
use App\Modules\Content\Services\StorefrontContentService;

class ContentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(ContentPageRepositoryContract::class, ContentPageService::class);
        $this->safeSingleton(ContentPageService::class, ContentPageService::class);
        $this->safeSingleton(BannerRepositoryContract::class, BannerService::class);
        $this->safeSingleton(BannerService::class, BannerService::class);
        $this->safeSingleton(HomepageSectionRepositoryContract::class, HomepageSectionService::class);
        $this->safeSingleton(HomepageSectionService::class, HomepageSectionService::class);
        $this->safeSingleton(StorefrontContentContract::class, StorefrontContentService::class);
        $this->safeSingleton(StorefrontContentService::class, StorefrontContentService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Content/Database/Migrations'));
    }
}
