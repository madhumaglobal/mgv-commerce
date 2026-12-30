<?php

namespace App\Core\Auth\Http\Controllers\Admin;

use App\Core\Auth\Models\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                if ($request->string('status')->toString() === 'active') {
                    $query->where('is_active', true);
                }
                if ($request->string('status')->toString() === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->whereHas('roles', fn ($roles) => $roles->where('slug', $request->string('role')->toString()));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'role' => $request->string('role')->toString(),
            ],
            'breadcrumbs' => [
                ['label' => 'Users'],
            ],
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('assignRoles', $user);

        return view('admin.users.edit-roles', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->orderBy('name')->get(),
            'breadcrumbs' => [
                ['label' => 'Users', 'url' => route('admin.users.index')],
                ['label' => $user->name],
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('assignRoles', $user);

        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,slug'],
        ]);

        $user->syncRoles($validated['roles'] ?? []);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Roles updated for '.$user->name.'.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        if (auth('web')->id() === $user->id && $user->isActive()) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active ? 'User activated.' : 'User deactivated.');
    }
}
