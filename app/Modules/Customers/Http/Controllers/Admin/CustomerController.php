<?php

namespace App\Modules\Customers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Contracts\CustomerGroupRepositoryContract;
use App\Modules\Customers\Contracts\CustomerRepositoryContract;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Support\UniqueCustomerPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerRepositoryContract $customers,
        private readonly CustomerGroupRepositoryContract $groups,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('customers.view'), 403);

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'group_id' => $request->input('group_id'),
            'verified' => $request->string('verified')->toString() ?: null,
        ];

        return view('admin.customers.index', [
            'customers' => $this->customers->paginate($filters),
            'groups' => $this->groups->activeOptions(),
            'filters' => $filters,
            'breadcrumbs' => [['label' => 'Customers']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        return view('admin.customers.create', [
            'groups' => $this->groups->activeOptions(),
            'breadcrumbs' => [
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone],
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
            'mark_verified' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', Rule::exists('customer_groups', 'id')],
        ]);

        $customer = $this->customers->create([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
            'mark_verified' => $request->boolean('mark_verified'),
            'group_ids' => $validated['group_ids'] ?? [],
        ]);

        return redirect()->route('admin.customers.show', $customer)->with('status', 'Customer created.');
    }

    public function show(Customer $customer): View
    {
        abort_unless(auth('web')->user()?->can('customers.view'), 403);

        $customer->load(['groups', 'addresses']);
        $customer->loadCount('orders');

        return view('admin.customers.show', [
            'customer' => $customer,
            'groups' => $this->groups->activeOptions(),
            'recentOrders' => $customer->orders()->orderByDesc('placed_at')->limit(10)->get(),
            'breadcrumbs' => [
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
                ['label' => $customer->name],
            ],
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone($customer->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
            'mark_verified' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', Rule::exists('customer_groups', 'id')],
        ]);

        $payload = [
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'mark_verified' => $request->boolean('mark_verified'),
            'group_ids' => $validated['group_ids'] ?? [],
        ];

        if (! filled($payload['password'] ?? null)) {
            unset($payload['password']);
        }

        $this->customers->update($customer, $payload);

        return redirect()->route('admin.customers.show', $customer)->with('status', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $this->customers->anonymize($customer);

        return redirect()->route('admin.customers.index')->with('status', 'Customer anonymized and deactivated.');
    }
}
