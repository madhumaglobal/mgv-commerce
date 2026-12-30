<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Contracts\ContentPageRepositoryContract;
use App\Modules\Content\Http\Requests\StoreContentPageRequest;
use App\Modules\Content\Http\Requests\UpdateContentPageRequest;
use App\Modules\Content\Models\ContentPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ContentPageController extends Controller
{
    public function __construct(
        private readonly ContentPageRepositoryContract $pages,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.pages.index', [
            'pages' => $this->pages->paginate($request->string('q')->toString() ?: null),
            'filters' => ['q' => $request->string('q')->toString()],
            'breadcrumbs' => [['label' => 'Pages']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('content.manage'), 403);

        return view('admin.content.pages.create', [
            'breadcrumbs' => [
                ['label' => 'Pages', 'url' => route('admin.content.pages.index')],
                ['label' => 'Create'],
            ],
        ]);
    }

    public function store(StoreContentPageRequest $request): RedirectResponse
    {
        try {
            $page = $this->pages->create($request->validated() + [
                'is_published' => $request->boolean('is_published'),
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['slug' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.content.pages.edit', $page)
            ->with('status', 'Page created.');
    }

    public function edit(ContentPage $page): View
    {
        abort_unless(auth('web')->user()?->can('content.view'), 403);

        return view('admin.content.pages.edit', [
            'page' => $page,
            'breadcrumbs' => [
                ['label' => 'Pages', 'url' => route('admin.content.pages.index')],
                ['label' => $page->title],
            ],
        ]);
    }

    public function update(UpdateContentPageRequest $request, ContentPage $page): RedirectResponse
    {
        try {
            $this->pages->update($page, $request->validated() + [
                'is_published' => $request->boolean('is_published'),
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['slug' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.content.pages.edit', $page)
            ->with('status', 'Page saved.');
    }

    public function destroy(ContentPage $page): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('content.manage'), 403);

        try {
            $this->pages->delete($page);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['page' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.content.pages.index')
            ->with('status', 'Page deleted.');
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

        $this->pages->reorder($orderedIds);

        return back()->with('status', 'Page order updated.');
    }
}
