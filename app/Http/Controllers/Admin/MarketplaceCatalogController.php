<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MarketplaceException;
use App\Http\Controllers\Controller;
use App\Services\MgOne\MarketplacePackageInstaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceCatalogController extends Controller
{
    public function installApp(Request $request, string $slug, MarketplacePackageInstaller $installer): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('extensions.manage'), 403);

        $validated = $request->validate([
            'license_key' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $identifier = $installer->installApp($slug, $validated['license_key'] ?? null);
        } catch (MarketplaceException $exception) {
            return redirect()
                ->route('admin.extensions.index')
                ->withErrors(['extension' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.extensions.index')
            ->with('status', "Marketplace App [{$identifier}] installed.");
    }

    public function installTheme(Request $request, string $slug, MarketplacePackageInstaller $installer): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('themes.manage'), 403);

        $validated = $request->validate([
            'license_key' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $theme = $installer->installTheme($slug, $validated['license_key'] ?? null);
        } catch (MarketplaceException $exception) {
            return redirect()
                ->route('admin.themes.index')
                ->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', "Marketplace theme [{$theme}] installed.");
    }
}
