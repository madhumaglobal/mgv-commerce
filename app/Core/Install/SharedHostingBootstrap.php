<?php

namespace App\Core\Install;

/**
 * Prepares a fresh upload before Composer or Laravel boot.
 *
 * Shared hosting often points the domain at the project folder. This class
 * must stay independent of the Composer autoloader so a missing vendor
 * directory can still produce a readable error.
 */
class SharedHostingBootstrap
{
    public const MIN_PHP = '8.3.0';

    /**
     * @var list<string>
     */
    private const WRITABLE_DIRECTORIES = [
        'storage',
        'storage/app',
        'storage/app/mgv',
        'storage/app/public',
        'public/uploads',
        'storage/framework',
        'storage/framework/cache',
        'storage/framework/cache/data',
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/logs',
        'bootstrap/cache',
    ];

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    public static function prepare(string $root): array
    {
        $root = rtrim($root, DIRECTORY_SEPARATOR);

        if (version_compare(PHP_VERSION, self::MIN_PHP, '<')) {
            return self::fail(
                503,
                'MGV Commerce needs PHP '.self::MIN_PHP.' or newer. This server is running PHP '.PHP_VERSION.'.',
            );
        }

        if (! is_file($root.'/vendor/autoload.php')) {
            return self::fail(
                503,
                'MGV Commerce is missing the vendor folder. Upload a release package that already includes vendor/, or run composer install --no-dev --optimize-autoloader in the project folder.',
            );
        }

        if (! is_file($root.'/public/index.php')) {
            return self::fail(
                503,
                'MGV Commerce is missing public/index.php. Upload the complete release package and try again.',
            );
        }

        foreach (self::WRITABLE_DIRECTORIES as $directory) {
            $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $directory);

            if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
                return self::fail(
                    503,
                    'MGV Commerce could not create '.$directory.'. Make the project folder writable and reload this page.',
                );
            }
        }

        $environment = self::ensureEnvironmentFile($root);

        if (! $environment['ok']) {
            return $environment;
        }

        return self::ensureApplicationKey($root);
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private static function ensureEnvironmentFile(string $root): array
    {
        $envPath = $root.'/.env';

        if (is_file($envPath)) {
            return self::ok();
        }

        $examplePath = $root.'/.env.example';

        if (! is_file($examplePath)) {
            return self::fail(
                503,
                'MGV Commerce is missing .env.example, so setup cannot create the environment file.',
            );
        }

        if (! is_writable($root)) {
            return self::fail(
                503,
                'MGV Commerce needs to create a .env file. Make the project folder writable and reload this page.',
            );
        }

        if (! @copy($examplePath, $envPath)) {
            return self::fail(
                503,
                'MGV Commerce could not create the .env file. Make the project folder writable and reload this page.',
            );
        }

        @chmod($envPath, 0640);

        return self::ok();
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private static function ensureApplicationKey(string $root): array
    {
        $envPath = $root.'/.env';

        if (! is_file($envPath)) {
            return self::fail(
                503,
                'MGV Commerce could not find the .env file after setup.',
            );
        }

        $contents = file_get_contents($envPath);

        if (! is_string($contents)) {
            return self::fail(
                503,
                'MGV Commerce could not read the .env file.',
            );
        }

        if (self::environmentHasApplicationKey($contents)) {
            return self::ok();
        }

        if (! is_writable($envPath)) {
            return self::fail(
                503,
                'MGV Commerce needs to write an application key to .env. Make that file writable and reload this page.',
            );
        }

        $updated = self::writeApplicationKey($contents, 'base64:'.base64_encode(random_bytes(32)));

        if (@file_put_contents($envPath, $updated, LOCK_EX) === false) {
            return self::fail(
                503,
                'MGV Commerce could not write the application key to .env.',
            );
        }

        return self::ok();
    }

    private static function environmentHasApplicationKey(string $contents): bool
    {
        if (preg_match('/^APP_KEY=(.*)$/m', $contents, $matches) !== 1) {
            return false;
        }

        $value = trim($matches[1], " \t\"'");

        return $value !== '';
    }

    private static function writeApplicationKey(string $contents, string $key): string
    {
        if (preg_match('/^APP_KEY=.*$/m', $contents) === 1) {
            return (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $contents, 1);
        }

        return rtrim($contents).PHP_EOL.'APP_KEY='.$key.PHP_EOL;
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private static function ok(): array
    {
        return [
            'ok' => true,
            'status' => 200,
            'message' => '',
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    private static function fail(int $status, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'message' => $message,
        ];
    }
}
