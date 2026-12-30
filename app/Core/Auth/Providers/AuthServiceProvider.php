<?php

namespace App\Core\Auth\Providers;

use App\Core\Auth\Models\Role;
use App\Core\Auth\Policies\RolePolicy;
use App\Core\Auth\Policies\UserPolicy;
use App\Core\Auth\Services\PermissionRegistrar;
use App\Models\User;
use App\Modules\Customers\Models\Customer;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PermissionRegistrar::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(app_path('Core/Auth/Database/Migrations'));

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        $this->app->make(PermissionRegistrar::class)->register();

        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $route = $notifiable instanceof Customer
                ? 'customer.verification.verify'
                : 'admin.verification.verify';

            return URL::temporarySignedRoute(
                $route,
                now()->addMinutes(60),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );
        });
    }
}
