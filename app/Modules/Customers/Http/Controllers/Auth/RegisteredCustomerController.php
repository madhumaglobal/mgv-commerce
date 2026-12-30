<?php

namespace App\Modules\Customers\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Services\CustomerAccountPolicy;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Customers\Support\UniqueCustomerPhone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredCustomerController extends Controller
{
    use RendersCustomerTheme;

    public function __construct(
        private readonly CustomerAccountPolicy $policy,
    ) {}

    public function create(): View
    {
        abort_unless($this->policy->registrationEnabled(), 404);

        return $this->themeView('pages.account.register', [
            'seo' => [
                'title' => 'Register',
                'canonical' => route('customer.register'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->policy->registrationEnabled(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = CustomerContactNormalizer::email($validated['email']);
        if (Customer::withTrashed()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        $customer = Customer::query()->create([
            'name' => CustomerContactNormalizer::name($validated['name']),
            'email' => $email,
            'phone' => CustomerContactNormalizer::phone($validated['phone'] ?? null),
            'password' => $validated['password'],
            'is_active' => true,
            'email_verified_at' => $this->policy->requiresEmailVerification() ? null : now(),
        ]);

        event(new Registered($customer));

        Auth::guard('customer')->login($customer);
        app(CartManagerContract::class)->mergeGuestCartIntoCustomer($request, $customer);
        $request->session()->regenerate();

        if ($this->policy->requiresEmailVerification() && ! $customer->hasVerifiedEmail()) {
            return redirect()->route('customer.verification.notice');
        }

        return redirect()->intended(route('customer.dashboard'));
    }
}
