<?php

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Models\HomepageSection;
use Illuminate\Support\Collection;

interface StorefrontContentContract
{
    /**
     * @return list<array{section: HomepageSection, payload: array<string, mixed>}>
     */
    public function homepageSections(): array;

    public function findPublishedPage(string $slug): ContentPage;

    /**
     * @return Collection<int, ContentPage>
     */
    public function footerPages(): Collection;
}
