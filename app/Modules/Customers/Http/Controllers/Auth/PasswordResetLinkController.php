<?php

namespace App\Modules\Customers\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    use RendersCustomerTheme;

    public function create(): View
    {
        return $this->themeView('pages.account.forgot-password', [
            'seo' => [
                'title' => 'Forgot password',
                'canonical' => route('customer.password.request'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = CustomerContactNormalizer::email($request->string('email')->toString());

        $status = Password::broker('customers')->sendResetLink([
            'email' => $email,
        ]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
