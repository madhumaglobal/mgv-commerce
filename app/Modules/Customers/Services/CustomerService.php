<?php

namespace App\Modules\Customers\Services;

use App\Modules\Customers\Contracts\CustomerRepositoryContract;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Support\CustomerContactNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerService implements CustomerRepositoryContract
{
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $groupId = $filters['group_id'] ?? null;
        $verified = $filters['verified'] ?? null;

        $query = Customer::query()
            ->with(['groups:id,name,code'])
            ->withCount('orders')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function (Builder $builder) use ($like, $q) {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);

                $phoneKey = CustomerContactNormalizer::phoneKey($q);
                if ($phoneKey) {
                    $builder->orWhere('phone_normalized', $phoneKey);
                }

                if (ctype_digit($q)) {
                    $builder->orWhere('id', (int) $q);
                }
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($verified === 'yes') {
            $query->whereNotNull('email_verified_at');
        } elseif ($verified === 'no') {
            $query->whereNull('email_verified_at');
        }

        if (filled($groupId)) {
            $query->whereHas('groups', fn (Builder $builder) => $builder->where('customer_groups.id', $groupId));
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findByPhone(?string $phone): ?Customer
    {
        $key = CustomerContactNormalizer::phoneKey($phone);

        if ($key === null) {
            return null;
        }

        return Customer::query()->where('phone_normalized', $key)->first();
    }

    /**
     * Attach an existing customer by mobile, or create one when the number is new.
     *
     * @param  array{customer_name?: string|null, phone?: string|null, email?: string|null}  $payload
     */
    public function resolveForCounterSale(array $payload): ?Customer
    {
        $phone = CustomerContactNormalizer::phone($payload['phone'] ?? null);
        $existing = $this->findByPhone($phone);

        if ($existing) {
            return $existing;
        }

        if (CustomerContactNormalizer::phoneKey($phone) === null) {
            return null;
        }

        try {
            return $this->create([
                'name' => filled($payload['customer_name'] ?? null)
                    ? (string) $payload['customer_name']
                    : 'Walk-in customer',
                'email' => $payload['email'] ?? null,
                'phone' => $phone,
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $created = $this->findByPhone($phone);

            if ($created) {
                return $created;
            }

            throw $exception;
        }
    }

    public function create(array $payload): Customer
    {
        $email = filled($payload['email'] ?? null)
            ? CustomerContactNormalizer::email((string) $payload['email'])
            : null;

        if ($email) {
            $this->assertUniqueEmail($email);
        }

        $phone = CustomerContactNormalizer::phone($payload['phone'] ?? null);
        $this->assertUniquePhone($phone);

        return DB::transaction(function () use ($payload, $email, $phone) {
            $customer = Customer::query()->create([
                'name' => CustomerContactNormalizer::name((string) ($payload['name'] ?? '')),
                'email' => $email,
                'phone' => $phone,
                'password' => $payload['password'] ?? Str::password(16),
                'is_active' => (bool) ($payload['is_active'] ?? true),
                'notes' => $payload['notes'] ?? null,
                'email_verified_at' => ($payload['mark_verified'] ?? false) ? now() : null,
            ]);

            if (array_key_exists('group_ids', $payload)) {
                $customer->groups()->sync($this->normalizedGroupIds($payload['group_ids'] ?? []));
            }

            return $customer->fresh(['groups']) ?? $customer;
        });
    }

    public function update(Customer $customer, array $payload): Customer
    {
        if (array_key_exists('email', $payload)) {
            $email = filled($payload['email'])
                ? CustomerContactNormalizer::email((string) $payload['email'])
                : null;

            if ($email) {
                $this->assertUniqueEmail($email, $customer->id);
            }

            $payload['email'] = $email;
        }

        if (array_key_exists('name', $payload)) {
            $payload['name'] = CustomerContactNormalizer::name((string) $payload['name']);
        }

        if (array_key_exists('phone', $payload)) {
            $payload['phone'] = CustomerContactNormalizer::phone($payload['phone']);
            $this->assertUniquePhone($payload['phone'], $customer->id);
        }

        return DB::transaction(function () use ($customer, $payload) {
            $emailChanged = array_key_exists('email', $payload) && $payload['email'] !== $customer->email;

            $fill = collect($payload)->only([
                'name', 'email', 'phone', 'is_active', 'notes', 'password',
            ])->all();

            $customer->fill($fill);

            if ($emailChanged) {
                $customer->email_verified_at = ($payload['mark_verified'] ?? false) ? now() : null;
            } elseif (($payload['mark_verified'] ?? false) === true) {
                $customer->email_verified_at = $customer->email_verified_at ?? now();
            }

            $customer->save();

            if (array_key_exists('group_ids', $payload)) {
                $customer->groups()->sync($this->normalizedGroupIds($payload['group_ids'] ?? []));
            }

            return $customer->fresh(['groups']) ?? $customer;
        });
    }

    public function anonymize(Customer $customer): Customer
    {
        return DB::transaction(function () use ($customer) {
            $customer->addresses()->delete();
            $customer->groups()->detach();

            $customer->forceFill([
                'name' => 'Deleted customer',
                'email' => 'deleted+'.$customer->id.'@invalid.local',
                'phone' => null,
                'password' => Str::password(32),
                'remember_token' => null,
                'notes' => null,
                'meta' => ['anonymized_at' => now()->toIso8601String()],
                'is_active' => false,
                'email_verified_at' => null,
            ])->save();

            $customer->delete();

            return $customer;
        });
    }

    private function assertUniqueEmail(string $email, ?int $ignoreId = null): void
    {
        $query = Customer::withTrashed()->where('email', $email);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'email' => 'A customer account with this email already exists.',
            ]);
        }
    }

    private function assertUniquePhone(?string $phone, ?int $ignoreId = null): void
    {
        $key = CustomerContactNormalizer::phoneKey($phone);

        if ($key === null) {
            return;
        }

        $query = Customer::withTrashed()->where('phone_normalized', $key);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'A customer with this mobile number already exists.',
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private function normalizedGroupIds(mixed $groupIds): array
    {
        if (! is_array($groupIds)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $groupIds)));
    }
}
