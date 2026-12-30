<?php

namespace App\Modules\Content\Http\Controllers\Storefront;

use App\Core\Themes\Concerns\RendersTheme;
use App\Http\Controllers\Controller;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Content\Models\ContentPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PageController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StorefrontContentContract $content,
    ) {}

    public function show(string $slug): View
    {
        $page = $this->content->findPublishedPage($slug);

        if ($page->slug === 'contact') {
            return $this->contact($page);
        }

        return $this->themeView('pages.content.show', [
            'page' => $page,
            'slug' => $page->slug,
            'seo' => [
                'title' => $page->seoTitle(),
                'description' => $page->seoDescription(),
                'canonical' => route('storefront.pages.show', $page->slug),
            ],
        ]);
    }

    public function contact(?ContentPage $page = null): View
    {
        $page ??= $this->content->findPublishedPage('contact');

        return $this->themeView('pages.contact', [
            'page' => $page,
            'seo' => [
                'title' => $page->seoTitle(),
                'description' => $page->seoDescription(),
                'canonical' => route('storefront.contact'),
            ],
        ]);
    }

    public function submitContact(Request $request): View
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $page = $this->content->findPublishedPage('contact');

        return $this->themeView('pages.contact', [
            'page' => $page,
            'submitted' => true,
            'submission' => $validated,
            'seo' => [
                'title' => $page->seoTitle(),
                'description' => $page->seoDescription(),
                'canonical' => route('storefront.contact'),
            ],
        ]);
    }
}
