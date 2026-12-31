<?php

use App\Core\Auth\Services\PermissionRegistrar;
use App\Core\Configuration\ConfigurationManager;
use App\Core\Configuration\StoreConfiguration;
use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Health\Checks\ApplicationHealthCheck;
use App\Core\Health\Checks\ConfigurationHealthCheck;
use App\Core\Health\Checks\DatabaseHealthCheck;
use App\Core\Health\Checks\ModulesHealthCheck;
use App\Core\Health\HealthCheckManager;
use App\Core\Install\InstallationLock;
use App\Core\Install\Installer;
use App\Core\Logging\ActivityLogger;
use App\Core\Modules\ModuleManager;
use App\Core\Modules\ModuleRegistry;
use App\Core\Modules\ServiceProtection;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Core\Themes\ThemeCompatibilityValidator;
use App\Core\Themes\ThemeDiscovery;
use App\Core\Themes\ThemeManager;
use App\Core\Version\ApplicationVersion;
use App\Modules\Api\Providers\ApiServiceProvider;
use App\Modules\Brands\Contracts\BrandRepositoryContract;
use App\Modules\Brands\Providers\BrandsServiceProvider;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Providers\CartServiceProvider;
use App\Modules\Cart\Services\CartCalculator;
use App\Modules\Cart\Services\CartManager;
use App\Modules\Catalog\Contracts\AttributeFilterContract;
use App\Modules\Catalog\Contracts\AttributeRepositoryContract;
use App\Modules\Catalog\Contracts\ProductRepositoryContract;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Providers\CatalogServiceProvider;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Categories\Providers\CategoriesServiceProvider;
use App\Modules\Checkout\Contracts\CheckoutServiceContract;
use App\Modules\Checkout\Contracts\CheckoutTotalsCalculatorContract;
use App\Modules\Checkout\Providers\CheckoutServiceProvider;
use App\Modules\Checkout\Services\CheckoutService;
use App\Modules\Content\Contracts\BannerRepositoryContract;
use App\Modules\Content\Contracts\ContentPageRepositoryContract;
use App\Modules\Content\Contracts\HomepageSectionRepositoryContract;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Content\Providers\ContentServiceProvider;
use App\Modules\Customers\Providers\CustomersServiceProvider;
use App\Modules\Inventory\Providers\InventoryServiceProvider;
use App\Modules\Orders\Providers\OrdersServiceProvider;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Providers\PaymentsServiceProvider;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Contracts\CouponRedemptionContract;
use App\Modules\Promotions\Contracts\CouponReportContract;
use App\Modules\Promotions\Contracts\CouponRepositoryContract;
use App\Modules\Promotions\Providers\PromotionsServiceProvider;
use App\Modules\Purchases\Providers\PurchasesServiceProvider;
use App\Modules\Reports\Providers\ReportsServiceProvider;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Contracts\ShippingZoneRepositoryContract;
use App\Modules\Shipping\Providers\ShippingServiceProvider;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Providers\StoreServiceProvider;
use App\Modules\Store\Services\StoreSettingsService;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Contracts\TaxClassRepositoryContract;
use App\Modules\Tax\Contracts\TaxRateRepositoryContract;
use App\Modules\Tax\Providers\TaxServiceProvider;

