<?php

use App\Core\Install\SharedHostingBootstrap;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require_once __DIR__.'/../app/Core/Install/SharedHostingBootstrap.php';

$bootstrap = SharedHostingBootstrap::prepare(dirname(__DIR__));

if (! $bootstrap['ok']) {
    if (! headers_sent()) {
        http_response_code($bootstrap['status']);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    echo $bootstrap['message'];
    exit(1);
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
