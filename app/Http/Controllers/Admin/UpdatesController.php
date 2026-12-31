<?php

namespace App\Http\Controllers\Admin;

use App\Core\Version\ApplicationVersion;
use App\Http\Controllers\Controller;
use App\Services\MgOne\InstallationReport;
use App\Services\MgOne\UpdateCheck;
use App\Services\MgOne\VendorOfferCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UpdatesController extends Controller
{
    public function __construct(
        private readonly UpdateCheck $updates,
        private readonly InstallationReport $installations,
        private readonly ApplicationVersion $version,
        private readonly VendorOfferCatalog $offers,
    ) {}

    public function index(): View
    {
        $availableUpdate = $this->updates->available();
        $installedVersion = $this->version->current();

        return view('admin.updates.index', [
            'installedVersion' => $installedVersion,
            'availableUpdate' => $availableUpdate,
            'productUrl' => $this->offers->vendor()['product_url'],
            'breadcrumbs' => [
                ['label' => 'Updates'],
            ],
        ]);
    }

    public function check(): RedirectResponse
    {
        $this->updates->forget();
        $this->installations->forget();
        $this->updates->available();
        $this->installations->report();

        return redirect()
            ->route('admin.updates.index')
            ->with('status', 'Checked for a new release.');
    }
}
