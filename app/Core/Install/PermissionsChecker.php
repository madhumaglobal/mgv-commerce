<?php

namespace App\Core\Install;

use Illuminate\Support\Facades\File;

class PermissionsChecker
{
    /**
     * @return array{passed: bool, checks: list<array{path: string, required: string, writable: bool, passed: bool}>}
     */
    public function check(): array
    {
        /** @var list<string> $paths */
        $paths = config('mgv.install.writable_paths', [
            'storage',
            'storage/app',
            'storage/framework',
            'storage/logs',
            'bootstrap/cache',
            'public/uploads',
        ]);

        $checks = [];

        foreach ($paths as $relative) {
            $absolute = base_path($relative);
            $writable = File::isDirectory($absolute) && File::isWritable($absolute);

            $checks[] = [
                'path' => $relative,
                'required' => 'writable',
                'writable' => $writable,
                'passed' => $writable,
            ];
        }

        $envPath = base_path('.env');
        $envWritable = File::exists($envPath)
            ? File::isWritable($envPath)
            : File::isWritable(base_path());

        $checks[] = [
            'path' => '.env',
            'required' => 'writable',
            'writable' => $envWritable,
            'passed' => $envWritable,
        ];

        return [
            'passed' => ! in_array(false, array_column($checks, 'passed'), true),
            'checks' => $checks,
        ];
    }
}
