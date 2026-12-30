<?php

namespace App\Core\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class InstallationLock
{
    public function __construct(
        private readonly ?string $path = null,
    ) {}

    public function path(): string
    {
        return $this->path ?? storage_path('app/mgv/installed.lock');
    }

    public function exists(): bool
    {
        return File::exists($this->path());
    }

    public function installed(): bool
    {
        if (! $this->exists()) {
            return false;
        }

        $payload = $this->read();

        return is_array($payload)
            && isset($payload['lock'])
            && is_string($payload['lock'])
            && $payload['lock'] !== '';
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function create(array $meta = []): string
    {
        $token = Str::random(64);

        $payload = array_merge([
            'installed_at' => now()->toIso8601String(),
            'version' => config('mgv.version', '0.0.0'),
            'app' => config('mgv.name', 'MGV Commerce'),
        ], $meta, [
            // Store only a hash of the lock token on disk.
            'lock' => hash('sha256', $token),
        ]);

        $directory = dirname($this->path());

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put(
            $this->path(),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL
        );

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(): ?array
    {
        if (! $this->exists()) {
            return null;
        }

        $decoded = json_decode(File::get($this->path()), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function remove(): void
    {
        if ($this->exists()) {
            File::delete($this->path());
        }
    }

    /**
     * Merge metadata into the existing lock without rotating the lock hash.
     *
     * @param  array<string, mixed>  $meta
     */
    public function updateMeta(array $meta): void
    {
        if (! $this->installed()) {
            throw new RuntimeException('Cannot update installation lock before install completes.');
        }

        $payload = array_merge($this->read() ?? [], $meta);

        File::put(
            $this->path(),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL
        );
    }
}
