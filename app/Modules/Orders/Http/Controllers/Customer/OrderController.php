<?php

namespace App\Modules\Orders\Http\Controllers\Customer;

use App\Core\Themes\Concerns\RendersTheme;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderNote;
use App\Modules\Orders\Services\OrderManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly OrderManagementService $orders,
    ) {}

    public function index(): View
    {
        $customer = Auth::guard('customer')->user();

        $orders = Order::query()
            ->where('customer_id', $customer->id)
            ->latest('placed_at')
            ->paginate(15);

        return $this->themeView('pages.account-orders', [
            'orders' => $orders,
            'seo' => [
                'title' => 'My orders',
                'description' => 'View your order history.',
                'canonical' => route('customer.orders.index'),
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorizeCustomerOrder($order);

        $order->load([
            'items',
            'shipments.items.orderItem',
            'payments',
            'statusHistories',
            'orderNotes' => fn ($q) => $q->where('visibility', OrderNote::VISIBILITY_CUSTOMER),
        ]);

        return $this->themeView('pages.account-order-show', [
            'order' => $order,
            'seo' => [
                'title' => 'Order '.$order->number,
                'description' => 'Order details for '.$order->number,
                'canonical' => route('customer.orders.show', $order),
            ],
        ]);
    }

    public function invoice(Order $order): View
    {
        $this->authorizeCustomerOrder($order);
        abort_unless(filled($order->invoice_number), 404);

        $order->load('items');

        return view('admin.orders.invoice', ['order' => $order]);
    }

    public function storeNote(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeCustomerOrder($order);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $this->orders->addNote(
            $order,
            $validated['body'],
            OrderNote::VISIBILITY_CUSTOMER,
            'customer',
            Auth::guard('customer')->id(),
        );

        // Keep legacy customer notes column in sync with the latest customer note.
        $order->forceFill(['notes' => $validated['body']])->save();

        return back()->with('status', 'Note added to your order.');
    }

    private function authorizeCustomerOrder(Order $order): void
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer && $order->customer_id === $customer->id, 404);
    }
}
