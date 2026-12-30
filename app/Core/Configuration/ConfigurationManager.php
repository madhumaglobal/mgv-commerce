<?php

namespace App\Core\Configuration;

use App\Core\Events\ConfigurationUpdated;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

class ConfigurationManager
{
    /** @var array<string, mixed> */
    private array $runtime = [];

    private bool $loaded = false;

    public function __construct(
        private readonly Dispatcher $events,
        private readonly ?string $path = null,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureLoaded();

        if (Arr::has($this->runtime, $key)) {
            return Arr::get($this->runtime, $key);
        }

        return config('mgv.'.$key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        $this->ensureLoaded();

        Arr::set($this->runtime, $key, $value);
        $this->persist();

        // Keep Laravel config in sync for the current request lifecycle.
        config(["mgv.{$key}" => $value]);

        $this->events->dispatch(new ConfigurationUpdated($key, $value));
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $this->ensureLoaded();

        return array_replace_recursive(config('mgv', []), $this->runtime);
    }

    public function has(string $key): bool
    {
        $this->ensureLoaded();

        return Arr::has($this->runtime, $key) || config()->has('mgv.'.$key);
    }

    /**
     * @return array<string, mixed>
     */
    public function runtimeOverrides(): array
    {
        $this->ensureLoaded();

        return $this->runtime;
    }

    public function forget(string $key): void
    {
        $this->ensureLoaded();

        Arr::forget($this->runtime, $key);
        $this->persist();
    }

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $path = $this->storagePath();

        if (is_string($path) && File::exists($path)) {
            $decoded = json_decode(File::get($path), true);
            $this->runtime = is_array($decoded) ? $decoded : [];
        }

        $this->loaded = true;
    }

    private function persist(): void
    {
        // Keep overrides in memory during automated tests to avoid shared file side effects.
        if (app()->environment('testing') && ! config('mgv.persist_runtime_in_tests', false)) {
            return;
        }

        $path = $this->storagePath();

        if ($path === null) {
            return;
        }

        $directory = dirname($path);

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put(
            $path,
            json_encode($this->runtime, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL
        );
    }

    private function storagePath(): ?string
    {
        return $this->path ?? config('mgv.runtime_config_path');
    }
}
