<?php

namespace App\Core\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user('web')->hasVerifiedEmail()) {
            return redirect()->intended(route('admin.dashboard').'?verified=1');
        }

        $request->fulfill();

        return redirect()->intended(route('admin.dashboard').'?verified=1');
    }
}
