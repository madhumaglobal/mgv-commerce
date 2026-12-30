<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Http\Requests\StoreAttributeRequest;
use App\Modules\Catalog\Http\Requests\UpdateAttributeRequest;
use App\Modules\Catalog\Models\Attribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function __construct(
        private readonly AttributeRepositoryContract $attributes,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('catalog.view'), 403);

        return view('admin.attributes.index', [
            'attributes' => $this->attributes->paginate(
                $request->string('q')->toString() ?: null,
                $request->string('type')->toString() ?: null,
            ),
            'types' => AttributeType::cases(),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'type' => $request->string('type')->toString(),
            ],
            'breadcrumbs' => [['label' => 'Attributes']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('catalog.manage'), 403);

        return view('admin.attributes.create', [
            'types' => AttributeType::cases(),
            'breadcrumbs' => [
                ['label' => 'Attributes', 'url' => route('admin.attributes.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreAttributeRequest $request): RedirectResponse
    {
        $attribute = $this->attributes->create($request->validated() + [
            'is_active' => $request->boolean('is_active', true),
            'is_filterable' => $request->boolean('is_filterable', true),
        ]);

        return redirect()
            ->route('admin.attributes.edit', $attribute)
            ->with('status', 'Attribute created.');
    }

    public function edit(Attribute $attribute): View
    {
        abort_unless(auth('web')->user()?->can('catalog.view'), 403);

        $attribute->load(['values' => fn ($q) => $q->ordered()]);

        return view('admin.attributes.edit', [
            'attribute' => $attribute,
            'types' => AttributeType::cases(),
            'breadcrumbs' => [
                ['label' => 'Attributes', 'url' => route('admin.attributes.index')],
                ['label' => $attribute->name],
            ],
        ]);
    }

    public function update(UpdateAttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $this->attributes->update($attribute, $request->validated() + [
            'is_active' => $request->boolean('is_active'),
            'is_filterable' => $request->boolean('is_filterable'),
        ]);

        return redirect()
            ->route('admin.attributes.edit', $attribute)
            ->with('status', 'Attribute updated.');
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('catalog.manage'), 403);

        $this->attributes->delete($attribute);

        return redirect()
            ->route('admin.attributes.index')
            ->with('status', 'Attribute deleted.');
    }
}
