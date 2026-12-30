<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Http\Requests\UpdateHomepageSectionRequest;
use App\Modules\Content\Models\HomepageSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageSectionController extends Controller
{
    public function __construct(
        private readonly HomepageSectionRepositoryContract $sections,
        private readonly BannerRepositoryContract $banners,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.sections.index', [
            'sections' => $this->sections->allOrdered(),
            'breadcrumbs' => [['label' => 'Homepage sections']],
        ]);
    }

    public function edit(HomepageSection $section): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.sections.edit', [
            'section' => $section,
            'config' => $section->resolvedConfig(),
            'banners' => $this->banners->publishedOptions(),
            'breadcrumbs' => [
                ['label' => 'Homepage sections', 'url' => route('admin.content.sections.index')],
                ['label' => $section->name],
            ],
        ]);
    }

    public function update(UpdateHomepageSectionRequest $request, HomepageSection $section): RedirectResponse
    {
        $this->sections->update($section, $request->validated() + [
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        return redirect()
            ->route('admin.content.sections.edit', $section)
            ->with('status', 'Section saved.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('content.manage'), 403);

        $validated = $request->validate([
            'sort' => ['required', 'array'],
            'sort.*' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $orderedIds = collect($validated['sort'])
            ->sortBy(fn ($order) => (int) $order)
            ->keys()
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        $this->sections->reorder($orderedIds);

        return back()->with('status', 'Homepage section order updated.');
    }
}
