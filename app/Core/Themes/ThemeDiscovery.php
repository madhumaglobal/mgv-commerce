<?php

namespace App\Core\Themes;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class ThemeDiscovery
{
    public function __construct(
        private readonly ThemeCompatibilityValidator $validator,
        private readonly string $themesPath,
    ) {}

    /**
     * @return Collection<string, ThemeManifest>
     */
    public function all(): Collection
    {
        if (! is_dir($this->themesPath)) {
            return collect();
        }

        $themes = collect();

        foreach (File::directories($this->themesPath) as $directory) {
            $id = basename($directory);
            $result = $this->validator->validate($directory, $id);

            if ($result->manifest instanceof ThemeManifest) {
                $themes->put($result->manifest->id, $result->manifest);
            }
        }

        return $themes->sortKeys();
    }

    public function find(string $identifier): ?ThemeManifest
    {
        $path = $this->themesPath.'/'.$identifier;

        if (! is_dir($path)) {
            return null;
        }

        $result = $this->validator->validate($path, $identifier);

        return $result->manifest;
    }
}
