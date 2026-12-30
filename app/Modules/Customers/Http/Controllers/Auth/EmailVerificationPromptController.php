<?php

namespace App\Modules\Customers\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    use RendersCustomerTheme;

    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user('customer')->hasVerifiedEmail()
            ? redirect()->intended(route('customer.dashboard'))
            : $this->themeView('pages.account.verify-email', [
                'seo' => [
                    'title' => 'Verify email',
                    'canonical' => route('customer.verification.notice'),
                ],
            ]);
    }
}
