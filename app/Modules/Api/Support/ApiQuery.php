<?php

namespace App\Modules\Api\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ApiQuery
{
    /**
     * @param  array<string, string>  $allowedSorts  request key => column
     */
    public static function applySort(Builder $query, Request $request, array $allowedSorts, string $default = '-created_at'): Builder
    {
        $sort = $request->string('sort')->toString() ?: $default;
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        if (! array_key_exists($field, $allowedSorts)) {
            $direction = str_starts_with($default, '-') ? 'desc' : 'asc';
            $field = ltrim($default, '-');
        }

        return $query->orderBy($allowedSorts[$field], $direction);
    }

    public static function perPage(Request $request, int $default = 20, int $max = 100): int
    {
        $perPage = (int) $request->integer('per_page', $default);

        return max(1, min($perPage, $max));
    }
}
