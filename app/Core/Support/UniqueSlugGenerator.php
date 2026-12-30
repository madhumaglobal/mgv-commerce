<?php

namespace App\Core\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UniqueSlugGenerator
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function generate(string $modelClass, string $source, ?string $ignoreId = null, string $column = 'slug'): string
    {
        $base = Str::slug($source);
        $base = $base !== '' ? $base : 'item';
        $slug = $base;
        $suffix = 2;

        while ($this->exists($modelClass, $column, $slug, $ignoreId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function exists(string $modelClass, string $column, string $slug, ?string $ignoreId): bool
    {
        $query = $modelClass::query()->where($column, $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
