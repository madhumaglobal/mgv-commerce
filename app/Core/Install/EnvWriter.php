<?php

namespace App\Core\Install;

use Illuminate\Support\Facades\File;

class EnvWriter
{
    public function __construct(
        private readonly ?string $path = null,
    ) {}

    public function path(): string
    {
        return $this->path ?? base_path('.env');
    }

    /**
     * Update selected keys in the .env file. Values are never logged.
     *
     * @param  array<string, scalar|null>  $values
     */
    public function set(array $values): void
    {
        $path = $this->path();

        if (! File::exists($path)) {
            $example = base_path('.env.example');
            if (File::exists($example)) {
                File::copy($example, $path);
            } else {
                File::put($path, '');
            }
        }

        $content = File::get($path);

        foreach ($values as $key => $value) {
            $content = $this->replaceKey($content, (string) $key, $this->encode((string) $key, $value));
        }

        File::put($path, $content);
    }

    private function encode(string $key, mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        $string = (string) $value;

        if ($string === '') {
            return '""';
        }

        if (preg_match('/\s|#|"|\'/', $string)) {
            return '"'.str_replace('"', '\"', $string).'"';
        }

        return $string;
    }

    private function replaceKey(string $content, string $key, string $encoded): string
    {
        $pattern = "/^{$key}=.*/m";

        if (preg_match($pattern, $content)) {
            return (string) preg_replace($pattern, $key.'='.$encoded, $content);
        }

        return rtrim($content).PHP_EOL.$key.'='.$encoded.PHP_EOL;
    }
}
