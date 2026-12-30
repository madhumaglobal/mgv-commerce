<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MgOne\ProBannerDismissal;
use Illuminate\Http\RedirectResponse;

class ProBannerController extends Controller
{
    public function dismiss(ProBannerDismissal $dismissal): RedirectResponse
    {
        return back(fallback: route('admin.dashboard'))->withCookie($dismissal->cookie());
    }
}
