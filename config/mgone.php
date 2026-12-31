<?php

return [
    'vendor_name' => env('MGONE_VENDOR_NAME', 'Madhuma Global'),
    'vendor_icon' => 'brand/mg-icon.webp',
    'vendor_url' => rtrim((string) env('MGONE_VENDOR_URL', 'https://madhumaglobal.com'), '/'),
    'api_url' => rtrim((string) env('MGONE_API_URL', 'https://madhumaglobal.com/api/v1'), '/'),
    'product_code' => 'mgv-commerce',
    'timeout' => (int) env('MGONE_TIMEOUT', 15),
    'detect_browser_urls' => (bool) env('MGONE_DETECT_BROWSER_URLS', false),
    'validate_cache_seconds' => (int) env('MGONE_PRO_CACHE_SECONDS', 86400),
    'offline_grace_seconds' => (int) env('MGONE_PRO_GRACE_SECONDS', 604800),
    'phone_home_in_tests' => false,
    'installation_store_path' => storage_path('app/mgv/installation.json'),
];
