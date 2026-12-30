<?php

namespace App\Modules\Customers\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use RendersCustomerTheme;

    public function create(): View
    {
        return $this->themeView('pages.account.login', [
            'seo' => [
                'title' => 'Sign in',
                'canonical' => route('customer.login'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = CustomerContactNormalizer::email($credentials['email']);

        $this->ensureIsNotRateLimited($request, $credentials['email']);

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey($request, $credentials['email']), 60);

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($request, $credentials['email']));

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        if (! $customer->isActive()) {
            Auth::guard('customer')->logout();

            throw ValidationException::withMessages([
                'email' => 'This account has been deactivated.',
            ]);
        }

        app(CartManagerContract::class)->mergeGuestCartIntoCustomer($request, $customer);

        $request->session()->regenerate();
        $customer->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('customer.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login');
    }

    private function ensureIsNotRateLimited(Request $request, string $email): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request, $email), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request, $email));

        throw ValidationException::withMessages([
            'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(Request $request, string $email): string
    {
        return 'customer-login|'.$email.'|'.$request->ip();
    }
}
