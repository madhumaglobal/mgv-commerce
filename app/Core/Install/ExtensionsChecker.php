<?php

namespace App\Core\Install;

class ExtensionsChecker
{
    /**
     * @return array{passed: bool, checks: list<array{name: string, required: bool, loaded: bool, passed: bool}>}
     */
    public function check(): array
    {
        /** @var list<string> $required */
        $required = config('mgv.install.extensions', [
            'bcmath',
            'ctype',
            'curl',
            'dom',
            'fileinfo',
            'filter',
            'hash',
            'mbstring',
            'openssl',
            'pcre',
            'pdo',
            'session',
            'tokenizer',
            'xml',
            'zip',
        ]);

        /** @var list<string> $database */
        $database = config('mgv.install.database_extensions', [
            'pdo_mysql',
            'pdo_sqlite',
        ]);

        $checks = [];

        foreach ($required as $extension) {
            $loaded = extension_loaded($extension);
            $checks[] = [
                'name' => $extension,
                'required' => true,
                'loaded' => $loaded,
                'passed' => $loaded,
            ];
        }

        $databaseLoaded = false;

        foreach ($database as $extension) {
            $loaded = extension_loaded($extension);
            $databaseLoaded = $databaseLoaded || $loaded;
            $checks[] = [
                'name' => $extension.' (database driver)',
                'required' => false,
                'loaded' => $loaded,
                'passed' => true, // individually optional; group rule below
            ];
        }

        $checks[] = [
            'name' => 'At least one database PDO driver (mysql or sqlite)',
            'required' => true,
            'loaded' => $databaseLoaded,
            'passed' => $databaseLoaded,
        ];

        return [
            'passed' => ! in_array(false, array_column($checks, 'passed'), true),
            'checks' => $checks,
        ];
    }
}
