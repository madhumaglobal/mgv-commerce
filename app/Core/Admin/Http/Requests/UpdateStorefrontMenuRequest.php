<?php

namespace App\Core\Admin\Http\Requests;

use App\Core\Themes\StorefrontMenu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStorefrontMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('themes.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location' => ['required', Rule::in(array_keys(StorefrontMenu::LOCATIONS))],
            'reset' => ['sometimes', 'boolean'],
            'items' => ['nullable', 'array', 'max:'.StorefrontMenu::MAX_ITEMS],
            'items.*.id' => ['required', 'string', 'max:80'],
            'items.*.type' => ['required', Rule::in(array_keys(StorefrontMenu::TYPES))],
            'items.*.target' => ['required', 'string', 'max:500'],
            'items.*.label' => ['nullable', 'string', 'max:80'],
            'items.*.visible' => ['sometimes', 'boolean'],
            'items.*.new_tab' => ['sometimes', 'boolean'],
            'items.*.remove' => ['sometimes', 'boolean'],
            'add_type' => ['nullable', Rule::in(array_keys(StorefrontMenu::TYPES))],
            'add_route' => ['nullable', 'string', 'max:80'],
            'add_page' => ['nullable', 'string', 'max:80'],
            'add_category' => ['nullable', 'string', 'max:80'],
            'add_brand' => ['nullable', 'string', 'max:80'],
            'add_url' => ['nullable', 'string', 'max:500'],
            'add_target' => ['nullable', 'string', 'max:500'],
            'add_label' => ['nullable', 'string', 'max:80'],
            'add_new_tab' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('reset')) {
                return;
            }

            foreach ($this->input('items', []) as $index => $item) {
                if (! is_array($item) || $this->boolean("items.{$index}.remove")) {
                    continue;
                }

                $type = (string) ($item['type'] ?? '');
                $target = trim((string) ($item['target'] ?? ''));

                if (! StorefrontMenu::isValidTarget($type, $target)) {
                    $validator->errors()->add("items.{$index}.target", $this->targetMessage($type));
                }
            }

            $addType = $this->string('add_type')->toString();

            if ($addType === '') {
                return;
            }

            $addTarget = trim($this->string('add_target')->toString());

            if (! StorefrontMenu::isValidTarget($addType, $addTarget)) {
                $validator->errors()->add('add_target', $this->targetMessage($addType));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'add_target.required' => 'Choose a destination for the new menu item.',
        ];
    }

    public function location(): string
    {
        return (string) $this->validated('location');
    }

    public function shouldReset(): bool
    {
        return $this->boolean('reset');
    }

    /**
     * @return list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->validated('items') ?? [] as $index => $item) {
            if ($this->boolean("items.{$index}.remove")) {
                continue;
            }

            $items[] = [
                'id' => (string) $item['id'],
                'type' => (string) $item['type'],
                'target' => trim((string) $item['target']),
                'label' => trim((string) ($item['label'] ?? '')),
                'visible' => $this->boolean("items.{$index}.visible"),
                'new_tab' => $this->boolean("items.{$index}.new_tab"),
            ];
        }

        $addType = (string) ($this->validated('add_type') ?? '');

        if ($addType !== '' && count($items) < StorefrontMenu::MAX_ITEMS) {
            $target = trim((string) ($this->validated('add_target') ?? ''));
            $items[] = [
                'id' => $addType.':'.$target.':'.substr(sha1($addType.$target.microtime()), 0, 6),
                'type' => $addType,
                'target' => $target,
                'label' => trim((string) ($this->validated('add_label') ?? '')),
                'visible' => true,
                'new_tab' => $this->boolean('add_new_tab'),
            ];
        }

        return StorefrontMenu::normalizeItems($items);
    }

    protected function prepareForValidation(): void
    {
        $addType = (string) $this->input('add_type', '');
        $merge = [
            'reset' => $this->boolean('reset'),
            'add_new_tab' => $this->boolean('add_new_tab'),
            'add_target' => match ($addType) {
                'route' => trim((string) $this->input('add_route', $this->input('add_target', ''))),
                'page' => trim((string) $this->input('add_page', $this->input('add_target', ''))),
                'category' => trim((string) $this->input('add_category', $this->input('add_target', ''))),
                'brand' => trim((string) $this->input('add_brand', $this->input('add_target', ''))),
                'custom' => trim((string) $this->input('add_url', $this->input('add_target', ''))),
                default => trim((string) $this->input('add_target', '')),
            },
        ];

        $items = $this->input('items', []);

        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $items[$index]['visible'] = $this->boolean("items.{$index}.visible");
                $items[$index]['new_tab'] = $this->boolean("items.{$index}.new_tab");
                $items[$index]['remove'] = $this->boolean("items.{$index}.remove");
            }

            $merge['items'] = $items;
        }

        $this->merge($merge);
    }

    private function targetMessage(string $type): string
    {
        return match ($type) {
            'custom' => 'Enter a page path such as /products or a full address starting with https://.',
            'route' => 'Choose a store page for this menu item.',
            'page' => 'Choose a published content page.',
            'category' => 'Choose a category.',
            'brand' => 'Choose a brand.',
            default => 'Choose a valid destination for this menu item.',
        };
    }
}
