<?php

namespace App\Modules\Customers\Providers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Customers\Contracts\CustomerAddressBookContract;
use App\Modules\Customers\Contracts\CustomerGroupRepositoryContract;
use App\Modules\Customers\Contracts\CustomerRepositoryContract;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Services\CustomerAccountPolicy;
use App\Modules\Customers\Services\CustomerAddressBookService;
use App\Modules\Customers\Services\CustomerGroupService;
use App\Modules\Customers\Services\CustomerService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\URL;

class CustomersServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->safeSingleton(CustomerAccountPolicy::class, CustomerAccountPolicy::class);
        $this->safeSingleton(CustomerService::class, CustomerService::class);
        $this->safeSingleton(CustomerRepositoryContract::class, fn ($app) => $app->make(CustomerService::class));
        $this->safeSingleton(CustomerAddressBookService::class, CustomerAddressBookService::class);
        $this->safeSingleton(CustomerAddressBookContract::class, fn ($app) => $app->make(CustomerAddressBookService::class));
        $this->safeSingleton(CustomerGroupService::class, CustomerGroupService::class);
        $this->safeSingleton(CustomerGroupRepositoryContract::class, fn ($app) => $app->make(CustomerGroupService::class));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Modules/Customers/Database/Migrations'));

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            if ($notifiable instanceof Customer) {
                return URL::route('customer.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }

            return URL::route('admin.password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
