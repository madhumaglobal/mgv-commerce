<?php

namespace App\Modules\Api\Services;

use App\Models\User;
use App\Modules\Customers\Models\Customer;
use InvalidArgumentException;

/**
 * Restricts which API scopes may be issued to admin users vs customers.
 */
class ApiScopePolicy
{
    /**
     * Map API scopes to required admin web permissions (any match grants the scope).
     *
     * @return array<string, list<string>>
     */
    public function adminScopePermissions(): array
    {
        return [
            'store:read' => ['admin.access', 'store.settings.manage'],
            'catalog:read' => ['catalog.view', 'products.view', 'categories.view', 'brands.view'],
            'catalog:write' => ['catalog.manage', 'products.manage', 'categories.manage', 'brands.manage'],
            'customers:read' => ['customers.view'],
            'customers:write' => ['customers.manage'],
            'cart:write' => ['admin.access'],
            'checkout:write' => ['admin.access'],
            'orders:read' => ['orders.view'],
            'orders:write' => ['orders.manage'],
            'payments:read' => ['payments.view'],
            'payments:write' => ['payments.manage'],
            'inventory:read' => ['inventory.view'],
            'inventory:write' => ['inventory.manage'],
            'coupons:read' => ['promotions.view'],
            'coupons:write' => ['promotions.manage'],
            'shipping:read' => ['shipping.view'],
            'shipping:write' => ['shipping.manage'],
            'webhooks:manage' => ['store.settings.manage'],
        ];
    }

    /**
     * @param  list<string>|null  $requested
     * @return list<string>
     */
    public function resolveForAdmin(User $user, ?array $requested): array
    {
        if (! $user->can('admin.access')) {
            throw new InvalidArgumentException('User is not permitted to issue admin API tokens.');
        }

        $allowedCatalog = array_keys((array) config('mgv_api.scopes', []));
        $defaults = (array) config('mgv_api.admin_default_scopes', []);
        $requested = $requested ?? $defaults;

        if (in_array('*', $requested, true)) {
            if (! $user->can('roles.manage') && ! $this->hasWildcardPermission($user)) {
                throw new InvalidArgumentException('Wildcard API scope requires elevated privileges.');
            }

            return ['*'];
        }

        $granted = [];
        $map = $this->adminScopePermissions();

        foreach ($requested as $scope) {
            if (! in_array($scope, $allowedCatalog, true)) {
                continue;
            }

            $permissions = $map[$scope] ?? [];
            foreach ($permissions as $permission) {
                if ($user->can($permission) || $this->hasWildcardPermission($user)) {
                    $granted[] = $scope;
                    break;
                }
            }
        }

        return array_values(array_unique($granted));
    }

    /**
     * Customers cannot request scopes; they always receive the configured customer defaults.
     *
     * @param  list<string>|null  $requested
     * @return list<string>
     */
    public function resolveForCustomer(Customer $customer, ?array $requested): array
    {
        $allowed = (array) config('mgv_api.customer_default_scopes', []);

        if ($requested !== null && $requested !== []) {
            $forbidden = array_diff($requested, $allowed);
            if ($forbidden !== []) {
                throw new InvalidArgumentException(
                    'Customer tokens cannot request scopes: '.implode(', ', $forbidden)
                );
            }

            // Still only issue the intersection with defaults (never elevate).
            return array_values(array_intersect($requested, $allowed));
        }

        return array_values($allowed);
    }

    private function hasWildcardPermission(User $user): bool
    {
        return method_exists($user, 'hasRole') && (
            $user->hasRole('super_admin') || $user->can('*')
        );
    }
}
