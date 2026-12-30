<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MgOne\ProductProLicense;
use App\Services\MgOne\VendorOfferCatalog;
use App\Services\MgOne\VendorSupportAccount;
use Illuminate\View\View;

class ServicesController extends Controller
{
    public function __construct(
        protected VendorOfferCatalog $offers,
        protected VendorSupportAccount $account,
        protected ProductProLicense $license,
    ) {}

    public function index(): View
    {
        return view('admin.services.index', [
            'vendor' => $this->offers->vendor(),
            'plans' => $this->offers->planRequests(),
            'services' => $this->offers->services(),
            'isPro' => $this->license->isPro(),
            'signedIn' => $this->account->isConnected(),
        ]);
    }
}
