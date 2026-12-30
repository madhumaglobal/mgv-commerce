<?php

use App\Core\Install\SharedHostingBootstrap;

/**
 * Front controller for a domain whose document root is this project folder.
 * Shared hosting can unzip the package into public_html and open the domain.
 */
$root = __DIR__;

require_once $root.'/app/Core/Install/SharedHostingBootstrap.php';

$result = SharedHostingBootstrap::prepare($root);

if (! $result['ok']) {
    if (! headers_sent()) {
        http_response_code($result['status']);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    echo $result['message'];
    exit(1);
}

require $root.'/public/index.php';
