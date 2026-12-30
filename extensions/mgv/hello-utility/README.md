# mgv/hello-utility

Example **utility** extension for MGV Commerce.

## Install (trusted Composer path)

From the commerce root:

```bash
composer require mgv/hello-utility:@dev
php artisan extension:install mgv/hello-utility
php artisan extension:activate mgv/hello-utility
```

Or use the admin **Extensions** screen after the package is Composer-installed.

## What it demonstrates

- `extension.json` manifest + `composer.json` type `mgv-extension`
- Service provider registration
- Extension-owned migration (`ext_hello_messages`)
- Config merge under `config('extensions.mgv.hello-utility')`
- Asset declaration (`resources/assets/hello.css`)
- Optional demo route: `GET /extensions/hello-utility`
