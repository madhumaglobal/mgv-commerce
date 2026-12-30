<?php

namespace App\Core\Admin\Http\Controllers;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Exceptions\ExtensionException;
use App\Core\Extensions\Models\InstalledExtension;
use App\Http\Controllers\Controller;
use App\Services\MgOne\MarketplaceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtensionController extends Controller
{
    public function __construct(
        private readonly ExtensionManagerContract $extensions,
        private readonly MarketplaceClient $marketplace,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('extensions.view'), 403);

        $items = $this->extensions->discover()->map(function ($manifest) {
            $record = InstalledExtension::query()->where('identifier', $manifest->id)->first();
            $validation = $this->extensions->validate($manifest->id);

            return [
                'manifest' => $manifest,
                'record' => $record,
                'validation' => $validation,
                'active' => $this->extensions->isActive($manifest->id),
                'installed' => $record?->isInstalled() ?? false,
            ];
        })->values();

        return view('admin.extensions.index', [
            'extensions' => $items,
            'catalog' => $this->marketplace->tryApps(),
            'storeBuyUrl' => $this->marketplace->storeUrl(),
            'breadcrumbs' => [
                ['label' => 'Extensions'],
            ],
        ]);
    }

    public function install(Request $request): RedirectResponse
    {
        return $this->runAction($request, fn (string $id) => $this->extensions->install($id), 'installed');
    }

    public function activate(Request $request): RedirectResponse
    {
        return $this->runAction($request, fn (string $id) => $this->extensions->activate($id), 'activated');
    }

    public function deactivate(Request $request): RedirectResponse
    {
        return $this->runAction($request, fn (string $id) => $this->extensions->deactivate($id), 'deactivated');
    }

    public function uninstall(Request $request): RedirectResponse
    {
        return $this->runAction($request, function (string $id): void {
            $this->extensions->uninstall($id);
        }, 'uninstalled');
    }

    /**
     * @param  callable(string): mixed  $action
     */
    private function runAction(Request $request, callable $action, string $verb): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('extensions.manage'), 403);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $identifier = $validated['identifier'];

        try {
            $action($identifier);
        } catch (ExtensionException $exception) {
            return redirect()
                ->route('admin.extensions.index')
                ->withErrors(['extension' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.extensions.index')
            ->with('status', "Extension [{$identifier}] {$verb}.");
    }
}
