<?php

/**
 * Router for PHP's built-in server when the project folder is the web root.
 * Usage: php -S 127.0.0.1:8090 router.php
 */
$uri = urldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$root = __DIR__;

if (str_contains($uri, '..')
    || preg_match('#^/(?:app|bootstrap|config|database|docs|extensions|node_modules|resources|routes|scripts|tests|themes|vendor)(?:/|$)#i', $uri) === 1
    || preg_match('#^/storage/(?:app|framework|logs)(?:/|$)#i', $uri) === 1
    || preg_match('#^/(?:\.env(?:\..*)?|\.gitignore|\.htaccess|artisan|composer\.(?:json|lock)|package(?:-lock)?\.json|phpunit\.xml|router\.php|vite\.config\.js|VERSION|.*\.md)$#i', $uri) === 1
) {
    http_response_code(403);
    echo 'Forbidden';

    return true;
}

$publicFile = $root.'/public'.$uri;

if ($uri !== '/' && is_file($publicFile)) {
    $extension = strtolower((string) pathinfo($publicFile, PATHINFO_EXTENSION));
    $mime = match ($extension) {
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'map' => 'application/json; charset=UTF-8',
        default => mime_content_type($publicFile) ?: 'application/octet-stream',
    };

    header('Content-Type: '.$mime);
    readfile($publicFile);

    return true;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require $root.'/index.php';
