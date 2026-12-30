<?php

namespace App\Modules\Customers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Contracts\CustomerRepositoryContract;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Customers\Support\UniqueCustomerPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use RendersCustomerTheme;

    public function edit(Request $request): View
    {
        return $this->themeView('pages.account.profile', [
            'customer' => $request->user('customer'),
            'seo' => [
                'title' => 'Profile',
                'canonical' => route('customer.profile.edit'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone($customer->id)],
        ]);

        $email = CustomerContactNormalizer::email($validated['email']);
        if (Customer::withTrashed()->where('email', $email)->where('id', '!=', $customer->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        $emailChanged = $email !== $customer->email;

        $customer->fill([
            'name' => CustomerContactNormalizer::name($validated['name']),
            'email' => $email,
            'phone' => CustomerContactNormalizer::phone($validated['phone'] ?? null),
        ]);

        if ($emailChanged) {
            $customer->email_verified_at = null;
        }

        $customer->save();

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user('customer')->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'Password updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password:customer'],
        ]);

        /** @var Customer $customer */
        $customer = $request->user('customer');

        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        app(CustomerRepositoryContract::class)->anonymize($customer);

        return redirect()->route('storefront.home')->with('status', 'Your account has been deleted.');
    }
}
