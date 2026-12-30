<?php

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Models\HomepageSection;
use Illuminate\Support\Collection;

interface HomepageSectionRepositoryContract
{
    /**
     * @return Collection<int, HomepageSection>
     */
    public function allOrdered(): Collection;

    /**
     * @return Collection<int, HomepageSection>
     */
    public function enabledOrdered(): Collection;

    public function ensureDefaults(): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(HomepageSection $section, array $attributes): HomepageSection;

    /**
     * @param  list<string>  $orderedIds
     */
    public function reorder(array $orderedIds): void;
}
