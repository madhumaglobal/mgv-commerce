<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MgOne\ProductProException;
use App\Services\MgOne\ProductProLicense;
use App\Services\MgOne\VendorOfferCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductLicenseController extends Controller
{
    public function __construct(
        protected ProductProLicense $license,
        protected VendorOfferCatalog $offers,
    ) {}

    public function index(): View
    {
        return view('admin.license.index', [
            'vendor' => $this->offers->vendor(),
            'isPro' => $this->license->isPro(),
            'prefix' => $this->license->prefix(),
            'expiresAt' => $this->license->expiresAt(),
        ]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'min:8', 'max:191'],
        ]);

        try {
            $this->license->activate($validated['license_key'], (string) config('app.url'));
        } catch (ProductProException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.license.index')->with('status', 'Pro is active on this site.');
    }

    public function remove(): RedirectResponse
    {
        $this->license->clear();

        return redirect()->route('admin.license.index')->with('status', 'The Pro license was removed from this site.');
    }
}
