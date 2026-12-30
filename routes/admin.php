<?php

use App\Core\Admin\Http\Controllers\AppearanceController;
use App\Core\Admin\Http\Controllers\ExtensionController;
use App\Core\Admin\Http\Controllers\ThemeController;
use App\Core\Auth\Http\Controllers\Admin\AuthenticatedSessionController;
use App\Core\Auth\Http\Controllers\Admin\DashboardController;
use App\Core\Auth\Http\Controllers\Admin\EmailVerificationNotificationController;
use App\Core\Auth\Http\Controllers\Admin\EmailVerificationPromptController;
use App\Core\Auth\Http\Controllers\Admin\NewPasswordController;
use App\Core\Auth\Http\Controllers\Admin\PasswordResetLinkController;
use App\Core\Auth\Http\Controllers\Admin\ProfileController;
use App\Core\Auth\Http\Controllers\Admin\RoleController;
use App\Core\Auth\Http\Controllers\Admin\UserRoleController;
use App\Core\Auth\Http\Controllers\Admin\VerifyEmailController;
use App\Core\Auth\Http\Middleware\EnsureAdminAccess;
use App\Core\Auth\Http\Middleware\EnsurePermission;
use App\Core\Auth\Http\Middleware\EnsureUserIsActive;
use App\Core\Auth\Http\Middleware\RedirectIfAdminAuthenticated;
use App\Http\Controllers\Admin\MarketplaceCatalogController;
use App\Http\Controllers\Admin\ProBannerController;
use App\Http\Controllers\Admin\ProductLicenseController;
use App\Http\Controllers\Admin\ServicesController;
use App\Http\Controllers\Admin\SupportController;
use App\Modules\Brands\Http\Controllers\Admin\BrandController;
use App\Modules\Catalog\Http\Controllers\Admin\AttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\AttributeValueController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController;
use App\Modules\Catalog\Http\Controllers\Admin\WeightUnitController;
use App\Modules\Categories\Http\Controllers\Admin\CategoryController;
use App\Modules\Content\Http\Controllers\Admin\BannerController as ContentBannerController;
use App\Modules\Content\Http\Controllers\Admin\ContentPageController;
use App\Modules\Content\Http\Controllers\Admin\HomepageSectionController;
use App\Modules\Customers\Http\Controllers\Admin\CustomerController;
use App\Modules\Customers\Http\Controllers\Admin\CustomerGroupController;
use App\Modules\Inventory\Http\Controllers\Admin\InventoryItemController;
use App\Modules\Inventory\Http\Controllers\Admin\InventoryReportController;
use App\Modules\Orders\Http\Controllers\Admin\CounterSaleController;
use App\Modules\Orders\Http\Controllers\Admin\OrderController;
use App\Modules\Payments\Http\Controllers\Admin\CodPaymentController;
use App\Modules\Payments\Http\Controllers\Admin\PaymentGatewayController;
use App\Modules\Promotions\Http\Controllers\Admin\CouponController;
use App\Modules\Purchases\Http\Controllers\Admin\PurchaseController;
use App\Modules\Purchases\Http\Controllers\Admin\SupplierController;
use App\Modules\Reports\Http\Controllers\Admin\ReportController;
use App\Modules\Shipping\Http\Controllers\Admin\ShipmentController;
use App\Modules\Shipping\Http\Controllers\Admin\ShippingZoneController;
use App\Modules\Store\Http\Controllers\Admin\StoreSettingsController;
use App\Modules\Tax\Http\Controllers\Admin\TaxClassController;
use App\Modules\Tax\Http\Controllers\Admin\TaxRateController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('admin')->name('admin.')->group(function () {
    Route::middleware(RedirectIfAdminAuthenticated::class)->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

        Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.email');

        Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    });

    Route::middleware(['auth:web', EnsureUserIsActive::class.':web', EnsureAdminAccess::class])->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
        Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::middleware('verified')->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('dashboard', DashboardController::class);

            Route::get('services', [ServicesController::class, 'index'])->name('services.index');
            Route::get('license', [ProductLicenseController::class, 'index'])->name('license.index');
            Route::post('license', [ProductLicenseController::class, 'activate'])->name('license.activate');
            Route::post('license/remove', [ProductLicenseController::class, 'remove'])->name('license.remove');
            Route::post('pro-banner/dismiss', [ProBannerController::class, 'dismiss'])->name('pro-banner.dismiss');

            Route::get('support', [SupportController::class, 'index'])->name('support.index');
            Route::post('support/login', [SupportController::class, 'login'])->name('support.login');
            Route::post('support/connect', [SupportController::class, 'connect'])->name('support.connect');
            Route::get('support/callback', [SupportController::class, 'callback'])->name('support.callback');
            Route::post('support/logout', [SupportController::class, 'logout'])->name('support.logout');
            Route::get('support/tickets/new', [SupportController::class, 'create'])->name('support.create');
            Route::post('support/tickets', [SupportController::class, 'store'])->name('support.store');
            Route::get('support/tickets/{ticket}', [SupportController::class, 'show'])->name('support.show');
            Route::post('support/tickets/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');

            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

            Route::get('users', [UserRoleController::class, 'index'])
                ->middleware(EnsurePermission::class.':users.view')
                ->name('users.index');

            Route::get('users/{user}/roles', [UserRoleController::class, 'edit'])
                ->middleware(EnsurePermission::class.':users.assign-roles')
                ->name('users.roles.edit');
            Route::put('users/{user}/roles', [UserRoleController::class, 'update'])
                ->middleware(EnsurePermission::class.':users.assign-roles')
                ->name('users.roles.update');

            Route::patch('users/{user}/activation', [UserRoleController::class, 'toggleActive'])
                ->middleware(EnsurePermission::class.':users.deactivate')
                ->name('users.activation');

            Route::get('roles', [RoleController::class, 'index'])
                ->middleware(EnsurePermission::class.':roles.view')
                ->name('roles.index');

            Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
                ->middleware(EnsurePermission::class.':roles.manage')
                ->name('roles.edit');
            Route::put('roles/{role}', [RoleController::class, 'update'])
                ->middleware(EnsurePermission::class.':roles.manage')
                ->name('roles.update');

            Route::get('store/settings/{section?}', [StoreSettingsController::class, 'edit'])
                ->middleware(EnsurePermission::class.':store.settings.manage')
                ->whereIn('section', array_column(StoreSettingsController::SECTIONS, 'key'))
                ->name('store.settings.edit');
            Route::put('store/settings/{section}', [StoreSettingsController::class, 'update'])
                ->middleware(EnsurePermission::class.':store.settings.manage')
                ->whereIn('section', array_column(StoreSettingsController::SECTIONS, 'key'))
                ->name('store.settings.update');

            Route::get('themes', [ThemeController::class, 'index'])
                ->middleware(EnsurePermission::class.':themes.view')
                ->name('themes.index');
            Route::prefix('themes/appearance')
                ->middleware(EnsurePermission::class.':themes.manage')
                ->name('themes.appearance')
                ->group(function () {
                    Route::get('/', [AppearanceController::class, 'edit'])->name('');
                    Route::put('/', [AppearanceController::class, 'update'])->name('.update');
                    Route::delete('/', [AppearanceController::class, 'reset'])->name('.reset');
                    Route::post('preview', [AppearanceController::class, 'preview'])->name('.preview');
                });
            Route::post('themes/{theme}/activate', [ThemeController::class, 'activate'])
                ->middleware(EnsurePermission::class.':themes.manage')
                ->name('themes.activate');
            Route::post('themes/{theme}/deactivate', [ThemeController::class, 'deactivate'])
                ->middleware(EnsurePermission::class.':themes.manage')
                ->name('themes.deactivate');
            Route::post('themes/catalog/{slug}/install', [MarketplaceCatalogController::class, 'installTheme'])
                ->middleware(EnsurePermission::class.':themes.manage')
                ->where('slug', '[A-Za-z0-9\-_]+')
                ->name('themes.catalog.install');

            Route::get('extensions', [ExtensionController::class, 'index'])
                ->middleware(EnsurePermission::class.':extensions.view')
                ->name('extensions.index');
            Route::post('extensions/install', [ExtensionController::class, 'install'])
                ->middleware(EnsurePermission::class.':extensions.manage')
                ->name('extensions.install');
            Route::post('extensions/activate', [ExtensionController::class, 'activate'])
                ->middleware(EnsurePermission::class.':extensions.manage')
                ->name('extensions.activate');
            Route::post('extensions/deactivate', [ExtensionController::class, 'deactivate'])
                ->middleware(EnsurePermission::class.':extensions.manage')
                ->name('extensions.deactivate');
            Route::post('extensions/uninstall', [ExtensionController::class, 'uninstall'])
                ->middleware(EnsurePermission::class.':extensions.manage')
                ->name('extensions.uninstall');
            Route::post('extensions/catalog/{slug}/install', [MarketplaceCatalogController::class, 'installApp'])
                ->middleware(EnsurePermission::class.':extensions.manage')
                ->where('slug', '[A-Za-z0-9\-_]+')
                ->name('extensions.catalog.install');

            Route::middleware(EnsurePermission::class.':content.view')->prefix('content')->name('content.')->group(function () {
                Route::get('pages', [ContentPageController::class, 'index'])->name('pages.index');
                Route::get('pages/{page}/edit', [ContentPageController::class, 'edit'])->name('pages.edit');
                Route::get('banners', [ContentBannerController::class, 'index'])->name('banners.index');
                Route::get('banners/{banner}/edit', [ContentBannerController::class, 'edit'])->name('banners.edit');
                Route::get('sections', [HomepageSectionController::class, 'index'])->name('sections.index');
                Route::get('sections/{section}/edit', [HomepageSectionController::class, 'edit'])->name('sections.edit');
            });

            Route::middleware(EnsurePermission::class.':content.manage')->prefix('content')->name('content.')->group(function () {
                Route::get('pages/create', [ContentPageController::class, 'create'])->name('pages.create');
                Route::post('pages', [ContentPageController::class, 'store'])->name('pages.store');
                Route::put('pages/{page}', [ContentPageController::class, 'update'])->name('pages.update');
                Route::delete('pages/{page}', [ContentPageController::class, 'destroy'])->name('pages.destroy');
                Route::post('pages/reorder', [ContentPageController::class, 'reorder'])->name('pages.reorder');

                Route::get('banners/create', [ContentBannerController::class, 'create'])->name('banners.create');
                Route::post('banners', [ContentBannerController::class, 'store'])->name('banners.store');
                Route::put('banners/{banner}', [ContentBannerController::class, 'update'])->name('banners.update');
                Route::delete('banners/{banner}', [ContentBannerController::class, 'destroy'])->name('banners.destroy');
                Route::post('banners/reorder', [ContentBannerController::class, 'reorder'])->name('banners.reorder');

                Route::put('sections/{section}', [HomepageSectionController::class, 'update'])->name('sections.update');
                Route::post('sections/reorder', [HomepageSectionController::class, 'reorder'])->name('sections.reorder');
            });

            Route::middleware(EnsurePermission::class.':categories.view')->group(function () {
                Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
                Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
            });
            Route::middleware(EnsurePermission::class.':categories.manage')->group(function () {
                Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
                Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
                Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
                Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
            });

            Route::middleware(EnsurePermission::class.':brands.view')->group(function () {
                Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
                Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
            });
            Route::middleware(EnsurePermission::class.':brands.manage')->group(function () {
                Route::get('brands/create', [BrandController::class, 'create'])->name('brands.create');
                Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
                Route::put('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
                Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
            });

            Route::middleware(EnsurePermission::class.':catalog.view')->group(function () {
                Route::get('attributes', [AttributeController::class, 'index'])->name('attributes.index');
                Route::get('attributes/{attribute}/edit', [AttributeController::class, 'edit'])->name('attributes.edit');
            });
            Route::middleware(EnsurePermission::class.':catalog.manage')->group(function () {
                Route::get('attributes/create', [AttributeController::class, 'create'])->name('attributes.create');
                Route::post('attributes', [AttributeController::class, 'store'])->name('attributes.store');
                Route::put('attributes/{attribute}', [AttributeController::class, 'update'])->name('attributes.update');
                Route::delete('attributes/{attribute}', [AttributeController::class, 'destroy'])->name('attributes.destroy');
                Route::post('attributes/{attribute}/values', [AttributeValueController::class, 'store'])->name('attributes.values.store');
                Route::put('attributes/{attribute}/values/{value}', [AttributeValueController::class, 'update'])->name('attributes.values.update');
                Route::delete('attributes/{attribute}/values/{value}', [AttributeValueController::class, 'destroy'])->name('attributes.values.destroy');
            });

            Route::middleware(EnsurePermission::class.':products.view')->group(function () {
                Route::get('weight-units', [WeightUnitController::class, 'index'])->name('weight-units.index');
                Route::get('weight-units/{weightUnit}/edit', [WeightUnitController::class, 'edit'])->name('weight-units.edit');
                Route::get('products', [ProductController::class, 'index'])->name('products.index');
                Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
                Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            });
            Route::middleware(EnsurePermission::class.':products.manage')->group(function () {
                Route::get('weight-units/create', [WeightUnitController::class, 'create'])->name('weight-units.create');
                Route::post('weight-units', [WeightUnitController::class, 'store'])->name('weight-units.store');
                Route::put('weight-units/{weightUnit}', [WeightUnitController::class, 'update'])->name('weight-units.update');
                Route::delete('weight-units/{weightUnit}', [WeightUnitController::class, 'destroy'])->name('weight-units.destroy');
                Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
                Route::post('products', [ProductController::class, 'store'])->name('products.store');
                Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
                Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
                Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
                Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
                Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
                Route::post('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
                Route::post('products/{product}/variants/generate', [ProductController::class, 'generateVariants'])->name('products.variants.generate');
                Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');
                Route::post('products/{product}/images/{image}/primary', [ProductController::class, 'primaryImage'])->name('products.images.primary');
            });

            Route::middleware(EnsurePermission::class.':promotions.view')->prefix('promotions')->name('promotions.')->group(function () {
                Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
                Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
            });
            Route::middleware(EnsurePermission::class.':promotions.manage')->prefix('promotions')->name('promotions.')->group(function () {
                Route::get('coupons/create', [CouponController::class, 'create'])->name('coupons.create');
                Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
                Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
                Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
            });

            Route::middleware(EnsurePermission::class.':tax.view')->prefix('tax')->name('tax.')->group(function () {
                Route::get('classes', [TaxClassController::class, 'index'])->name('classes.index');
                Route::get('classes/{class}/edit', [TaxClassController::class, 'edit'])->name('classes.edit');
                Route::get('rates', [TaxRateController::class, 'index'])->name('rates.index');
                Route::get('rates/{rate}/edit', [TaxRateController::class, 'edit'])->name('rates.edit');
            });
            Route::middleware(EnsurePermission::class.':tax.manage')->prefix('tax')->name('tax.')->group(function () {
                Route::get('classes/create', [TaxClassController::class, 'create'])->name('classes.create');
                Route::post('classes', [TaxClassController::class, 'store'])->name('classes.store');
                Route::put('classes/{class}', [TaxClassController::class, 'update'])->name('classes.update');
                Route::delete('classes/{class}', [TaxClassController::class, 'destroy'])->name('classes.destroy');
                Route::get('rates/create', [TaxRateController::class, 'create'])->name('rates.create');
                Route::post('rates', [TaxRateController::class, 'store'])->name('rates.store');
                Route::put('rates/{rate}', [TaxRateController::class, 'update'])->name('rates.update');
                Route::delete('rates/{rate}', [TaxRateController::class, 'destroy'])->name('rates.destroy');
            });

            Route::middleware(EnsurePermission::class.':shipping.view')->prefix('shipping')->name('shipping.')->group(function () {
                Route::get('zones', [ShippingZoneController::class, 'index'])->name('zones.index');
                Route::get('zones/{zone}/edit', [ShippingZoneController::class, 'edit'])->name('zones.edit');
                Route::get('shipments', [ShipmentController::class, 'index'])->name('shipments.index');
                Route::get('shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
            });
            Route::middleware(EnsurePermission::class.':shipping.manage')->prefix('shipping')->name('shipping.')->group(function () {
                Route::get('zones/create', [ShippingZoneController::class, 'create'])->name('zones.create');
                Route::post('zones', [ShippingZoneController::class, 'store'])->name('zones.store');
                Route::put('zones/{zone}', [ShippingZoneController::class, 'update'])->name('zones.update');
                Route::delete('zones/{zone}', [ShippingZoneController::class, 'destroy'])->name('zones.destroy');
                Route::post('zones/{zone}/methods', [ShippingZoneController::class, 'storeMethod'])->name('zones.methods.store');
                Route::put('zones/{zone}/methods/{method}', [ShippingZoneController::class, 'updateMethod'])->name('zones.methods.update');
                Route::delete('zones/{zone}/methods/{method}', [ShippingZoneController::class, 'destroyMethod'])->name('zones.methods.destroy');
                Route::post('orders/{order}/shipments', [ShipmentController::class, 'store'])->name('orders.shipments.store');
                Route::put('shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
            });

            Route::prefix('customers')->name('customers.')->group(function () {
                Route::middleware(EnsurePermission::class.':customers.view')->group(function () {
                    Route::get('/', [CustomerController::class, 'index'])->name('index');
                    Route::get('groups', [CustomerGroupController::class, 'index'])->name('groups.index');
                });
                Route::middleware(EnsurePermission::class.':customers.manage')->group(function () {
                    Route::get('create', [CustomerController::class, 'create'])->name('create');
                    Route::post('/', [CustomerController::class, 'store'])->name('store');
                    Route::get('groups/create', [CustomerGroupController::class, 'create'])->name('groups.create');
                    Route::post('groups', [CustomerGroupController::class, 'store'])->name('groups.store');
                });
                Route::middleware(EnsurePermission::class.':customers.view')->group(function () {
                    Route::get('groups/{group}/edit', [CustomerGroupController::class, 'edit'])->name('groups.edit');
                    Route::get('{customer}', [CustomerController::class, 'show'])->name('show');
                });
                Route::middleware(EnsurePermission::class.':customers.manage')->group(function () {
                    Route::put('groups/{group}', [CustomerGroupController::class, 'update'])->name('groups.update');
                    Route::delete('groups/{group}', [CustomerGroupController::class, 'destroy'])->name('groups.destroy');
                    Route::put('{customer}', [CustomerController::class, 'update'])->name('update');
                    Route::delete('{customer}', [CustomerController::class, 'destroy'])->name('destroy');
                });
            });

            Route::middleware(EnsurePermission::class.':inventory.view')->prefix('inventory')->name('inventory.')->group(function () {
                Route::get('/', [InventoryItemController::class, 'index'])->name('items.index');
                Route::get('items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
                Route::get('reports', [InventoryReportController::class, 'index'])->name('reports.index');
                Route::get('movements', [InventoryReportController::class, 'movements'])->name('movements.index');
            });
            Route::middleware(EnsurePermission::class.':inventory.manage')->prefix('inventory')->name('inventory.')->group(function () {
                Route::post('ensure', [InventoryItemController::class, 'ensure'])->name('items.ensure');
                Route::post('items/{item}/adjust', [InventoryItemController::class, 'adjust'])->name('items.adjust');
            });

            Route::middleware(EnsurePermission::class.':purchases.manage')->group(function () {
                Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
                Route::get('purchases/products', [PurchaseController::class, 'products'])->name('purchases.products');
                Route::get('purchases/supplier', [PurchaseController::class, 'supplier'])->name('purchases.supplier');
                Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
                Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
                Route::resource('suppliers', SupplierController::class)->only(['create', 'store', 'edit', 'update']);
            });
            Route::middleware(EnsurePermission::class.':purchases.view')->group(function () {
                Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
                Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
                Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            });

            Route::middleware(EnsurePermission::class.':orders.manage')->prefix('counter-sale')->name('counter-sale.')->group(function () {
                Route::get('/', [CounterSaleController::class, 'create'])->name('create');
                Route::post('/', [CounterSaleController::class, 'store'])->name('store');
                Route::get('products', [CounterSaleController::class, 'products'])->name('products');
                Route::get('customer', [CounterSaleController::class, 'customer'])->name('customer');
                Route::post('quote', [CounterSaleController::class, 'quote'])->name('quote');
                Route::get('{order}/receipt', [CounterSaleController::class, 'receipt'])->name('receipt');
            });

            Route::prefix('orders')->name('orders.')->group(function () {
                Route::middleware(EnsurePermission::class.':orders.view')->group(function () {
                    Route::get('/', [OrderController::class, 'index'])->name('index');
                });
                Route::middleware(EnsurePermission::class.':orders.manage')->group(function () {
                    Route::get('create', [OrderController::class, 'create'])->name('create');
                    Route::get('products', [OrderController::class, 'products'])->name('products');
                    Route::post('/', [OrderController::class, 'store'])->name('store');
                });
                Route::middleware(EnsurePermission::class.':orders.view')->group(function () {
                    Route::get('{order}', [OrderController::class, 'show'])->name('show');
                    Route::get('{order}/invoice', [OrderController::class, 'invoice'])->name('invoice');
                });
                Route::middleware(EnsurePermission::class.':orders.manage')->group(function () {
                    Route::put('{order}/status', [OrderController::class, 'updateStatus'])->name('status');
                    Route::post('{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
                    Route::post('{order}/notes', [OrderController::class, 'storeNote'])->name('notes.store');
                });
                Route::middleware(EnsurePermission::class.':orders.refund')->group(function () {
                    Route::post('{order}/refund', [OrderController::class, 'refund'])->name('refund');
                });
            });

            Route::middleware(EnsurePermission::class.':reports.view')->prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [ReportController::class, 'index'])->name('index');
                Route::get('sales', [ReportController::class, 'sales'])->name('sales');
                Route::get('orders', [ReportController::class, 'orders'])->name('orders');
                Route::get('products', [ReportController::class, 'products'])->name('products');
                Route::get('customers', [ReportController::class, 'customers'])->name('customers');
                Route::get('coupons', [ReportController::class, 'coupons'])->name('coupons');
                Route::get('payments', [ReportController::class, 'payments'])->name('payments');
                Route::get('export/{report}', [ReportController::class, 'export'])->name('export');
            });

            Route::middleware(EnsurePermission::class.':payments.view')->prefix('payments')->name('payments.')->group(function () {
                Route::get('gateways', [PaymentGatewayController::class, 'index'])->name('gateways.index');
                Route::get('gateways/{gateway}/edit', [PaymentGatewayController::class, 'edit'])->name('gateways.edit');
                Route::get('cod', [CodPaymentController::class, 'index'])->name('cod.index');
                Route::get('cod/settlements', [CodPaymentController::class, 'settlements'])->name('cod.settlements');
            });
            Route::middleware(EnsurePermission::class.':payments.manage')->prefix('payments')->name('payments.')->group(function () {
                Route::put('gateways/{gateway}', [PaymentGatewayController::class, 'update'])->name('gateways.update');
                Route::post('cod/{payment}/collect', [CodPaymentController::class, 'collect'])->name('cod.collect');
                Route::post('cod/{payment}/settle', [CodPaymentController::class, 'settle'])->name('cod.settle');
            });
        });
    });
});
