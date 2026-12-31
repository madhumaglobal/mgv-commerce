<?php

namespace App\Core\Admin\Http\Controllers;

use App\Core\Admin\Http\Requests\UpdateStorefrontMenuRequest;
use App\Core\Themes\StorefrontMenu;
use App\Http\Controllers\Controller;
use App\Modules\Brands\Models\Brand;
use App\Modules\Categories\Models\Category;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StorefrontMenuController extends Controller
{
    public function __construct(
        private readonly StoreSettingsContract $settings,
        private readonly StorefrontContentContract $content,
    ) {}

    public function edit(Request $request): View
    {
        $this->authorizeManagement();

        $store = $this->settings->current();
        $location = $this->location($request->string('location')->toString());
        $menus = StorefrontMenu::normalize($store->storefrontMenus, $store->appearance);
        $pages = $this->content->footerPages()->keyBy('slug');
        $categories = Category::query()->active()->ordered()->get()->keyBy('slug');
        $brands = Brand::query()->active()->ordered()->get()->keyBy('slug');

        return view('admin.themes.menu', [
            'location' => $location,
            'locations' => StorefrontMenu::LOCATIONS,
            'items' => $menus[$location],
            'pages' => $pages,
            'categories' => $categories,
            'brands' => $brands,
            'hasCustomMenu' => $store->storefrontMenus !== null,
            'breadcrumbs' => [
                ['label' => 'Themes', 'url' => route('admin.themes.index')],
                ['label' => 'Website menu'],
            ],
        ]);
    }

    public function update(UpdateStorefrontMenuRequest $request): RedirectResponse
    {
        $store = $this->settings->current();
        $location = $request->location();

        if ($request->shouldReset()) {
            $this->settings->update(['storefront_menus' => null]);

            return redirect()
                ->route('admin.themes.menu', ['location' => $location])
                ->with('status', 'Website menu reset to the default links.');
        }

        $menus = StorefrontMenu::normalize($store->storefrontMenus, $store->appearance);
        $menus[$location] = $request->items();

        $this->settings->update(['storefront_menus' => $menus]);

        return redirect()
            ->route('admin.themes.menu', ['location' => $location])
            ->with('status', 'Website menu saved.');
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth('web')->user()?->can('themes.manage'), 403);
    }

    private function location(string $location): string
    {
        return array_key_exists($location, StorefrontMenu::LOCATIONS) ? $location : 'header';
    }
}
