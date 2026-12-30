<?php

namespace App\Core\Install;

final class InstallSteps
{
    public const WELCOME = 'welcome';

    public const REQUIREMENTS = 'requirements';

    public const EXTENSIONS = 'extensions';

    public const PERMISSIONS = 'permissions';

    public const DATABASE = 'database';

    public const DATABASE_TEST = 'database-test';

    public const MIGRATE = 'migrate';

    public const STORE = 'store';

    public const ADMIN = 'admin';

    public const APPLICATION = 'application';

    public const COMPLETE = 'complete';

    /**
     * @return list<array{key: string, label: string}>
     */
    public static function all(): array
    {
        return [
            ['key' => self::WELCOME, 'label' => 'Welcome & license'],
            ['key' => self::REQUIREMENTS, 'label' => 'Server requirements'],
            ['key' => self::EXTENSIONS, 'label' => 'PHP extensions'],
            ['key' => self::PERMISSIONS, 'label' => 'Directory permissions'],
            ['key' => self::DATABASE, 'label' => 'Database configuration'],
            ['key' => self::DATABASE_TEST, 'label' => 'Database connection test'],
            ['key' => self::MIGRATE, 'label' => 'Database migrations'],
            ['key' => self::STORE, 'label' => 'Store configuration'],
            ['key' => self::ADMIN, 'label' => 'Admin account'],
            ['key' => self::APPLICATION, 'label' => 'Application configuration'],
            ['key' => self::COMPLETE, 'label' => 'Installation complete'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_column(self::all(), 'key');
    }

    public static function indexOf(string $step): int
    {
        $index = array_search($step, self::keys(), true);

        return $index === false ? -1 : $index;
    }

    public static function next(string $step): ?string
    {
        $keys = self::keys();
        $index = self::indexOf($step);

        if ($index < 0 || $index >= count($keys) - 1) {
            return null;
        }

        return $keys[$index + 1];
    }

    public static function previous(string $step): ?string
    {
        $keys = self::keys();
        $index = self::indexOf($step);

        if ($index <= 0) {
            return null;
        }

        return $keys[$index - 1];
    }
}
