<?php

namespace App\Core\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user('web')->hasVerifiedEmail()
            ? redirect()->intended(route('admin.dashboard'))
            : view('admin.auth.verify-email');
    }
}
