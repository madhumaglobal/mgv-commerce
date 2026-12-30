<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\AttributeFilterContract;
use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AttributeFilterService implements AttributeFilterContract
{
    public function apply(Builder $productQuery, array $filters): Builder
    {
        if ($filters === []) {
            return $productQuery;
        }

        $attributes = $this->resolveAttributes(array_keys($filters));

        foreach ($filters as $key => $raw) {
            $attribute = $attributes->get((string) $key);
            if (! $attribute || ! $attribute->is_filterable || ! $attribute->is_active) {
                continue;
            }

            $productQuery->where(function (Builder $group) use ($attribute, $raw, $productQuery) {
                $pav = 'pav_'.substr(md5($attribute->id), 0, 8);
                $group->whereExists(function ($query) use ($attribute, $raw, $pav, $productQuery) {
                    $query->selectRaw('1')
                        ->from('product_attribute_values as '.$pav)
                        ->whereColumn($pav.'.product_id', $productQuery->getModel()->getTable().'.id')
                        ->where($pav.'.attribute_id', $attribute->id);

                    $this->constrainAlias($query, $pav, $attribute, $raw);
                });

                if ($attribute->type->usesPredefinedValues()) {
                    $group->orWhereExists(function ($query) use ($attribute, $raw, $productQuery) {
                        $tokens = is_array($raw) ? $raw : [$raw];
                        $tokens = array_values(array_filter(array_map('strval', $tokens), fn ($v) => $v !== ''));
                        $ids = AttributeValue::query()
                            ->where('attribute_id', $attribute->id)
                            ->where(function ($inner) use ($tokens) {
                                $inner->whereIn('id', $tokens)->orWhereIn('value', $tokens);
                            })
                            ->pluck('id');

                        $query->selectRaw('1')
                            ->from('product_variants as pv_f')
                            ->join('product_variant_attribute_values as pvav_f', 'pvav_f.product_variant_id', '=', 'pv_f.id')
                            ->whereColumn('pv_f.product_id', $productQuery->getModel()->getTable().'.id')
                            ->where('pv_f.is_active', true)
                            ->where('pvav_f.attribute_id', $attribute->id)
                            ->whereIn('pvav_f.attribute_value_id', $ids);
                    });
                }
            });
        }

        return $productQuery;
    }

    /**
     * @param  list<string|int>  $keys
     * @return Collection<string, Attribute>
     */
    private function resolveAttributes(array $keys): Collection
    {
        $keys = array_map('strval', $keys);

        $attributes = Attribute::query()
            ->where(function ($query) use ($keys) {
                $query->whereIn('code', $keys)->orWhereIn('id', $keys);
            })
            ->get();

        $map = collect();
        foreach ($attributes as $attribute) {
            $map->put($attribute->code, $attribute);
            $map->put($attribute->id, $attribute);
        }

        return $map;
    }

    private function constrainAlias($query, string $alias, Attribute $attribute, mixed $raw): void
    {
        match ($attribute->type) {
            AttributeType::Boolean => $query->where($alias.'.value_boolean', (bool) filter_var($raw, FILTER_VALIDATE_BOOLEAN)),
            AttributeType::Number => $this->constrainNumber($query, $alias, $raw),
            AttributeType::Text => $query->where($alias.'.value_text', (string) $raw),
            AttributeType::Select, AttributeType::Color => $this->constrainPredefined($query, $alias, $attribute, $raw),
        };
    }

    private function constrainNumber($query, string $alias, mixed $raw): void
    {
        if (is_array($raw)) {
            if (isset($raw['min']) && is_numeric($raw['min'])) {
                $query->where($alias.'.value_number', '>=', $raw['min']);
            }
            if (isset($raw['max']) && is_numeric($raw['max'])) {
                $query->where($alias.'.value_number', '<=', $raw['max']);
            }
            if (isset($raw['eq']) && is_numeric($raw['eq'])) {
                $query->where($alias.'.value_number', $raw['eq']);
            }

            return;
        }

        if (is_numeric($raw)) {
            $query->where($alias.'.value_number', $raw);
        }
    }

    private function constrainPredefined($query, string $alias, Attribute $attribute, mixed $raw): void
    {
        $tokens = is_array($raw) ? $raw : [$raw];
        $tokens = array_values(array_filter(array_map('strval', $tokens), fn ($v) => $v !== ''));

        if ($tokens === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $ids = AttributeValue::query()
            ->where('attribute_id', $attribute->id)
            ->where(function ($inner) use ($tokens) {
                $inner->whereIn('id', $tokens)->orWhereIn('value', $tokens);
            })
            ->pluck('id');

        $query->whereIn($alias.'.attribute_value_id', $ids);
    }
}
