<?php

/**
 * MGV Commerce permission catalog and default role matrix.
 *
 * Enforcement is server-side via gates/policies/middleware — never UI-only.
 */

return [

    'permissions' => [
        'admin.access' => 'Access the administration area',

        'users.view' => 'View admin users',
        'users.create' => 'Create admin users',
        'users.update' => 'Update admin users',
        'users.deactivate' => 'Activate or deactivate admin users',
        'users.assign-roles' => 'Assign roles to admin users',

        'roles.view' => 'View roles',
        'roles.manage' => 'Create and update roles and their permissions',

        'permissions.view' => 'View the permission catalog',

        'store.settings.manage' => 'Manage store settings',

        'content.view' => 'View storefront content',
        'content.manage' => 'Manage pages, banners, and homepage sections',

        'themes.view' => 'View storefront themes',
        'themes.manage' => 'Activate and deactivate storefront themes',

        'extensions.view' => 'View installed and discovered extensions',
        'extensions.manage' => 'Install, activate, deactivate, and uninstall extensions',

        'catalog.view' => 'View catalog resources',
        'catalog.manage' => 'Manage catalog settings',

        'categories.view' => 'View categories',
        'categories.manage' => 'Manage categories',

        'brands.view' => 'View brands',
        'brands.manage' => 'Manage brands',

        'products.view' => 'View products',
        'products.manage' => 'Manage products',

        'orders.view' => 'View orders',
        'orders.manage' => 'Manage orders',
        'orders.refund' => 'Issue order refunds',

        'inventory.view' => 'View inventory',
        'inventory.manage' => 'Manage inventory adjustments',

        'purchases.view' => 'View purchases and suppliers',
        'purchases.manage' => 'Record and cancel purchases, and manage suppliers',

        'customers.view' => 'View customers',
        'customers.manage' => 'Manage customers',

        'promotions.view' => 'View promotions',
        'promotions.manage' => 'Manage promotions',

        'tax.view' => 'View tax classes and rates',
        'tax.manage' => 'Manage tax classes and rates',

        'shipping.view' => 'View shipping zones and methods',
        'shipping.manage' => 'Manage shipping zones, methods, and shipments',

        'payments.view' => 'View payment gateways and transactions',
        'payments.manage' => 'Manage payment gateway settings and credentials',

        'reports.view' => 'View reports',
    ],

    'roles' => [
        'super_admin' => [
            'name' => 'Super Administrator',
            'description' => 'Full platform access. Bypasses permission checks.',
            'permissions' => ['*'],
        ],
        'store_owner' => [
            'name' => 'Store Owner',
            'description' => 'Owns the store and can manage nearly all commerce operations.',
            'permissions' => [
                'admin.access',
                'users.view', 'users.create', 'users.update', 'users.deactivate', 'users.assign-roles',
                'roles.view', 'roles.manage',
                'permissions.view',
                'store.settings.manage',
                'content.view', 'content.manage',
                'themes.view', 'themes.manage',
                'extensions.view', 'extensions.manage',
                'catalog.view', 'catalog.manage',
                'categories.view', 'categories.manage',
                'brands.view', 'brands.manage',
                'products.view', 'products.manage',
                'orders.view', 'orders.manage', 'orders.refund',
                'inventory.view', 'inventory.manage',
                'purchases.view', 'purchases.manage',
                'customers.view', 'customers.manage',
                'promotions.view', 'promotions.manage',
                'tax.view', 'tax.manage',
                'shipping.view', 'shipping.manage',
                'payments.view', 'payments.manage',
                'reports.view',
            ],
        ],
        'store_manager' => [
            'name' => 'Store Manager',
            'description' => 'Day-to-day store operations without full user/role administration.',
            'permissions' => [
                'admin.access',
                'users.view',
                'roles.view',
                'permissions.view',
                'store.settings.manage',
                'content.view', 'content.manage',
                'themes.view', 'themes.manage',
                'extensions.view', 'extensions.manage',
                'catalog.view', 'catalog.manage',
                'categories.view', 'categories.manage',
                'brands.view', 'brands.manage',
                'products.view', 'products.manage',
                'orders.view', 'orders.manage', 'orders.refund',
                'inventory.view', 'inventory.manage',
                'purchases.view', 'purchases.manage',
                'customers.view', 'customers.manage',
                'promotions.view', 'promotions.manage',
                'tax.view', 'tax.manage',
                'shipping.view', 'shipping.manage',
                'payments.view', 'payments.manage',
                'reports.view',
            ],
        ],
        'product_manager' => [
            'name' => 'Product Manager',
            'description' => 'Catalog, categories, brands, and product maintenance.',
            'permissions' => [
                'admin.access',
                'catalog.view', 'catalog.manage',
                'categories.view', 'categories.manage',
                'brands.view', 'brands.manage',
                'products.view', 'products.manage',
                'inventory.view',
            ],
        ],
        'order_manager' => [
            'name' => 'Order Manager',
            'description' => 'Order processing and customer lookup for fulfillment.',
            'permissions' => [
                'admin.access',
                'orders.view', 'orders.manage', 'orders.refund',
                'customers.view',
                'products.view',
                'inventory.view',
            ],
        ],
        'inventory_manager' => [
            'name' => 'Inventory Manager',
            'description' => 'Stock levels and inventory adjustments.',
            'permissions' => [
                'admin.access',
                'inventory.view', 'inventory.manage',
                'purchases.view', 'purchases.manage',
                'products.view',
                'catalog.view',
            ],
        ],
        'customer_support' => [
            'name' => 'Customer Support',
            'description' => 'Customer assistance with limited order visibility/updates.',
            'permissions' => [
                'admin.access',
                'customers.view', 'customers.manage',
                'orders.view', 'orders.manage',
                'products.view',
            ],
        ],
    ],
];
