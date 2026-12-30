<?php

namespace App\Modules\Customers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Contracts\CustomerGroupRepositoryContract;
use App\Modules\Customers\Models\CustomerGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerGroupController extends Controller
{
    public function __construct(
        private readonly CustomerGroupRepositoryContract $groups,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('customers.view'), 403);

        return view('admin.customers.groups.index', [
            'groups' => $this->groups->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
                ['label' => 'Groups'],
            ],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        return view('admin.customers.groups.create', [
            'breadcrumbs' => [
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
                ['label' => 'Groups', 'url' => route('admin.customers.groups.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:64', 'alpha_dash', 'unique:customer_groups,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $group = $this->groups->create($validated + ['is_active' => $request->boolean('is_active', true)]);

        return redirect()->route('admin.customers.groups.edit', $group)->with('status', 'Group created.');
    }

    public function edit(CustomerGroup $group): View
    {
        abort_unless(auth('web')->user()?->can('customers.view'), 403);

        return view('admin.customers.groups.edit', [
            'group' => $group->loadCount('customers'),
            'breadcrumbs' => [
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
                ['label' => 'Groups', 'url' => route('admin.customers.groups.index')],
                ['label' => $group->name],
            ],
        ]);
    }

    public function update(Request $request, CustomerGroup $group): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('customer_groups', 'code')->ignore($group->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->groups->update($group, $validated + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.customers.groups.edit', $group)->with('status', 'Group updated.');
    }

    public function destroy(CustomerGroup $group): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('customers.manage'), 403);

        $this->groups->delete($group);

        return redirect()->route('admin.customers.groups.index')->with('status', 'Group deleted.');
    }
}
