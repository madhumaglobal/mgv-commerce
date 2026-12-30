<?php

namespace App\Modules\Tax\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use App\Modules\Tax\Models\TaxClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxClassController extends Controller
{
    public function __construct(
        private readonly TaxClassRepositoryContract $classes,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('tax.view'), 403);

        return view('admin.tax.classes.index', [
            'classes' => $this->classes->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [['label' => 'Tax classes']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        return view('admin.tax.classes.create', [
            'breadcrumbs' => [
                ['label' => 'Tax classes', 'url' => route('admin.tax.classes.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:tax_classes,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $class = $this->classes->create($validated + ['is_active' => $request->boolean('is_active', true)]);

        return redirect()->route('admin.tax.classes.edit', $class)->with('status', 'Tax class created.');
    }

    public function edit(TaxClass $class): View
    {
        abort_unless(auth('web')->user()?->can('tax.view'), 403);

        return view('admin.tax.classes.edit', [
            'class' => $class->load('rates'),
            'breadcrumbs' => [
                ['label' => 'Tax classes', 'url' => route('admin.tax.classes.index')],
                ['label' => $class->name],
            ],
        ]);
    }

    public function update(Request $request, TaxClass $class): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('tax_classes', 'code')->ignore($class->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->classes->update($class, $validated + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.tax.classes.edit', $class)->with('status', 'Tax class updated.');
    }

    public function destroy(TaxClass $class): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('tax.manage'), 403);
        $this->classes->delete($class);

        return redirect()->route('admin.tax.classes.index')->with('status', 'Tax class deleted.');
    }
}
