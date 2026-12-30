<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use Illuminate\Support\Facades\View;

class ExtensionAssetRegistrar
{
    /**
     * @param  iterable<ExtensionManifest>  $manifests
     */
    public function register(iterable $manifests): void
    {
        $css = [];
        $js = [];

        foreach ($manifests as $manifest) {
            foreach ($manifest->cssEntries() as $entry) {
                $url = $this->publicUrl($manifest, $entry);
                if ($url !== null) {
                    $css[] = $url;
                }
            }
            foreach ($manifest->jsEntries() as $entry) {
                $url = $this->publicUrl($manifest, $entry);
                if ($url !== null) {
                    $js[] = $url;
                }
            }

            $viewsPath = $manifest->path.'/resources/views';
            if (is_dir($viewsPath)) {
                View::addNamespace(str_replace('/', '.', $manifest->id), $viewsPath);
            }
        }

        View::share('mgvExtensionCss', array_values(array_unique($css)));
        View::share('mgvExtensionJs', array_values(array_unique($js)));
    }

    private function publicUrl(ExtensionManifest $manifest, string $entry): ?string
    {
        if (str_starts_with($entry, 'http://') || str_starts_with($entry, 'https://')) {
            return $entry;
        }

        if (str_starts_with($entry, '/')) {
            return $entry;
        }

        $absolute = $manifest->path.'/'.ltrim($entry, '/');

        if (! is_file($absolute)) {
            return null;
        }

        [$vendor, $package] = array_pad(explode('/', $manifest->id, 2), 2, null);

        if ($vendor === null || $package === null) {
            return null;
        }

        return route('extensions.assets', [
            'vendor' => $vendor,
            'package' => $package,
            'path' => ltrim($entry, '/'),
        ]);
    }
}
