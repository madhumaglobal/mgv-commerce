<?php

namespace App\Core\Extensions\Http\Controllers;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExtensionAssetController extends Controller
{
    public function __construct(private readonly ExtensionManagerContract $extensions) {}

    public function show(string $vendor, string $package, string $path): BinaryFileResponse
    {
        $identifier = $vendor.'/'.$package;

        if (! $this->extensions->isActive($identifier)) {
            abort(404);
        }

        $manifest = $this->extensions->find($identifier);

        if (! $manifest) {
            abort(404);
        }

        $path = str_replace(['..', '\\'], '', $path);
        $absolute = realpath($manifest->path.'/'.ltrim($path, '/'));
        $root = realpath($manifest->path);

        if ($absolute === false || $root === false || ! str_starts_with($absolute, $root.DIRECTORY_SEPARATOR) || ! is_file($absolute)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));

        // SVG can embed script; never serve as image/svg+xml from extension packages.
        if ($extension === 'svg') {
            abort(404);
        }

        $mime = match ($extension) {
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'woff2' => 'font/woff2',
            default => 'application/octet-stream',
        };

        return Response::file($absolute, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
