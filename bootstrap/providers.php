<?php

use App\Core\Auth\Providers\AuthServiceProvider;
use App\Core\Install\InstallServiceProvider;
use App\Core\Providers\CoreServiceProvider;
use App\Providers\AppServiceProvider;

return [
    CoreServiceProvider::class,
    AuthServiceProvider::class,
    InstallServiceProvider::class,
    AppServiceProvider::class,
];
