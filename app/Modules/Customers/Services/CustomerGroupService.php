<?php

namespace App\Modules\Customers\Services;

use App\Modules\Customers\Contracts\CustomerGroupRepositoryContract;
use App\Modules\Customers\Models\CustomerGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CustomerGroupService implements CustomerGroupRepositoryContract
{
    public function paginate(?string $q = null, int $perPage = 25): LengthAwarePaginator
    {
        $query = CustomerGroup::query()
            ->withCount('customers')
            ->orderBy('name');

        $term = trim((string) $q);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function activeOptions(): Collection
    {
        return CustomerGroup::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    public function create(array $payload): CustomerGroup
    {
        return CustomerGroup::query()->create([
            'code' => $this->normalizeCode((string) ($payload['code'] ?? $payload['name'] ?? '')),
            'name' => trim((string) ($payload['name'] ?? '')),
            'description' => filled($payload['description'] ?? null) ? trim((string) $payload['description']) : null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ]);
    }

    public function update(CustomerGroup $group, array $payload): CustomerGroup
    {
        $group->fill([
            'code' => array_key_exists('code', $payload)
                ? $this->normalizeCode((string) $payload['code'])
                : $group->code,
            'name' => array_key_exists('name', $payload) ? trim((string) $payload['name']) : $group->name,
            'description' => array_key_exists('description', $payload)
                ? (filled($payload['description']) ? trim((string) $payload['description']) : null)
                : $group->description,
            'is_active' => array_key_exists('is_active', $payload)
                ? (bool) $payload['is_active']
                : $group->is_active,
        ])->save();

        return $group->fresh() ?? $group;
    }

    public function delete(CustomerGroup $group): void
    {
        $group->customers()->detach();
        $group->delete();
    }

    private function normalizeCode(string $value): string
    {
        $code = Str::slug($value);

        return $code !== '' ? $code : 'group-'.Str::lower(Str::random(6));
    }
}
