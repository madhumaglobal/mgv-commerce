<?php

namespace App\Modules\Customers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Contracts\CustomerAddressBookContract;
use App\Modules\Customers\Http\Controllers\Concerns\RendersCustomerTheme;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use RendersCustomerTheme;

    public function __construct(
        private readonly CustomerAddressBookContract $addresses,
    ) {}

    public function __invoke(Request $request): View
    {
        $customer = $request->user('customer');
        $customer->loadMissing('groups');

        $recentOrders = Order::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $addresses = $this->addresses->forCustomer($customer);

        return $this->themeView('pages.account.dashboard', [
            'customer' => $customer,
            'recentOrders' => $recentOrders,
            'addresses' => $addresses,
            'defaultBilling' => $addresses->firstWhere('is_default_billing', true),
            'defaultShipping' => $addresses->firstWhere('is_default_shipping', true),
            'orderCount' => Order::query()->where('customer_id', $customer->id)->count(),
            'seo' => [
                'title' => 'Account dashboard',
                'canonical' => route('customer.dashboard'),
            ],
        ]);
    }
}
