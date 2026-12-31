<?php

namespace App\Providers;

use App\Core\Media\PublicUploads;
use App\Core\Themes\StoreAppearance;
use App\Core\Upgrade\ReleaseUpdater;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Services\MgOne\InstallationReport;
use App\Services\MgOne\UpdateCheck;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(UpdateCheck::class);
        $this->app->scoped(InstallationReport::class);
        $this->app->scoped(ReleaseUpdater::class);
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        PublicUploads::ensure(! $this->app->runningUnitTests());

        View::composer('errors.layout', function ($view): void {
            $store = null;

            if ($view->getData()['branded'] ?? false) {
                try {
                    $store = app(StoreSettingsContract::class)->current();
                } catch (\Throwable) {
                    // Error pages must still render before installation finishes.
                }
            }

            $appearance = ($store?->appearance ?? []) ?: StoreAppearance::defaults();

            $logo = $store?->logoPath ? PublicUploads::url($store->logoPath) : null;

            $view->with([
                'errorStore' => $store?->name ?? config('mgv.store.name', config('app.name')),
                'errorLogo' => $logo ?? StoreAppearance::defaultLogoUrl($appearance['colors']['light']['background']),
                'errorDarkLogo' => $logo ?? StoreAppearance::defaultLogoUrl($appearance['colors']['dark']['background']),
                'errorShowStoreName' => $appearance['show_store_name'],
                'errorFavicon' => $store?->faviconPath ? PublicUploads::url($store->faviconPath) : asset(config('mgv.store.default_favicon')),
                'errorMode' => $store ? $appearance['color_mode'] : 'device',
                'errorCss' => StoreAppearance::css($appearance),
            ]);
        });

        PasswordRule::defaults(function () {
            return PasswordRule::min(12)
                ->mixedCase()
                ->numbers();
        });
    }
}
