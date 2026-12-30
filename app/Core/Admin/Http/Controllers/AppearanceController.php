<?php

namespace App\Core\Admin\Http\Controllers;

use App\Core\Admin\Http\Requests\UpdateAppearanceRequest;
use App\Core\Themes\Concerns\RendersTheme;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Core\Themes\StoreAppearance;
use App\Http\Controllers\Controller;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppearanceController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StoreSettingsContract $settings,
        private readonly StorefrontContentContract $content,
    ) {}

    public function edit(ThemeManagerContract $themes): View
    {
        $this->authorizeManagement();

        $appearance = $this->settings->current()->appearance;
        $previous = session()->getOldInput();

        return view('admin.themes.appearance', [
            'appearance' => $previous !== [] ? StoreAppearance::fromInput($previous) : $appearance,
            'presets' => StoreAppearance::presets(),
            'pages' => $this->content->footerPages()->reject(fn ($page): bool => $page->slug === 'contact'),
            'usesCustomTheme' => $themes->active() !== 'default',
            'breadcrumbs' => [
                ['label' => 'Themes', 'url' => route('admin.themes.index')],
                ['label' => 'Appearance'],
            ],
        ]);
    }

    public function update(UpdateAppearanceRequest $request): RedirectResponse
    {
        $this->settings->update(['appearance_settings' => $request->appearance()]);

        return redirect()->route('admin.themes.appearance')->with('status', 'Appearance saved.');
    }

    public function reset(): RedirectResponse
    {
        $this->authorizeManagement();

        $this->settings->update(['appearance_settings' => null]);

        return redirect()->route('admin.themes.appearance')->with('status', 'Appearance reset to the default design.');
    }

    /**
     * Render the homepage with unsaved settings. Invalid values fall back to defaults while the admin is typing.
     */
    public function preview(Request $request): View
    {
        $this->authorizeManagement();

        $appearance = StoreAppearance::fromInput($request->all());

        if ($request->input('preview_mode') === 'dark') {
            $appearance['color_mode'] = 'dark';
        }

        return $this->themeView('pages.home', [
            'sections' => $this->content->homepageSections(),
            'appearance' => $appearance,
            'appearancePreview' => true,
        ]);
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth('web')->user()?->can('themes.manage'), 403);
    }
}
