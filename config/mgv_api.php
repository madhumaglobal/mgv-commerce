<?php

/**
 * MGV Commerce REST API configuration (v1).
 */

return [

    'version' => 'v1',

    'prefix' => 'api/v1',

    /*
    |--------------------------------------------------------------------------
    | Rate limiting
    |--------------------------------------------------------------------------
    */

    'rate_limit' => [
        'per_minute' => (int) env('MGV_API_RATE_LIMIT', 60),
        'auth_per_minute' => (int) env('MGV_API_AUTH_RATE_LIMIT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Token defaults
    |--------------------------------------------------------------------------
    */

    'tokens' => [
        'prefix' => 'mgv_',
        'bytes' => 32,
        'default_expiration_days' => (int) env('MGV_API_TOKEN_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission scopes (abilities)
    |--------------------------------------------------------------------------
    |
    | Scopes gate API access. Admin token issuance is filtered by RBAC via
    | ApiScopePolicy. Tokens may carry "*" only for elevated admins. Customer
    | tokens receive a restricted set and cannot elevate scopes.
    |
    */

    'scopes' => [
        'store:read' => 'Read public store configuration',
        'catalog:read' => 'Read products, categories, and brands',
        'catalog:write' => 'Create and update catalog resources',
        'customers:read' => 'Read customer accounts',
        'customers:write' => 'Manage customer accounts',
        'cart:write' => 'Read and mutate carts',
        'checkout:write' => 'Prepare and place checkout orders',
        'orders:read' => 'Read orders',
        'orders:write' => 'Update order status and cancel orders',
        'payments:read' => 'Read payments and methods',
        'payments:write' => 'Initiate payments and refunds',
        'inventory:read' => 'Read inventory levels',
        'inventory:write' => 'Adjust inventory',
        'coupons:read' => 'Read coupons',
        'coupons:write' => 'Manage coupons and apply codes',
        'shipping:read' => 'Read shipping methods and shipments',
        'shipping:write' => 'Manage shipments',
        'webhooks:manage' => 'Manage outbound webhook endpoints',
    ],

    'admin_default_scopes' => [
        'store:read',
        'catalog:read',
        'catalog:write',
        'customers:read',
        'customers:write',
        'cart:write',
        'checkout:write',
        'orders:read',
        'orders:write',
        'payments:read',
        'payments:write',
        'inventory:read',
        'inventory:write',
        'coupons:read',
        'coupons:write',
        'shipping:read',
        'shipping:write',
        'webhooks:manage',
    ],

    'customer_default_scopes' => [
        'store:read',
        'catalog:read',
        'cart:write',
        'checkout:write',
        'orders:read',
        'customers:read',
        'coupons:write',
        'shipping:read',
        'payments:read',
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound webhooks
    |--------------------------------------------------------------------------
    */

    'webhooks' => [
        'signature_header' => 'X-MGV-Signature',
        'timestamp_header' => 'X-MGV-Timestamp',
        'event_header' => 'X-MGV-Event',
        'delivery_header' => 'X-MGV-Delivery',
        'user_agent' => 'MGV-Commerce-Webhooks/1.0',
        'timeout_seconds' => 10,
        'max_attempts' => 8,
        'retry_backoff_seconds' => [60, 300, 900, 1800, 3600, 7200, 14400, 28800],
    ],

];
