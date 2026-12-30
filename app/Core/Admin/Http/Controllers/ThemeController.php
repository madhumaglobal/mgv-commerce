<?php

namespace App\Core\Admin\Http\Controllers;

use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Http\Controllers\Controller;
use App\Services\MgOne\MarketplaceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ThemeController extends Controller
{
    public function __construct(
        private readonly ThemeManagerContract $themes,
        private readonly MarketplaceClient $marketplace,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('themes.view'), 403);

        $discovered = $this->themes->discover()->map(function ($manifest) {
            $validation = $this->themes->validate($manifest->id);

            return [
                'manifest' => $manifest,
                'validation' => $validation,
                'active' => $this->themes->isActive($manifest->id),
                'fallback' => $manifest->id === $this->themes->fallback(),
            ];
        })->values();

        return view('admin.themes.index', [
            'themes' => $discovered,
            'active' => $this->themes->active(),
            'fallback' => $this->themes->fallback(),
            'catalog' => $this->marketplace->tryThemes(),
            'storeBuyUrl' => $this->marketplace->storeUrl(),
            'breadcrumbs' => [
                ['label' => 'Themes'],
            ],
        ]);
    }

    public function activate(Request $request, string $theme): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('themes.manage'), 403);

        try {
            $this->themes->activate($theme);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.themes.index')
                ->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', "Theme [{$theme}] activated.");
    }

    public function deactivate(string $theme): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('themes.manage'), 403);

        try {
            $this->themes->deactivate($theme);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.themes.index')
                ->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', "Theme [{$theme}] deactivated. Fallback theme is now active.");
    }
}
