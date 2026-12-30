<?php

namespace App\Core\Install;

use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Support\Facades\DB;
use Throwable;

class DatabaseConfigurator
{
    public function __construct(
        private readonly EnvWriter $envWriter,
    ) {}

    /**
     * @param  array{connection: string, host?: string, port?: string, database: string, username?: string, password?: string}  $config
     * @return array{ok: bool, message: string}
     */
    public function test(array $config): array
    {
        try {
            $this->makeConnection($config)->select('select 1');

            return ['ok' => true, 'message' => 'Database connection successful.'];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => $this->sanitizeMessage($exception->getMessage()),
            ];
        }
    }

    /**
     * Persist database settings to .env and refresh the runtime connection.
     *
     * @param  array{connection: string, host?: string, port?: string, database: string, username?: string, password?: string}  $config
     */
    public function apply(array $config): void
    {
        $connection = $config['connection'];

        $values = [
            'DB_CONNECTION' => $connection,
        ];

        if ($connection === 'sqlite') {
            $database = $config['database'];
            if ($database !== ':memory:' && ! str_starts_with($database, '/')) {
                $database = database_path($database);
            }

            $values['DB_DATABASE'] = $database;
            // Clear MySQL-oriented keys for shared-hosting clarity.
            $values['DB_HOST'] = '';
            $values['DB_PORT'] = '';
            $values['DB_USERNAME'] = '';
            $values['DB_PASSWORD'] = '';
        } else {
            $values['DB_HOST'] = $config['host'] ?? '127.0.0.1';
            $values['DB_PORT'] = $config['port'] ?? '3306';
            $values['DB_DATABASE'] = $config['database'];
            $values['DB_USERNAME'] = $config['username'] ?? '';
            $values['DB_PASSWORD'] = $config['password'] ?? '';
        }

        $this->envWriter->set($values);

        config([
            'database.default' => $connection,
            "database.connections.{$connection}" => $this->runtimeConfig($config),
        ]);

        DB::purge();
        DB::reconnect($connection);
    }

    /**
     * @param  array{connection: string, host?: string, port?: string, database: string, username?: string, password?: string}  $config
     */
    private function makeConnection(array $config): Connection
    {
        /** @var ConnectionFactory $factory */
        $factory = app('db.factory');

        return $factory->make($this->runtimeConfig($config), 'mgv-install-test');
    }

    /**
     * @param  array{connection: string, host?: string, port?: string, database: string, username?: string, password?: string}  $config
     * @return array<string, mixed>
     */
    private function runtimeConfig(array $config): array
    {
        $connection = $config['connection'];

        if ($connection === 'sqlite') {
            $database = $config['database'];
            if ($database !== ':memory:' && ! str_starts_with($database, '/') && ! str_starts_with($database, DIRECTORY_SEPARATOR)) {
                $database = database_path(basename($database));
            }

            $directory = dirname($database);
            if ($database !== ':memory:' && ! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            if ($database !== ':memory:' && ! file_exists($database)) {
                touch($database);
            }

            return [
                'driver' => 'sqlite',
                'database' => $database,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        }

        return [
            'driver' => 'mysql',
            'host' => $config['host'] ?? '127.0.0.1',
            'port' => $config['port'] ?? '3306',
            'database' => $config['database'],
            'username' => $config['username'] ?? '',
            'password' => $config['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ];
    }

    private function sanitizeMessage(string $message): string
    {
        // Strip anything that looks like credential material from driver errors.
        $message = preg_replace('/password[=:]\s*\S+/i', 'password=[redacted]', $message) ?? $message;
        $message = preg_replace('/pwd[=:]\s*\S+/i', 'pwd=[redacted]', $message) ?? $message;

        return trim($message);
    }
}
