<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class ExtensionDiscovery
{
    /** @var Collection<string, ExtensionManifest>|null */
    private ?Collection $cache = null;

    public function __construct(
        private readonly ExtensionManifestValidator $validator,
        private readonly string $extensionsPath,
    ) {}

    /**
     * Discover trusted packages under extensions/{vendor}/{name}.
     *
     * @return Collection<string, ExtensionManifest>
     */
    public function all(): Collection
    {
        if ($this->cache instanceof Collection) {
            return $this->cache;
        }

        if (! is_dir($this->extensionsPath)) {
            return $this->cache = collect();
        }

        $found = collect();

        foreach (File::directories($this->extensionsPath) as $vendorDir) {
            foreach (File::directories($vendorDir) as $packageDir) {
                $manifestPath = $packageDir.'/extension.json';

                if (! is_file($manifestPath)) {
                    continue;
                }

                $manifest = $this->validator->parse($manifestPath, $packageDir);

                if ($found->has($manifest->id)) {
                    /** @var ExtensionManifest $existing */
                    $existing = $found->get($manifest->id);
                    throw ExtensionException::duplicateIdentifier($manifest->id, $existing->path, $manifest->path);
                }

                $found->put($manifest->id, $manifest);
            }
        }

        return $this->cache = $found->sortKeys();
    }

    public function find(string $identifier): ?ExtensionManifest
    {
        return $this->all()->get($identifier);
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}
