<?php

namespace App\Modules\Promotions\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Contracts\CouponRedemptionContract;
use App\Modules\Promotions\Contracts\CouponReportContract;
use App\Modules\Promotions\Contracts\CouponRepositoryContract;
use App\Modules\Promotions\Services\CouponApplicator;
use App\Modules\Promotions\Services\CouponRedemptionService;
use App\Modules\Promotions\Services\CouponReportService;
use App\Modules\Promotions\Services\CouponService;

class PromotionsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(CouponApplicatorContract::class, CouponApplicator::class);
        $this->safeSingleton(CouponApplicator::class, CouponApplicator::class);
        $this->safeSingleton(CouponRedemptionContract::class, CouponRedemptionService::class);
        $this->safeSingleton(CouponRedemptionService::class, CouponRedemptionService::class);
        $this->safeSingleton(CouponRepositoryContract::class, CouponService::class);
        $this->safeSingleton(CouponService::class, CouponService::class);
        $this->safeSingleton(CouponReportContract::class, CouponReportService::class);
        $this->safeSingleton(CouponReportService::class, CouponReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Promotions/Database/Migrations'));
    }
}
