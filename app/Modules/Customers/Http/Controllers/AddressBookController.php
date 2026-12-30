<?php

namespace App\Modules\Customers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Contracts\CustomerAddressBookContract;
use App\Modules\Customers\Exceptions\CustomerException;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Customers\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressBookController extends Controller
{
    use RendersCustomerTheme;

    public function __construct(
        private readonly CustomerAddressBookContract $addresses,
    ) {}

    public function index(Request $request): View
    {
        $customer = $request->user('customer');

        return $this->themeView('pages.account.addresses', [
            'customer' => $customer,
            'addresses' => $this->addresses->forCustomer($customer),
            'seo' => [
                'title' => 'Address book',
                'canonical' => route('customer.addresses.index'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $validated = $this->validated($request);

        $this->addresses->create($customer, $validated);

        return redirect()->route('customer.addresses.index')->with('status', 'Address saved.');
    }

    public function update(Request $request, CustomerAddress $address): RedirectResponse
    {
        $customer = $request->user('customer');
        $this->abortUnlessOwned($customer->id, $address);

        $validated = $this->validated($request);
        $this->addresses->update($customer, $address, $validated);

        return redirect()->route('customer.addresses.index')->with('status', 'Address updated.');
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $customer = $request->user('customer');
        $this->abortUnlessOwned($customer->id, $address);

        try {
            $this->addresses->delete($customer, $address);
        } catch (CustomerException $exception) {
            return back()->withErrors(['address' => $exception->getMessage()]);
        }

        return redirect()->route('customer.addresses.index')->with('status', 'Address removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:30'],
            'country_code' => ['required', 'string', 'size:2'],
            'is_default_billing' => ['sometimes', 'boolean'],
            'is_default_shipping' => ['sometimes', 'boolean'],
        ]);

        $validated['is_default_billing'] = $request->boolean('is_default_billing');
        $validated['is_default_shipping'] = $request->boolean('is_default_shipping');
        $validated['country_code'] = strtoupper($validated['country_code']);

        return $validated;
    }

    private function abortUnlessOwned(int|string $customerId, CustomerAddress $address): void
    {
        abort_unless((int) $address->customer_id === (int) $customerId, 404);
    }
}
