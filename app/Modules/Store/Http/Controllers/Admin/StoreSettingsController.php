<?php

namespace App\Modules\Store\Http\Controllers\Admin;

use App\Core\Admin\Support\AdminNavigation;
use App\Http\Controllers\Controller;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Http\Requests\UpdateStoreSettingsRequest;
use Carbon\CarbonInterface;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StoreSettingsController extends Controller
{
    /**
     * @var list<array{key: string, label: string}>
     */
    public const SECTIONS = [
        ['key' => 'general', 'label' => 'General'],
        ['key' => 'type', 'label' => 'Store type'],
        ['key' => 'menu', 'label' => 'Menu'],
        ['key' => 'contact', 'label' => 'Contact & address'],
        ['key' => 'localization', 'label' => 'Localization'],
        ['key' => 'tax', 'label' => 'Tax'],
        ['key' => 'orders', 'label' => 'Orders'],
        ['key' => 'inventory', 'label' => 'Inventory'],
        ['key' => 'catalog', 'label' => 'Catalog'],
        ['key' => 'customers', 'label' => 'Customers'],
        ['key' => 'seo', 'label' => 'SEO defaults'],
        ['key' => 'social', 'label' => 'Social media'],
        ['key' => 'email', 'label' => 'Email'],
        ['key' => 'maintenance', 'label' => 'Maintenance'],
    ];

    public function __construct(
        private readonly StoreSettingsContract $settings,
        private readonly AdminNavigation $navigation,
    ) {}

    public function edit(string $section = 'general'): View
    {
        $this->authorizeSection();

        $section = $this->assertSection($section);
        $store = $this->settings->current();

        return view('admin.store.settings.edit', [
            'section' => $section,
            'sections' => self::SECTIONS,
            'store' => $store,
            'data' => $store->toArray(),
            'menuGroups' => $section === 'menu' ? $this->navigation->configurable() : [],
            'timezones' => $section === 'localization' ? $this->timezoneOptions() : [],
            'breadcrumbs' => [
                ['label' => 'Store settings', 'url' => route('admin.store.settings.edit', 'general')],
                ['label' => collect(self::SECTIONS)->firstWhere('key', $section)['label'] ?? $section],
            ],
        ]);
    }

    public function update(UpdateStoreSettingsRequest $request, string $section): RedirectResponse
    {
        $section = $this->assertSection($section);

        $this->settings->update($request->payload());

        return redirect()
            ->route('admin.store.settings.edit', $section)
            ->with('status', 'Store settings saved.');
    }

    /**
     * Timezone identifiers labelled with their current UTC offset, ordered by offset.
     *
     * @return array<string, string>
     */
    private function timezoneOptions(): array
    {
        return collect(DateTimeZone::listIdentifiers())
            ->map(fn (string $timezone) => now($timezone))
            ->sortBy(fn (CarbonInterface $time) => $time->getOffset())
            ->mapWithKeys(fn (CarbonInterface $time) => [
                $time->getTimezone()->getName() => "(UTC{$time->format('P')}) {$time->getTimezone()->getName()}",
            ])
            ->all();
    }

    private function authorizeSection(): void
    {
        abort_unless(auth('web')->user()?->can('store.settings.manage'), 403);
    }

    private function assertSection(string $section): string
    {
        $keys = array_column(self::SECTIONS, 'key');

        abort_unless(in_array($section, $keys, true), 404);

        return $section;
    }
}
