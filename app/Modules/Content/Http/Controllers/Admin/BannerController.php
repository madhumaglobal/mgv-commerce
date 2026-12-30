<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Http\Requests\StoreBannerRequest;
use App\Modules\Content\Http\Requests\UpdateBannerRequest;
use App\Modules\Content\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly BannerRepositoryContract $banners,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.banners.index', [
            'banners' => $this->banners->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [['label' => 'Banners']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('content.manage'), 403);

        return view('admin.content.banners.create', [
            'breadcrumbs' => [
                ['label' => 'Banners', 'url' => route('admin.content.banners.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        $banner = $this->banners->create($request->validated() + [
            'image' => $request->file('image'),
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.content.banners.edit', $banner)
            ->with('status', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.banners.edit', [
            'banner' => $banner,
            'breadcrumbs' => [
                ['label' => 'Banners', 'url' => route('admin.content.banners.index')],
                ['label' => $banner->name],
            ],
        ]);
    }

    public function update(UpdateBannerRequest $request, Banner $banner): RedirectResponse
    {
        $this->banners->update($banner, $request->validated() + [
            'image' => $request->file('image'),
            'remove_image' => $request->boolean('remove_image'),
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.content.banners.edit', $banner)
            ->with('status', 'Banner saved.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('content.manage'), 403);

        $this->banners->delete($banner);

        return redirect()
            ->route('admin.content.banners.index')
            ->with('status', 'Banner deleted.');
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

        $this->banners->reorder($orderedIds);

        return back()->with('status', 'Banner order updated.');
    }
}
