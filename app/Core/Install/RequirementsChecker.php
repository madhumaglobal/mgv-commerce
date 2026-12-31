<?php

namespace App\Core\Install;

class RequirementsChecker
{
    /**
     * @return array{passed: bool, checks: list<array{name: string, required: string, current: string, passed: bool}>}
     */
    public function check(): array
    {
        $phpRequired = (string) config('mgv.install.php_version', '8.3.0');
        $phpCurrent = PHP_VERSION;
        $phpPassed = version_compare($phpCurrent, $phpRequired, '>=');

        $checks = [
            [
                'name' => 'PHP version',
                'required' => '>= '.$phpRequired,
                'current' => $phpCurrent,
                'passed' => $phpPassed,
            ],
            [
                'name' => 'PDO',
                'required' => 'enabled',
                'current' => extension_loaded('pdo') ? 'enabled' : 'missing',
                'passed' => extension_loaded('pdo'),
            ],
            [
                'name' => 'JSON',
                'required' => 'enabled',
                'current' => extension_loaded('json') ? 'enabled' : 'missing',
                'passed' => extension_loaded('json'),
            ],
            [
                'name' => 'Mbstring',
                'required' => 'enabled',
                'current' => extension_loaded('mbstring') ? 'enabled' : 'missing',
                'passed' => extension_loaded('mbstring'),
            ],
            [
                'name' => 'Tokenizer',
                'required' => 'enabled',
                'current' => extension_loaded('tokenizer') ? 'enabled' : 'missing',
                'passed' => extension_loaded('tokenizer'),
            ],
            [
                'name' => 'XML',
                'required' => 'enabled',
                'current' => extension_loaded('xml') ? 'enabled' : 'missing',
                'passed' => extension_loaded('xml'),
            ],
            [
                'name' => 'CTYPE',
                'required' => 'enabled',
                'current' => extension_loaded('ctype') ? 'enabled' : 'missing',
                'passed' => extension_loaded('ctype'),
            ],
            [
                'name' => 'Fileinfo',
                'required' => 'enabled',
                'current' => extension_loaded('fileinfo') ? 'enabled' : 'missing',
                'passed' => extension_loaded('fileinfo'),
            ],
            [
                'name' => 'OpenSSL',
                'required' => 'enabled',
                'current' => extension_loaded('openssl') ? 'enabled' : 'missing',
                'passed' => extension_loaded('openssl'),
            ],
            [
                'name' => 'Zip',
                'required' => 'enabled',
                'current' => extension_loaded('zip') ? 'enabled' : 'missing',
                'passed' => extension_loaded('zip'),
            ],
        ];

        return [
            'passed' => ! in_array(false, array_column($checks, 'passed'), true),
            'checks' => $checks,
        ];
    }
}
