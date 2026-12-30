<?php

namespace App\Core\Themes\Concerns;

use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Core\Themes\StoreAppearance;
use App\Core\Themes\StorefrontLayout;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;

trait RendersTheme
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function themeView(string $name, array $data = []): View
    {
        $store = null;

        try {
            $store = app(StoreSettingsContract::class)->current();
        } catch (\Throwable) {
            // Installer / missing store table.
        }

        /** @var ThemeManagerContract $themes */
        $themes = app(ThemeManagerContract::class);

        $appearance = $data['appearance'] ?? null;
        unset($data['appearance']);
        $appearance = $appearance ?? (($store?->appearance ?? []) ?: StoreAppearance::defaults());

        return $themes->view($name, array_merge(app(StorefrontLayout::class)->forPage($name, $store, $appearance, $data), [
            'store' => $store,
            'currencySymbol' => $store?->currencySymbol ?? config('mgv.store.currency_symbol', '$'),
            'onlineOrdering' => $store?->sellsOnline() ?? true,
            'customerLogin' => $store?->allowsCustomerLogin() ?? true,
            'customerRegistration' => $store?->allowsCustomerRegistration() ?? true,
            'storeName' => $store?->name ?? config('mgv.store.name', 'MGV Store'),
            'theme' => $themes->activeManifest(),
            'themeAssets' => $themes->viteEntries() ?: $themes->viteEntries($themes->fallback()),
            'mgvExtensionCss' => ViewFacade::shared('mgvExtensionCss', []),
            'mgvExtensionJs' => ViewFacade::shared('mgvExtensionJs', []),
        ], $data));
    }
}