/**
 * MGV Commerce platform configuration.
 *
 * Store settings, module registry defaults, versioning, health, and activity logging.
 * Runtime overrides are managed via App\Core\Configuration\ConfigurationManager.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Application branding
    |--------------------------------------------------------------------------
    */

    'name' => env('MGV_APP_NAME', 'MGV Commerce'),

    'vendor' => 'Madhuma Global Ventures Pvt. Ltd.',

    /*
    |--------------------------------------------------------------------------
    | Application version
    |--------------------------------------------------------------------------
    |
    | Prefer the VERSION file at the project root when present. This value is
    | the fallback used by ApplicationVersion.
    |
    */

    'version' => env('MGV_VERSION', '0.6.0'),

    /*
    |--------------------------------------------------------------------------
    | Centralized store configuration
    |--------------------------------------------------------------------------
    */

    'store' => [
        'name' => env('MGV_STORE_NAME', 'MGV Store'),
        'email' => env('MGV_STORE_EMAIL', 'store@example.com'),
        'currency' => env('MGV_STORE_CURRENCY', 'USD'),
        'currency_symbol' => env('MGV_STORE_CURRENCY_SYMBOL', '$'),
        'locale' => env('MGV_STORE_LOCALE', 'en'),
        'timezone' => env('MGV_STORE_TIMEZONE', 'UTC'),
        'country' => env('MGV_STORE_COUNTRY', 'US'),
        'url' => env('MGV_STORE_URL', env('APP_URL', 'http://localhost')),
        'default_logo' => 'brand/madhuma-global-logo.webp',
        'default_logo_on_dark' => 'brand/madhuma-global-logo-white.webp',
        'default_favicon' => 'favicon.ico',
    ],

    /*
    |--------------------------------------------------------------------------
    | Active theme (storefront)
    |--------------------------------------------------------------------------
    */

    'theme' => env('MGV_THEME', 'default'),

    'themes' => [
        'path' => env('MGV_THEMES_PATH', base_path('themes')),
        'fallback' => env('MGV_THEME_FALLBACK', 'default'),
        /*
         * Canonical storefront views. Themes may omit these when the fallback
         * theme provides them (checked by ThemeCompatibilityValidator).
         */
        'required_views' => [
            'layouts.storefront',
            'pages.home',
            'pages.products.index',
            'pages.products.show',
            'pages.categories.index',
            'pages.categories.show',
            'pages.brands.index',
            'pages.brands.show',
            'pages.cart',
            'pages.checkout',
            'pages.checkout-payment',
            'pages.checkout-payment-result',
            'pages.checkout-confirmation',
            'pages.checkout-razorpay',
            'pages.checkout-stripe',
            'pages.contact',
            'pages.content.show',
            'pages.search',
            'pages.account.login',
            'pages.account.register',
            'pages.account.profile',
            'pages.account.dashboard',
            'pages.account.addresses',
            'pages.account.forgot-password',
            'pages.account.reset-password',
            'pages.account.verify-email',
            'pages.account-orders',
            'pages.account-order-show',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Extensions (trusted Composer path packages)
    |--------------------------------------------------------------------------
    |
    | Packages live under extensions/{vendor}/{name} with extension.json and
    | composer type "mgv-extension". There is no marketplace upload installer.
    |
    */

    'extensions' => [
        'path' => env('MGV_EXTENSIONS_PATH', base_path('extensions')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Module registry
    |--------------------------------------------------------------------------
    |
    | Each module must declare a unique identifier. Duplicate identifiers are
    | rejected at registration time. Required modules cannot be disabled.
    |
    */

    'modules' => [

        'store' => [
            'name' => 'Store',
            'identifier' => 'store',
            'version' => '1.0.0',
            'description' => 'Store identity, locale, currency, and core store settings.',
            'dependencies' => [],
            'enabled' => true,
            'required' => true,
            'provider' => StoreServiceProvider::class,
        ],

        'categories' => [
            'name' => 'Categories',
            'identifier' => 'categories',
            'version' => '1.0.0',
            'description' => 'Category taxonomy for merchandising.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => CategoriesServiceProvider::class,
        ],

        'brands' => [
            'name' => 'Brands',
            'identifier' => 'brands',
            'version' => '1.0.0',
            'description' => 'Brand entities and product association.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => BrandsServiceProvider::class,
        ],

        'catalog' => [
            'name' => 'Catalog',
            'identifier' => 'catalog',
            'version' => '1.0.0',
            'description' => 'Products, variants, attributes, and catalog media.',
            'dependencies' => ['store', 'categories', 'brands'],
            'enabled' => true,
            'required' => true,
            'provider' => CatalogServiceProvider::class,
        ],

        'content' => [
            'name' => 'Content',
            'identifier' => 'content',
            'version' => '1.0.0',
            'description' => 'Static pages, banners, and predefined homepage sections.',
            'dependencies' => ['store', 'catalog', 'categories', 'brands'],
            'enabled' => true,
            'required' => true,
            'provider' => ContentServiceProvider::class,
        ],

        'inventory' => [
            'name' => 'Inventory',
            'identifier' => 'inventory',
            'version' => '1.0.0',
            'description' => 'Stock levels, reservations, and adjustments.',
            'dependencies' => ['catalog'],
            'enabled' => true,
            'required' => true,
            'provider' => InventoryServiceProvider::class,
        ],

        'customers' => [
            'name' => 'Customers',
            'identifier' => 'customers',
            'version' => '1.0.0',
            'description' => 'Customer accounts and addresses.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => CustomersServiceProvider::class,
        ],

        'promotions' => [
            'name' => 'Promotions',
            'identifier' => 'promotions',
            'version' => '1.0.0',
            'description' => 'Coupons and promotional pricing rules.',
            'dependencies' => ['catalog'],
            'enabled' => true,
            'required' => true,
            'provider' => PromotionsServiceProvider::class,
        ],

        'tax' => [
            'name' => 'Tax',
            'identifier' => 'tax',
            'version' => '1.0.0',
            'description' => 'Tax classes, rates, and address-based calculation.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => TaxServiceProvider::class,
        ],

        'cart' => [
            'name' => 'Cart',
            'identifier' => 'cart',
            'version' => '1.0.0',
            'description' => 'Shopping cart lines and quote totals.',
            'dependencies' => ['catalog', 'customers', 'promotions', 'shipping', 'tax'],
            'enabled' => true,
            'required' => true,
            'provider' => CartServiceProvider::class,
        ],

        'payments' => [
            'name' => 'Payments',
            'identifier' => 'payments',
            'version' => '1.0.0',
            'description' => 'Payment orchestration and gateway contracts.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => PaymentsServiceProvider::class,
        ],

        'shipping' => [
            'name' => 'Shipping',
            'identifier' => 'shipping',
            'version' => '1.0.0',
            'description' => 'Shipping methods and carrier contracts.',
            'dependencies' => ['store'],
            'enabled' => true,
            'required' => true,
            'provider' => ShippingServiceProvider::class,
        ],

        'orders' => [
            'name' => 'Orders',
            'identifier' => 'orders',
            'version' => '1.0.0',
            'description' => 'Order aggregate, statuses, and line items.',
            'dependencies' => ['catalog', 'customers', 'payments', 'shipping', 'inventory', 'tax'],
            'enabled' => true,
            'required' => true,
            'provider' => OrdersServiceProvider::class,
        ],

        'checkout' => [
            'name' => 'Checkout',
            'identifier' => 'checkout',
            'version' => '1.0.0',
            'description' => 'Checkout orchestration and place-order flow.',
            'dependencies' => ['cart', 'customers', 'shipping', 'payments', 'orders', 'inventory', 'tax'],
            'enabled' => true,
            'required' => true,
            'provider' => CheckoutServiceProvider::class,
        ],

        'purchases' => [
            'name' => 'Purchases',
            'identifier' => 'purchases',
            'version' => '1.0.0',
            'description' => 'Suppliers and stock purchases.',
            'dependencies' => ['catalog', 'inventory'],
            'enabled' => true,
            'required' => true,
            'provider' => PurchasesServiceProvider::class,
        ],

        'reports' => [
            'name' => 'Reports',
            'identifier' => 'reports',
            'version' => '1.0.0',
            'description' => 'Read-only commerce reporting and exports.',
            'dependencies' => ['orders'],
            'enabled' => true,
            'required' => false,
            'provider' => ReportsServiceProvider::class,
        ],

        'api' => [
            'name' => 'API',
            'identifier' => 'api',
            'version' => '1.0.0',
            'description' => 'Versioned REST API, token auth, scopes, and outbound webhooks.',
            'dependencies' => [
                'store',
                'catalog',
                'categories',
                'brands',
                'customers',
                'cart',
                'checkout',
                'orders',
                'payments',
                'inventory',
                'promotions',
                'shipping',
            ],
            'enabled' => true,
            'required' => false,
            'provider' => ApiServiceProvider::class,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Protected core service bindings
    |--------------------------------------------------------------------------
    |
    | These container abstracts cannot be silently rebound by modules.
    |
    */

    'protected_services' => [
        ModuleRegistry::class,
        ModuleManager::class,
        ConfigurationManager::class,
        StoreConfiguration::class,
        ApplicationVersion::class,
        ExtensionManagerContract::class,
        HealthCheckManager::class,
        ActivityLogger::class,
        ServiceProtection::class,
        Installer::class,
        InstallationLock::class,
        PermissionRegistrar::class,
        StoreSettingsContract::class,
        StoreSettingsService::class,
        CategoryRepositoryContract::class,
        BrandRepositoryContract::class,
        AttributeRepositoryContract::class,
        AttributeFilterContract::class,
        ProductRepositoryContract::class,
        StorefrontCatalogContract::class,
        StockAvailabilityContract::class,
        ContentPageRepositoryContract::class,
        BannerRepositoryContract::class,
        HomepageSectionRepositoryContract::class,
        StorefrontContentContract::class,
        ThemeManager::class,
        ThemeManagerContract::class,
        ThemeCompatibilityValidator::class,
        ThemeDiscovery::class,
        CouponApplicatorContract::class,
        CouponRedemptionContract::class,
        CouponRepositoryContract::class,
        CouponReportContract::class,
        TaxCalculatorContract::class,
        TaxClassRepositoryContract::class,
        TaxRateRepositoryContract::class,
        ShippingEstimateContract::class,
        ShippingZoneRepositoryContract::class,
        CheckoutTotalsCalculatorContract::class,
        CheckoutServiceContract::class,
        CheckoutService::class,
        PaymentOrchestratorContract::class,
        PaymentProcessorContract::class,
        PaymentGatewayRegistryContract::class,
        CartManagerContract::class,
        CartManager::class,
        CartCalculator::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Shipping estimates
    |--------------------------------------------------------------------------
    */

    'shipping' => [
        'flat_rate' => env('MGV_SHIPPING_FLAT_RATE', '5.0000'),
        'free_from' => env('MGV_SHIPPING_FREE_FROM', '100.0000'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Activity logging
    |--------------------------------------------------------------------------
    */

    'activity' => [
        'channel' => env('MGV_ACTIVITY_CHANNEL', 'mgv'),
        'database' => env('MGV_ACTIVITY_DATABASE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Health checks
    |--------------------------------------------------------------------------
    */

    'health' => [
        'checks' => [
            ApplicationHealthCheck::class,
            DatabaseHealthCheck::class,
            ModulesHealthCheck::class,
            ConfigurationHealthCheck::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Runtime configuration storage
    |--------------------------------------------------------------------------
    */

    'runtime_config_path' => storage_path('app/mgv/runtime.json'),

    'inventory' => [
        'low_stock_threshold' => (int) env('MGV_LOW_STOCK_THRESHOLD', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Installation wizard
    |--------------------------------------------------------------------------
    */

    'install' => [
        'php_version' => '8.3.0',
        'lock_path' => storage_path('app/mgv/installed.lock'),
        'extensions' => [
            'bcmath',
            'ctype',
            'curl',
            'dom',
            'fileinfo',
            'filter',
            'hash',
            'mbstring',
            'openssl',
            'pcre',
            'pdo',
            'session',
            'tokenizer',
            'xml',
            'zip',
        ],
        'database_extensions' => [
            'pdo_mysql',
            'pdo_sqlite',
        ],
        'writable_paths' => [
            'storage',
            'storage/app',
            'storage/framework',
            'storage/logs',
            'bootstrap/cache',
            'public/uploads',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Upgrades
    |--------------------------------------------------------------------------
    */

    'upgrade' => [
        'log_path' => storage_path('logs/mgv-upgrade.log'),
    ],

    /*
    |--------------------------------------------------------------------------
    | In-app updates
    |--------------------------------------------------------------------------
    |
    | One-click updates download the published release archive from this
    | repository. The product page notice still comes from Madhuma Global.
    |
    */

    'update' => [
        'repository' => 'madhumaglobal/mgv-commerce',
    ],

];
