<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Http\Requests\StoreAttributeValueRequest;
use App\Modules\Catalog\Http\Requests\UpdateAttributeValueRequest;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Http\RedirectResponse;

class AttributeValueController extends Controller
{
    public function __construct(
        private readonly AttributeRepositoryContract $attributes,
    ) {}

    public function store(StoreAttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        $this->attributes->createValue($attribute, $request->validated() + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.attributes.edit', $attribute)
            ->with('status', 'Attribute value added.');
    }

    public function update(UpdateAttributeValueRequest $request, Attribute $attribute, AttributeValue $value): RedirectResponse
    {
        abort_unless($value->attribute_id === $attribute->id, 404);

        $this->attributes->updateValue($value, $request->validated() + [
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.attributes.edit', $attribute)
            ->with('status', 'Attribute value updated.');
    }

    public function destroy(Attribute $attribute, AttributeValue $value): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('catalog.manage'), 403);
        abort_unless($value->attribute_id === $attribute->id, 404);

        $this->attributes->deleteValue($value);

        return redirect()
            ->route('admin.attributes.edit', $attribute)
            ->with('status', 'Attribute value deleted.');
    }
}
